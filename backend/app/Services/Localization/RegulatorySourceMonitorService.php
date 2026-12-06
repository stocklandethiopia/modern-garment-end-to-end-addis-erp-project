<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RegulatorySourceMonitorService
{
    private const MAX_RESPONSE_BYTES = 10_485_760;

    public function __construct(private readonly PublicOfficialSourceAddressResolver $addressResolver)
    {
    }

    public function runDue(?string $onlyTenantId = null): array
    {
        $tenantIds = $onlyTenantId === null
            ? array_map(
                static fn ($row): string => (string) $row->tenant_id,
                DB::connection('pgsql_control')->select('SELECT tenant_id FROM public.regulatory_source_monitor_due_tenants()'),
            )
            : [$onlyTenantId];

        $summary = [
            'tenants' => 0, 'checked' => 0, 'baselined' => 0, 'unchanged' => 0,
            'changed' => 0, 'not_modified' => 0, 'unavailable' => 0, 'errors' => 0,
        ];

        foreach (array_values(array_unique($tenantIds)) as $tenantId) {
            if (! Str::isUuid($tenantId)) {
                continue;
            }

            $summary['tenants']++;
            $due = $this->withinTenant($tenantId, function ($connection): array {
                return $connection->table('regulatory_source_monitors as monitor')
                    ->join('regulatory_instrument_versions as version', function ($join): void {
                        $join->on('version.tenant_id', '=', 'monitor.tenant_id')
                            ->on('version.id', '=', 'monitor.instrument_version_id');
                    })
                    ->join('regulatory_instruments as instrument', function ($join): void {
                        $join->on('instrument.tenant_id', '=', 'version.tenant_id')
                            ->on('instrument.id', '=', 'version.instrument_id');
                    })
                    ->join('regulatory_authorities as authority', function ($join): void {
                        $join->on('authority.tenant_id', '=', 'instrument.tenant_id')
                            ->on('authority.id', '=', 'instrument.authority_id');
                    })
                    ->where('monitor.monitor_status', 'ACTIVE')
                    ->whereNotNull('monitor.next_check_at')
                    ->where('monitor.next_check_at', '<=', now())
                    ->orderBy('monitor.next_check_at')
                    ->limit(100)
                    ->get([
                        'monitor.id as monitor_id',
                        'monitor.tenant_id',
                        'monitor.interval_hours',
                        'monitor.instrument_version_id',
                        'monitor.last_response_etag',
                        'monitor.last_response_last_modified',
                        'monitor.last_response_sha256',
                        'version.source_url',
                        'authority.official_domains',
                        'authority.official_website_url',
                    ])->all();
            });

            foreach ($due as $monitor) {
                $observation = $this->probe($monitor);
                if (! $this->persistObservation($tenantId, $monitor, $observation)) {
                    continue;
                }
                $summary['checked']++;
                $key = match ($observation['outcome']) {
                    'ERROR' => 'errors',
                    'UNAVAILABLE' => 'unavailable',
                    'BASELINED' => 'baselined',
                    'UNCHANGED' => 'unchanged',
                    'CHANGED' => 'changed',
                    'NOT_MODIFIED' => 'not_modified',
                    default => null,
                };
                if ($key !== null) {
                    $summary[$key]++;
                }
            }
        }

        return $summary;
    }

    private function probe(object $monitor): array
    {
        try {
            $url = (string) ($monitor->source_url ?? '');
            $host = $this->assertAllowedOfficialUrl($url, $monitor->official_domains, $monitor->official_website_url);
            try {
                $resolvedIpv4 = $this->addressResolver->resolve($host);
            } catch (Throwable) {
                return $this->errorObservation(
                    'UNSAFE_DESTINATION',
                    'The official source hostname did not resolve exclusively to public IPv4 addresses. No network request was made.',
                    null,
                );
            }

            $headers = ['Accept' => 'application/pdf, application/octet-stream, text/html;q=0.9, */*;q=0.5'];
            if (is_string($monitor->last_response_etag) && $monitor->last_response_etag !== '') {
                $headers['If-None-Match'] = $monitor->last_response_etag;
            }
            if (is_string($monitor->last_response_last_modified) && $monitor->last_response_last_modified !== '') {
                $headers['If-Modified-Since'] = $monitor->last_response_last_modified;
            }

            $response = Http::connectTimeout(5)
                ->timeout(25)
                ->withoutRedirecting()
                ->withOptions([
                    'stream' => true,
                    'verify' => true,
                    'curl' => [
                        CURLOPT_RESOLVE => [$host.':443:'.$resolvedIpv4],
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->withHeaders($headers)
                ->get($url);

            if ($response->status() === 304) {
                return [
                    'outcome' => 'NOT_MODIFIED',
                    'http_status' => 304,
                    'etag' => $this->boundedHeader($response->header('ETag') ?: $monitor->last_response_etag, 1000),
                    'last_modified' => $this->boundedHeader($response->header('Last-Modified') ?: $monitor->last_response_last_modified, 240),
                    'sha256' => $monitor->last_response_sha256,
                    'bytes' => 0,
                    'error_code' => null,
                    'error_summary' => null,
                ];
            }

            if ($response->status() >= 300 && $response->status() < 400) {
                return $this->errorObservation('REDIRECT_BLOCKED', 'The official source returned a redirect; the monitor does not follow redirects.', $response->status());
            }

            if ($response->status() !== 200) {
                return [
                    'outcome' => 'UNAVAILABLE',
                    'http_status' => $response->status(),
                    'etag' => null,
                    'last_modified' => null,
                    'sha256' => null,
                    'bytes' => 0,
                    'error_code' => 'HTTP_'.$response->status(),
                    'error_summary' => 'The allowlisted official source did not return HTTP 200.',
                ];
            }

            $contentLength = $response->header('Content-Length');
            if (is_string($contentLength) && ctype_digit($contentLength) && (int) $contentLength > self::MAX_RESPONSE_BYTES) {
                return $this->errorObservation('RESPONSE_TOO_LARGE', 'The source response exceeded the 10 MiB monitoring limit.', 200);
            }

            $stream = $response->toPsrResponse()->getBody();
            $hash = hash_init('sha256');
            $bytes = 0;
            while (! $stream->eof()) {
                $chunk = $stream->read(65_536);
                if ($chunk === '') {
                    break;
                }
                $bytes += strlen($chunk);
                if ($bytes > self::MAX_RESPONSE_BYTES) {
                    return $this->errorObservation('RESPONSE_TOO_LARGE', 'The source response exceeded the 10 MiB monitoring limit.', 200);
                }
                hash_update($hash, $chunk);
            }

            $sha256 = hash_final($hash);
            $outcome = $monitor->last_response_sha256 === null
                ? 'BASELINED'
                : (hash_equals(strtolower((string) $monitor->last_response_sha256), $sha256) ? 'UNCHANGED' : 'CHANGED');

            return [
                'outcome' => $outcome,
                'http_status' => 200,
                'etag' => $this->boundedHeader($response->header('ETag'), 1000),
                'last_modified' => $this->boundedHeader($response->header('Last-Modified'), 240),
                'sha256' => $sha256,
                'bytes' => $bytes,
                'error_code' => null,
                'error_summary' => null,
            ];
        } catch (Throwable) {
            return $this->errorObservation(
                'FETCH_FAILED',
                'The official source could not be checked. Review the source URL, allowlist and network availability.',
                null,
            );
        }
    }

    private function persistObservation(string $tenantId, object $monitor, array $observation): bool
    {
        return $this->withinTenant($tenantId, function ($connection) use ($tenantId, $monitor, $observation): bool {
            $current = $connection->table('regulatory_source_monitors')
                ->where('tenant_id', $tenantId)
                ->where('id', $monitor->monitor_id)
                ->lockForUpdate()
                ->first();

            if ($current === null || $current->monitor_status !== 'ACTIVE') {
                return false;
            }

            // A different worker may have completed this due check while this
            // request was in flight. Re-check the due time under the row lock
            // before appending an observation or publishing an event.
            $now = now();
            if ($current->next_check_at === null
                || Carbon::parse((string) $current->next_check_at)->greaterThan($now)) {
                return false;
            }
            $observationSequence = (int) $current->last_observation_sequence + 1;
            if ($current->last_checked_at !== null) {
                $lastCheckedAt = Carbon::parse((string) $current->last_checked_at);
                if ($now->lessThanOrEqualTo($lastCheckedAt)) {
                    $now = $lastCheckedAt->copy()->addMicrosecond();
                }
            }

            $observationId = (string) Str::uuid();
            $connection->table('regulatory_source_monitor_observations')->insert([
                'id' => $observationId,
                'tenant_id' => $tenantId,
                'monitor_id' => $current->id,
                'observation_sequence' => $observationSequence,
                'checked_at' => $now,
                'outcome' => $observation['outcome'],
                'http_status' => $observation['http_status'],
                'response_etag' => $observation['etag'],
                'response_last_modified' => $observation['last_modified'],
                'response_sha256' => $observation['sha256'],
                'response_bytes' => $observation['bytes'],
                'error_code' => $observation['error_code'],
                'error_summary' => $observation['error_summary'],
                'created_at' => $now,
            ]);

            $changed = $observation['outcome'] === 'CHANGED';
            $failed = in_array($observation['outcome'], ['UNAVAILABLE', 'ERROR'], true);
            $previousFailures = (int) $current->consecutive_failures;
            $nextFailures = $failed ? ($previousFailures + 1) : 0;
            $connection->table('regulatory_source_monitors')
                ->where('tenant_id', $tenantId)
                ->where('id', $current->id)
                ->update([
                    'monitor_status' => $changed ? 'REVIEW_REQUIRED' : 'ACTIVE',
                    'next_check_at' => $changed ? null : $now->copy()->addHours((int) $current->interval_hours),
                    'last_checked_at' => $now,
                    'last_response_etag' => $observation['etag'] ?? $current->last_response_etag,
                    'last_response_last_modified' => $observation['last_modified'] ?? $current->last_response_last_modified,
                    'last_response_sha256' => in_array($observation['outcome'], ['BASELINED', 'UNCHANGED', 'CHANGED'], true)
                        ? $observation['sha256']
                        : $current->last_response_sha256,
                    'last_observation_outcome' => $observation['outcome'],
                    'last_observation_sequence' => $observationSequence,
                    'change_detected_at' => $changed ? $now : null,
                    'consecutive_failures' => $nextFailures,
                    'updated_at' => $now,
                ]);

            $eventAttributes = [
                'monitor_id' => (string) $current->id,
                'instrument_version_id' => (string) $current->instrument_version_id,
                'observation_id' => $observationId,
                'observation_sequence' => $observationSequence,
                'source_url' => (string) ($monitor->source_url ?? ''),
                'outcome' => $observation['outcome'],
                'http_status' => $observation['http_status'],
                'previous_response_sha256' => $current->last_response_sha256,
                'response_sha256' => $observation['sha256'],
                'response_bytes' => $observation['bytes'],
                'error_code' => $observation['error_code'],
                'error_summary' => $observation['error_summary'],
                'checked_at' => $now->toIso8601String(),
                'automatic_rule_update' => false,
                'automatic_statutory_activation' => false,
            ];

            if ($changed) {
                $this->publishMonitorEvent(
                    $tenantId,
                    (string) $current->id,
                    $observationSequence,
                    'RegulatorySourceMonitorChangeDetected.v1',
                    $now,
                    $eventAttributes,
                );
            } elseif ($failed && $previousFailures === 0) {
                $this->publishMonitorEvent(
                    $tenantId,
                    (string) $current->id,
                    $observationSequence,
                    'RegulatorySourceMonitorFailureStarted.v1',
                    $now,
                    $eventAttributes + ['consecutive_failures' => $nextFailures],
                );
            } elseif (! $failed && $previousFailures > 0) {
                $this->publishMonitorEvent(
                    $tenantId,
                    (string) $current->id,
                    $observationSequence,
                    'RegulatorySourceMonitorRecovered.v1',
                    $now,
                    $eventAttributes + ['recovered_after_consecutive_failures' => $previousFailures],
                );
            }

            return true;
        });
    }

    private function publishMonitorEvent(
        string $tenantId,
        string $monitorId,
        int $observationSequence,
        string $eventType,
        Carbon $occurredAt,
        array $attributes,
    ): void {
        $correlationId = (string) Str::uuid();
        $payload = json_encode([
            'schema_version' => 1,
            'event_type' => $eventType,
            'tenant_id' => $tenantId,
            'aggregate_type' => 'REGULATORY_SOURCE_MONITOR',
            'aggregate_id' => $monitorId,
            'actor_id' => null,
            'actor_type' => 'SYSTEM_MONITOR',
            'correlation_id' => $correlationId,
            'occurred_at' => $occurredAt->toIso8601String(),
            'attributes' => $attributes,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        DB::table('integration_outbox_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'endpoint_id' => null,
            'event_key' => 'regulatory-source-monitor:'.$monitorId.':'.$observationSequence.':'.$eventType,
            'event_type' => $eventType,
            'aggregate_type' => 'REGULATORY_SOURCE_MONITOR',
            'aggregate_id' => $monitorId,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $payload),
            'status' => 'PENDING',
            'attempt_count' => 0,
            'available_at' => $occurredAt,
            'locked_at' => null,
            'delivered_at' => null,
            'last_error_code' => null,
            'last_error_summary' => null,
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ]);
    }

    private function assertAllowedOfficialUrl(string $url, mixed $officialDomains, ?string $officialWebsite): string
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? null) !== 'https'
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || ! str_contains($host, '.')) {
            throw new RuntimeException('Source URL is not an allowed HTTPS hostname.');
        }

        $domains = is_array($officialDomains)
            ? $officialDomains
            : (json_decode((string) $officialDomains, true) ?: []);
        $websiteHost = strtolower((string) (parse_url((string) $officialWebsite, PHP_URL_HOST) ?: ''));
        if ($websiteHost !== '') {
            $domains[] = $websiteHost;
        }

        foreach (array_unique(array_map(static fn ($domain): string => strtolower(trim((string) $domain)), $domains)) as $domain) {
            $domain = ltrim($domain, '.');
            if ($domain !== '' && ($host === $domain || str_ends_with($host, '.'.$domain))) {
                return $host;
            }
        }

        throw new RuntimeException('Source URL host is not in the issuing authority official-domain allowlist.');
    }

    private function errorObservation(string $code, string $summary, ?int $httpStatus): array
    {
        return [
            'outcome' => 'ERROR',
            'http_status' => $httpStatus,
            'etag' => null,
            'last_modified' => null,
            'sha256' => null,
            'bytes' => 0,
            'error_code' => $code,
            'error_summary' => $summary,
        ];
    }

    private function boundedHeader(?string $header, int $max): ?string
    {
        if (! is_string($header) || trim($header) === '') {
            return null;
        }

        return mb_substr(trim($header), 0, $max);
    }

    private function withinTenant(string $tenantId, callable $callback): mixed
    {
        $connection = DB::connection('pgsql');

        return $connection->transaction(function () use ($connection, $tenantId, $callback): mixed {
            $connection->select("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantId]);

            return $callback($connection);
        });
    }
}
