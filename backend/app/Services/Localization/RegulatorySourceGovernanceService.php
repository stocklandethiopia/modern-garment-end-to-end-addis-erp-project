<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Services\Integration\DocumentIntegrationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RegulatorySourceGovernanceService
{
    public function authorities(string $tenantId, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('regulatory_authorities')->where('tenant_id', $tenantId);
        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(fn ($q) => $q->where('authority_code', 'ilike', $term)->orWhere('authority_name', 'ilike', $term));
        }
        foreach (['jurisdiction_code', 'authority_level', 'status'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->orderBy('authority_name')->orderBy('id')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function instruments(string $tenantId, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('regulatory_instruments')
            ->join('regulatory_authorities', function ($join): void {
                $join->on('regulatory_authorities.id', '=', 'regulatory_instruments.authority_id')
                    ->on('regulatory_authorities.tenant_id', '=', 'regulatory_instruments.tenant_id');
            })
            ->where('regulatory_instruments.tenant_id', $tenantId);
        foreach (['authority_id' => 'regulatory_instruments.authority_id', 'instrument_type' => 'regulatory_instruments.instrument_type', 'status' => 'regulatory_instruments.status', 'jurisdiction_code' => 'regulatory_instruments.jurisdiction_code'] as $key => $column) {
            if (! empty($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        return $query->orderByDesc('regulatory_instruments.published_on')
            ->orderBy('regulatory_instruments.instrument_number')
            ->paginate($this->pageSize($filters), [
                'regulatory_instruments.*',
                'regulatory_authorities.authority_code',
                'regulatory_authorities.authority_name',
                'regulatory_authorities.authority_level',
            ], 'page', (int) ($filters['page'] ?? 1));
    }

    public function clauses(string $tenantId, string $versionId, array $filters = []): LengthAwarePaginator
    {
        $this->find('regulatory_instrument_versions', $tenantId, $versionId);

        return DB::table('regulatory_clauses')
            ->where('tenant_id', $tenantId)
            ->where('instrument_version_id', $versionId)
            ->orderBy('clause_reference')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function applicabilityProfiles(string $tenantId, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('regulatory_applicability_profiles')->where('tenant_id', $tenantId);
        foreach (['instrument_version_id', 'legal_entity_id', 'business_site_id', 'determination', 'jurisdiction_code'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->orderByDesc('reviewed_at')->orderBy('profile_code')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function proposals(string $tenantId, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('regulatory_change_proposals')->where('tenant_id', $tenantId);
        foreach (['status', 'rule_domain', 'proposal_type'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function obligations(string $tenantId, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('regulatory_obligations')->where('tenant_id', $tenantId);
        foreach (['status', 'responsible_role_code', 'frequency_code'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->orderBy('effective_from')->orderBy('obligation_code')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    /**
     * Return the versioned Ethiopia authority discovery catalogue with tenant import state.
     * The catalogue is deliberately separate from instrument verification and rule activation.
     */
    public function authorityCatalogue(string $tenantId): array
    {
        $catalogue = $this->readAuthorityCatalogue();
        $catalogueId = (string) $catalogue['catalogue_id'];
        $catalogueVersion = (string) $catalogue['catalogue_version'];
        $catalogueSha256 = hash('sha256', $this->canonicalJson($catalogue));
        $eventKeys = array_map(
            fn (array $entry): string => $this->authorityCatalogueImportEventKey(
                $catalogueId,
                $catalogueVersion,
                (string) $entry['authority_code'],
            ),
            $catalogue['authorities'],
        );

        $events = DB::table('integration_outbox_events')
            ->where('tenant_id', $tenantId)
            ->whereIn('event_key', $eventKeys)
            ->get(['event_key', 'payload'])
            ->keyBy('event_key');

        foreach ($catalogue['authorities'] as &$entry) {
            $eventKey = $this->authorityCatalogueImportEventKey(
                $catalogueId,
                $catalogueVersion,
                (string) $entry['authority_code'],
            );
            $event = $events->get($eventKey);
            $payload = $event === null ? [] : (json_decode((string) $event->payload, true) ?: []);
            $attributes = $payload['attributes'] ?? [];
            $entry['tenant_import_status'] = $event === null ? 'NOT_IMPORTED' : 'IMPORTED';
            $entry['tenant_authority_id'] = $attributes['authority_id'] ?? null;
        }
        unset($entry);

        $catalogue['catalogue_sha256'] = $catalogueSha256;

        return $catalogue;
    }

    /**
     * Import only user-selected authority records. Stable event keys make a replay for the
     * same tenant/catalogue/version/authority code return the original receipt without writes.
     */
    public function importAuthorityCatalogue(
        string $tenantId,
        string $actorId,
        array $authorityCodes,
        string $catalogueVersion,
        string $reason,
    ): array {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reason' => 'An import reason of 10 to 1000 characters is required.']);
        }

        $catalogue = $this->readAuthorityCatalogue();
        if (! hash_equals((string) $catalogue['catalogue_version'], $catalogueVersion)) {
            throw ValidationException::withMessages(['catalogue_version' => 'The requested catalogue version is not available. Refresh the catalogue and submit the current version.']);
        }

        $entriesByCode = [];
        foreach ($catalogue['authorities'] as $entry) {
            $entriesByCode[(string) $entry['authority_code']] = $entry;
        }

        $requestedCodes = array_values(array_unique(array_map(
            static fn ($code): string => strtoupper(trim((string) $code)),
            $authorityCodes,
        )));
        if ($requestedCodes === []) {
            throw ValidationException::withMessages(['authority_codes' => 'Select at least one authority from the published catalogue.']);
        }
        $unknownCodes = array_values(array_diff($requestedCodes, array_keys($entriesByCode)));
        if ($unknownCodes !== []) {
            throw ValidationException::withMessages(['authority_codes' => 'The selection contains codes that are not in this catalogue version: '.implode(', ', $unknownCodes)]);
        }

        $catalogueId = (string) $catalogue['catalogue_id'];
        $catalogueSha256 = hash('sha256', $this->canonicalJson($catalogue));
        $sourceRegisterPin = (string) $catalogue['source_files'][0]['git_blob_sha1'];
        $localizationStandardPin = (string) $catalogue['source_files'][1]['git_blob_sha1'];

        return DB::transaction(function () use (
            $tenantId,
            $actorId,
            $requestedCodes,
            $entriesByCode,
            $catalogueId,
            $catalogueVersion,
            $catalogueSha256,
            $sourceRegisterPin,
            $localizationStandardPin,
            $reason,
        ): array {
            $results = [];

            foreach ($requestedCodes as $authorityCode) {
                // Serialize competing imports for this tenant and stable catalogue entry.
                DB::selectOne(
                    'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                    [$tenantId.':'.$catalogueId.':'.$catalogueVersion.':'.$authorityCode],
                );

                $eventKey = $this->authorityCatalogueImportEventKey($catalogueId, $catalogueVersion, $authorityCode);
                $existingImport = DB::table('integration_outbox_events')
                    ->where('tenant_id', $tenantId)
                    ->where('event_key', $eventKey)
                    ->first();

                if ($existingImport !== null) {
                    $payload = json_decode((string) $existingImport->payload, true) ?: [];
                    $attributes = $payload['attributes'] ?? [];
                    $results[] = [
                        'authority_code' => $authorityCode,
                        'authority_id' => $attributes['authority_id'] ?? null,
                        'status' => 'ALREADY_IMPORTED',
                        'event_key' => $eventKey,
                    ];

                    continue;
                }

                $entry = $entriesByCode[$authorityCode];
                $domains = $this->normalizedStringList($entry['official_domains'] ?? []);
                $sectors = $this->normalizedStringList($entry['sector_codes'] ?? []);
                $existingAuthority = DB::table('regulatory_authorities')
                    ->where('tenant_id', $tenantId)
                    ->where('authority_code', $authorityCode)
                    ->lockForUpdate()
                    ->first();

                if ($existingAuthority !== null) {
                    $actualDomains = $this->normalizedStringList($this->jsonArray($existingAuthority->official_domains));
                    $actualSectors = $this->normalizedStringList($this->jsonArray($existingAuthority->sector_codes));
                    $matchesCatalogue = trim((string) $existingAuthority->authority_name) === (string) $entry['authority_name']
                        && (string) $existingAuthority->authority_level === (string) $entry['authority_level']
                        && strtoupper((string) $existingAuthority->jurisdiction_code) === strtoupper((string) $entry['jurisdiction_code'])
                        && $actualDomains === $domains
                        && $actualSectors === $sectors
                        && (string) ($existingAuthority->official_website_url ?? '') === (string) ($entry['official_website_url'] ?? '');

                    if (! $matchesCatalogue) {
                        throw ValidationException::withMessages([
                            'authority_codes' => 'Authority code '.$authorityCode.' already exists in this tenant with different details. Resolve that tenant record before importing the catalogue entry.',
                        ]);
                    }
                    $authorityId = (string) $existingAuthority->id;
                } else {
                    $registrationReason = 'Imported from source-pinned Ethiopia authority catalogue '.$catalogueVersion.'. '.$reason;
                    $authority = $this->createAuthority($tenantId, $actorId, [
                        'authority_code' => $authorityCode,
                        'authority_name' => (string) $entry['authority_name'],
                        'authority_level' => (string) $entry['authority_level'],
                        'jurisdiction_code' => (string) $entry['jurisdiction_code'],
                        'parent_authority_id' => null,
                        'official_website_url' => $entry['official_website_url'] ?? null,
                        'official_domains' => $domains,
                        'sector_codes' => $sectors,
                        'source_hierarchy_level' => (int) $entry['source_hierarchy_level'],
                        'reason' => mb_substr($registrationReason, 0, 1000),
                    ]);
                    $authorityId = (string) $authority->id;
                }

                $now = now();
                $correlationId = (string) Str::uuid();
                $scope = [
                    'catalogue_id' => $catalogueId,
                    'catalogue_version' => $catalogueVersion,
                    'catalogue_sha256' => $catalogueSha256,
                    'source_register_git_blob_sha1' => $sourceRegisterPin,
                    'localization_standard_git_blob_sha1' => $localizationStandardPin,
                    'authority_code' => $authorityCode,
                    'authority_id' => $authorityId,
                    'authority_name' => (string) $entry['authority_name'],
                    'reason' => $reason,
                    'rule_seeded' => false,
                    'statutory_activation' => false,
                ];
                $payload = json_encode([
                    'schema_version' => 1,
                    'event_type' => 'RegulatoryAuthorityCatalogueImported.v1',
                    'tenant_id' => $tenantId,
                    'aggregate_type' => 'REGULATORY_AUTHORITY',
                    'aggregate_id' => $authorityId,
                    'actor_id' => $actorId,
                    'correlation_id' => $correlationId,
                    'occurred_at' => $now->toIso8601String(),
                    'attributes' => $scope,
                ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

                $inserted = DB::table('integration_outbox_events')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'endpoint_id' => null,
                    'event_key' => $eventKey,
                    'event_type' => 'RegulatoryAuthorityCatalogueImported.v1',
                    'aggregate_type' => 'REGULATORY_AUTHORITY',
                    'aggregate_id' => $authorityId,
                    'payload' => $payload,
                    'payload_sha256' => hash('sha256', $payload),
                    'status' => 'PENDING',
                    'attempt_count' => 0,
                    'available_at' => $now,
                    'locked_at' => null,
                    'delivered_at' => null,
                    'last_error_code' => null,
                    'last_error_summary' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($inserted !== 1) {
                    $existingImport = DB::table('integration_outbox_events')
                        ->where('tenant_id', $tenantId)
                        ->where('event_key', $eventKey)
                        ->first();
                    $existingPayload = json_decode((string) ($existingImport->payload ?? '{}'), true) ?: [];
                    $existingAttributes = $existingPayload['attributes'] ?? [];
                    $results[] = [
                        'authority_code' => $authorityCode,
                        'authority_id' => $existingAttributes['authority_id'] ?? null,
                        'status' => 'ALREADY_IMPORTED',
                        'event_key' => $eventKey,
                    ];

                    continue;
                }

                DB::table('audit_events')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'actor_user_id' => $actorId,
                    'action' => 'REGULATORY_AUTHORITY_CATALOGUE_IMPORTED',
                    'object_type' => 'REGULATORY_AUTHORITY',
                    'object_id' => $authorityId,
                    'scope' => json_encode($scope, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'reason' => $reason,
                    'correlation_id' => $correlationId,
                    'occurred_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $results[] = [
                    'authority_code' => $authorityCode,
                    'authority_id' => $authorityId,
                    'status' => 'IMPORTED',
                    'event_key' => $eventKey,
                ];
            }

            return [
                'catalogue_id' => $catalogueId,
                'catalogue_version' => $catalogueVersion,
                'catalogue_sha256' => $catalogueSha256,
                'results' => $results,
                'imported_count' => count(array_filter($results, static fn (array $result): bool => $result['status'] === 'IMPORTED')),
                'already_imported_count' => count(array_filter($results, static fn (array $result): bool => $result['status'] === 'ALREADY_IMPORTED')),
                'statutory_activation' => false,
            ];
        }, 3);
    }

    public function createAuthority(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $id = (string) Str::uuid();
            $now = now();
            $domains = array_values(array_unique(array_map(
                static fn ($domain): string => strtolower(trim((string) $domain)),
                $data['official_domains'],
            )));
            foreach ($domains as $domain) {
                if (! preg_match('/^(?:[a-z0-9-]+\.)*[a-z0-9-]+\.[a-z]{2,}$/', $domain)) {
                    throw ValidationException::withMessages(['official_domains' => 'Official source domains must be DNS hostnames without a scheme or path.']);
                }
            }

            DB::table('regulatory_authorities')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'authority_code' => strtoupper(trim($data['authority_code'])),
                'authority_name' => trim($data['authority_name']),
                'authority_level' => $data['authority_level'],
                'jurisdiction_code' => strtoupper($data['jurisdiction_code']),
                'parent_authority_id' => $data['parent_authority_id'] ?? null,
                'official_website_url' => $data['official_website_url'] ?? null,
                'official_domains' => json_encode($domains, JSON_THROW_ON_ERROR),
                'sector_codes' => json_encode(array_values($data['sector_codes'] ?? []), JSON_THROW_ON_ERROR),
                'source_hierarchy_level' => (int) $data['source_hierarchy_level'],
                'status' => 'ACTIVE',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_AUTHORITY_REGISTERED', 'REGULATORY_AUTHORITY', $id, [
                'authority_code' => strtoupper(trim($data['authority_code'])),
                'authority_name' => trim($data['authority_name']),
                'jurisdiction_code' => strtoupper($data['jurisdiction_code']),
                'reason' => $data['reason'],
            ], 'RegulatoryAuthorityRegistered.v1');

            return $this->find('regulatory_authorities', $tenantId, $id);
        }, 3);
    }

    public function registerInstrument(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $authority = $this->find('regulatory_authorities', $tenantId, $data['authority_id']);
            if ($authority->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['authority_id' => 'The issuing authority is not active in this tenant registry.']);
            }
            if (strtoupper($authority->jurisdiction_code) !== strtoupper($data['jurisdiction_code'])) {
                throw ValidationException::withMessages(['jurisdiction_code' => 'Instrument jurisdiction must match the issuing authority jurisdiction.']);
            }

            $document = $this->verifySourceDocument($tenantId, $data['source_document_reference'], $data['source_sha256']);
            $sourceUrl = $data['source_url'] ?? null;
            if ($sourceUrl !== null) {
                $this->assertOfficialSourceUrl($authority, $sourceUrl);
            }

            $instrumentId = (string) Str::uuid();
            $versionId = (string) Str::uuid();
            $now = now();
            DB::table('regulatory_instruments')->insert([
                'id' => $instrumentId,
                'tenant_id' => $tenantId,
                'authority_id' => $authority->id,
                'instrument_code' => strtoupper(trim($data['instrument_code'])),
                'instrument_type' => $data['instrument_type'],
                'instrument_number' => trim($data['instrument_number']),
                'title' => trim($data['title']),
                'native_language_code' => $data['native_language_code'] ?? null,
                'jurisdiction_code' => strtoupper($data['jurisdiction_code']),
                'issued_on' => $data['issued_on'] ?? null,
                'published_on' => $data['published_on'] ?? null,
                'status' => 'CAPTURED',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('regulatory_instrument_versions')->insert([
                'id' => $versionId,
                'tenant_id' => $tenantId,
                'instrument_id' => $instrumentId,
                'version_number' => 1,
                'source_document_reference' => $document->id,
                'source_url' => $sourceUrl,
                'source_sha256' => strtolower($document->sha256),
                'source_observed_at' => $data['source_observed_at'],
                'publication_date' => $data['published_on'] ?? null,
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'source_language_code' => $data['source_language_code'],
                'version_note' => trim($data['version_note']),
                'recorded_by' => $actorId,
                'created_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_INSTRUMENT_CAPTURED', 'REGULATORY_INSTRUMENT', $instrumentId, [
                'instrument_code' => strtoupper(trim($data['instrument_code'])),
                'instrument_number' => trim($data['instrument_number']),
                'source_document_reference' => $document->id,
                'source_sha256' => strtolower($document->sha256),
                'reason' => $data['reason'],
            ], 'RegulatoryInstrumentCaptured.v1');

            return DB::table('regulatory_instrument_versions')
                ->where('tenant_id', $tenantId)->where('id', $versionId)->first()
                ?? throw new RuntimeException('The regulatory instrument version could not be reloaded.');
        }, 3);
    }

    public function instrumentVersions(string $tenantId, string $instrumentId, array $filters = []): LengthAwarePaginator
    {
        $this->find('regulatory_instruments', $tenantId, $instrumentId);

        return DB::table('regulatory_instrument_versions')
            ->where('tenant_id', $tenantId)
            ->where('instrument_id', $instrumentId)
            ->orderBy('version_number')
            ->paginate($this->pageSize($filters), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function addInstrumentVersion(string $tenantId, string $actorId, string $instrumentId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $instrumentId, $data): object {
            $instrument = $this->find('regulatory_instruments', $tenantId, $instrumentId, true);
            if (! in_array($instrument->status, ['CAPTURED', 'UNDER_REVIEW', 'ACTIVE'], true)) {
                throw ValidationException::withMessages(['instrument_id' => 'A superseded, repealed or rejected instrument cannot receive a new effective version.']);
            }

            $authority = $this->find('regulatory_authorities', $tenantId, $instrument->authority_id);
            $document = $this->verifySourceDocument($tenantId, $data['source_document_reference'], $data['source_sha256']);
            $sourceUrl = $data['source_url'] ?? null;
            if ($sourceUrl !== null) {
                $this->assertOfficialSourceUrl($authority, $sourceUrl);
            }

            $effectiveTo = $data['effective_to'] ?? null;
            $overlapEnd = $effectiveTo ?? '9999-12-31';
            $overlaps = DB::table('regulatory_instrument_versions')
                ->where('tenant_id', $tenantId)
                ->where('instrument_id', $instrumentId)
                ->whereDate('effective_from', '<=', $overlapEnd)
                ->where(function ($query) use ($data): void {
                    $query->whereNull('effective_to')
                        ->orWhereDate('effective_to', '>=', $data['effective_from']);
                })
                ->exists();
            if ($overlaps) {
                throw ValidationException::withMessages(['effective_from' => 'The new source version overlaps an existing effective period. Close or supersede the prior period through an approved, separately recorded change before registering this version.']);
            }

            $versionNumber = ((int) DB::table('regulatory_instrument_versions')
                ->where('tenant_id', $tenantId)
                ->where('instrument_id', $instrumentId)
                ->max('version_number')) + 1;
            $id = (string) Str::uuid();
            $now = now();

            DB::table('regulatory_instrument_versions')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'instrument_id' => $instrumentId,
                'version_number' => $versionNumber,
                'source_document_reference' => $document->id,
                'source_url' => $sourceUrl,
                'source_sha256' => strtolower((string) $document->sha256),
                'source_observed_at' => $data['source_observed_at'],
                'publication_date' => $data['publication_date'] ?? null,
                'effective_from' => $data['effective_from'],
                'effective_to' => $effectiveTo,
                'source_language_code' => $data['source_language_code'],
                'version_note' => trim($data['version_note']),
                'recorded_by' => $actorId,
                'created_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_INSTRUMENT_VERSION_CAPTURED', 'REGULATORY_INSTRUMENT_VERSION', $id, [
                'instrument_id' => $instrumentId,
                'instrument_code' => $instrument->instrument_code,
                'version_number' => $versionNumber,
                'source_document_reference' => $document->id,
                'source_sha256' => strtolower((string) $document->sha256),
                'reason' => $data['reason'],
            ], 'RegulatoryInstrumentVersionCaptured.v1');

            return $this->find('regulatory_instrument_versions', $tenantId, $id);
        }, 3);
    }

    public function verifySource(string $tenantId, string $actorId, string $versionId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $versionId, $data): object {
            // Keep source-version evidence append-only: app_runtime has no UPDATE grant.
            // Serialize verification timestamps transactionally without SELECT FOR UPDATE.
            DB::select(
                'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                ["regulatory-source-verification:{$tenantId}:{$versionId}"],
            );
            $version = $this->find('regulatory_instrument_versions', $tenantId, $versionId);
            if ((string) $version->recorded_by === $actorId) {
                throw ValidationException::withMessages(['reviewer' => 'The source verifier must be different from the person who recorded the instrument version.']);
            }
            $document = $this->verifySourceDocument($tenantId, (string) $version->source_document_reference, (string) $version->source_sha256);
            if ($data['decision'] === 'VERIFIED'
                && (! $data['official_source_confirmed'] || ! $data['checksum_confirmed'] || ! $data['metadata_complete'])) {
                throw ValidationException::withMessages(['decision' => 'A source can be verified only after official-source, checksum and metadata checks all pass.']);
            }

            $latestVerificationSequence = DB::table('regulatory_source_verifications')
                ->where('tenant_id', $tenantId)
                ->where('instrument_version_id', $versionId)
                ->max('verification_sequence');
            $verificationSequence = ((int) $latestVerificationSequence) + 1;
            $now = now();
            $id = (string) Str::uuid();
            DB::table('regulatory_source_verifications')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'instrument_version_id' => $versionId,
                'verification_sequence' => $verificationSequence,
                'decision' => $data['decision'],
                'official_source_confirmed' => (bool) $data['official_source_confirmed'],
                'checksum_confirmed' => (bool) $data['checksum_confirmed'],
                'metadata_complete' => (bool) $data['metadata_complete'],
                'qualification_code' => strtoupper(trim($data['qualification_code'])),
                'qualification_reference' => trim($data['qualification_reference']),
                'reason' => trim($data['reason']),
                'verified_by' => $actorId,
                'verified_at' => $now,
                'created_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_SOURCE_VERIFICATION_RECORDED', 'REGULATORY_INSTRUMENT_VERSION', $versionId, [
                'verification_id' => $id,
                'decision' => $data['decision'],
                'document_id' => $document->id,
                'document_sha256' => strtolower($document->sha256),
                'reason' => $data['reason'],
            ], 'RegulatorySourceVerificationRecorded.v1');

            return $this->find('regulatory_source_verifications', $tenantId, $id);
        }, 3);
    }

    public function recordClause(string $tenantId, string $actorId, string $versionId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $versionId, $data): object {
            $version = $this->find('regulatory_instrument_versions', $tenantId, $versionId);
            $sourceVerification = $this->assertSourceVerified($tenantId, $versionId);
            if ((string) $version->recorded_by === $actorId || (string) $sourceVerification->verified_by === $actorId) {
                throw ValidationException::withMessages(['clause' => 'Clause transcription must be performed by a person separate from source capture and source verification.']);
            }
            $excerpt = trim($data['excerpt_text']);
            $excerptHash = hash('sha256', $excerpt);
            if (isset($data['excerpt_sha256']) && ! hash_equals(strtolower($excerptHash), strtolower($data['excerpt_sha256']))) {
                throw ValidationException::withMessages(['excerpt_sha256' => 'The supplied excerpt checksum does not match the captured clause text.']);
            }
            $id = (string) Str::uuid();
            DB::table('regulatory_clauses')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'instrument_version_id' => $versionId,
                'clause_reference' => trim($data['clause_reference']),
                'clause_heading' => $data['clause_heading'] ?? null,
                'source_page' => $data['source_page'] ?? null,
                'paragraph_locator' => $data['paragraph_locator'] ?? null,
                'excerpt_text' => $excerpt,
                'excerpt_sha256' => $excerptHash,
                'language_code' => $data['language_code'],
                'recorded_by' => $actorId,
                'created_at' => now(),
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_CLAUSE_CAPTURED', 'REGULATORY_CLAUSE', $id, [
                'instrument_version_id' => $versionId,
                'clause_reference' => trim($data['clause_reference']),
                'excerpt_sha256' => $excerptHash,
                'reason' => $data['reason'],
            ], 'RegulatoryClauseCaptured.v1');

            return $this->find('regulatory_clauses', $tenantId, $id);
        }, 3);
    }

    public function relateVersions(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $source = $this->find('regulatory_instrument_versions', $tenantId, $data['instrument_version_id']);
            $related = $this->find('regulatory_instrument_versions', $tenantId, $data['related_instrument_version_id']);
            if ($source->id === $related->id) {
                throw ValidationException::withMessages(['related_instrument_version_id' => 'An instrument version cannot relate to itself.']);
            }
            $id = (string) Str::uuid();
            DB::table('regulatory_instrument_relationships')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'instrument_version_id' => $source->id,
                'related_instrument_version_id' => $related->id,
                'relationship_type' => $data['relationship_type'],
                'reason' => trim($data['reason']),
                'recorded_by' => $actorId,
                'created_at' => now(),
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_INSTRUMENT_RELATIONSHIP_RECORDED', 'REGULATORY_INSTRUMENT_RELATIONSHIP', $id, [
                'instrument_version_id' => $source->id,
                'related_instrument_version_id' => $related->id,
                'relationship_type' => $data['relationship_type'],
                'reason' => $data['reason'],
            ], 'RegulatoryInstrumentRelationshipRecorded.v1');

            return $this->find('regulatory_instrument_relationships', $tenantId, $id);
        }, 3);
    }

    public function decideApplicability(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $version = $this->find('regulatory_instrument_versions', $tenantId, $data['instrument_version_id']);
            $sourceVerification = $this->assertSourceVerified($tenantId, $version->id);
            if ((string) $version->recorded_by === $actorId || (string) $sourceVerification->verified_by === $actorId) {
                throw ValidationException::withMessages(['reviewer' => 'Applicability must be determined by an actor separate from source capture and source verification.']);
            }
            if ($data['clause_id'] ?? null) {
                $clause = $this->find('regulatory_clauses', $tenantId, $data['clause_id']);
                if ((string) $clause->instrument_version_id !== (string) $version->id) {
                    throw ValidationException::withMessages(['clause_id' => 'The clause must belong to the selected instrument version.']);
                }
                if ((string) $clause->recorded_by === $actorId) {
                    throw ValidationException::withMessages(['reviewer' => 'Applicability must be determined by a person separate from clause transcription.']);
                }
            }
            $facts = $data['factual_basis'] ?? [];
            if (! is_array($facts) || $facts === []) {
                throw ValidationException::withMessages(['factual_basis' => 'An applicability determination requires explicit factual evidence.']);
            }
            if ($data['determination'] === 'APPLIES' && trim((string) $data['legal_entity_id']) === '') {
                throw ValidationException::withMessages(['legal_entity_id' => 'An APPLIES determination must identify the affected legal entity.']);
            }
            $id = (string) Str::uuid();
            $now = now();
            DB::table('regulatory_applicability_profiles')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'profile_code' => strtoupper(trim($data['profile_code'])),
                'revision_number' => (int) $data['revision_number'],
                'instrument_version_id' => $version->id,
                'clause_id' => $data['clause_id'] ?? null,
                'legal_entity_id' => $data['legal_entity_id'] ?? null,
                'business_site_id' => $data['business_site_id'] ?? null,
                'activity_code' => $data['activity_code'] ?? null,
                'transaction_type' => $data['transaction_type'] ?? null,
                'taxpayer_category' => $data['taxpayer_category'] ?? null,
                'worker_category' => $data['worker_category'] ?? null,
                'product_category' => $data['product_category'] ?? null,
                'jurisdiction_code' => strtoupper($data['jurisdiction_code']),
                'region_code' => $data['region_code'] ?? null,
                'city_code' => $data['city_code'] ?? null,
                'determination' => $data['determination'],
                'factual_basis' => json_encode($facts, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'basis_summary' => trim($data['basis_summary']),
                'basis_sha256' => hash('sha256', $this->canonicalJson($facts)),
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'supersedes_profile_id' => $data['supersedes_profile_id'] ?? null,
                'created_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_APPLICABILITY_RECORDED', 'REGULATORY_APPLICABILITY_PROFILE', $id, [
                'instrument_version_id' => $version->id,
                'determination' => $data['determination'],
                'legal_entity_id' => $data['legal_entity_id'] ?? null,
                'basis_sha256' => hash('sha256', $this->canonicalJson($facts)),
                'reason' => $data['basis_summary'],
            ], 'RegulatoryApplicabilityRecorded.v1');

            return $this->find('regulatory_applicability_profiles', $tenantId, $id);
        }, 3);
    }

    public function createProposal(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $version = $this->find('regulatory_instrument_versions', $tenantId, $data['instrument_version_id']);
            $clause = $this->find('regulatory_clauses', $tenantId, $data['clause_id']);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $data['applicability_profile_id']);
            $sourceVerification = $this->assertSourceVerified($tenantId, $version->id);
            if ((string) $clause->instrument_version_id !== (string) $version->id
                || (string) $profile->instrument_version_id !== (string) $version->id
                || (string) ($profile->clause_id ?? '') !== (string) $clause->id
                || $profile->determination !== 'APPLIES'
                || (string) $version->recorded_by === $actorId
                || (string) $sourceVerification->verified_by === $actorId
                || (string) $clause->recorded_by === $actorId
                || (string) $profile->reviewed_by === $actorId) {
                throw ValidationException::withMessages(['applicability_profile_id' => 'The proposal requires a separately reviewed APPLIES profile for the same source version and clause.']);
            }
            if (! is_array($data['proposed_rule_payload']) || $data['proposed_rule_payload'] === []
                || ! is_array($data['test_vectors']) || $data['test_vectors'] === []) {
                throw ValidationException::withMessages(['proposed_rule_payload' => 'A rule proposal requires a structured payload and at least one test vector.']);
            }

            $id = (string) Str::uuid();
            $now = now();
            DB::table('regulatory_change_proposals')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'proposal_code' => strtoupper(trim($data['proposal_code'])),
                'proposal_type' => $data['proposal_type'],
                'title' => trim($data['title']),
                'rationale' => trim($data['rationale']),
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'applicability_profile_id' => $profile->id,
                'rule_domain' => $data['rule_domain'],
                'rule_code' => strtoupper(trim($data['rule_code'])),
                'proposed_rule_payload' => json_encode($data['proposed_rule_payload'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'impact_summary' => trim($data['impact_summary']),
                'test_vectors' => json_encode($data['test_vectors'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'status' => 'DRAFT',
                'proposed_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($data['impacts'] as $impact) {
                DB::table('regulatory_proposal_impacts')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'proposal_id' => $id,
                    'bounded_context' => strtoupper($impact['bounded_context']),
                    'transaction_type' => $impact['transaction_type'] ?? null,
                    'impacted_operation' => $impact['impacted_operation'] ?? null,
                    'risk_level' => $impact['risk_level'],
                    'impact_description' => trim($impact['impact_description']),
                    'created_at' => $now,
                ]);
            }
            if (count($data['impacts']) === 0) {
                throw ValidationException::withMessages(['impacts' => 'At least one bounded-context impact assessment is required.']);
            }
            $this->recordChange($tenantId, $actorId, 'REGULATORY_CHANGE_PROPOSED', 'REGULATORY_CHANGE_PROPOSAL', $id, [
                'proposal_code' => strtoupper(trim($data['proposal_code'])),
                'rule_domain' => $data['rule_domain'],
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'applicability_profile_id' => $profile->id,
                'reason' => $data['rationale'],
            ], 'RegulatoryChangeProposed.v1');

            return $this->find('regulatory_change_proposals', $tenantId, $id);
        }, 3);
    }

    public function submitProposal(string $tenantId, string $actorId, string $proposalId, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $proposalId, $reason): object {
            $proposal = $this->find('regulatory_change_proposals', $tenantId, $proposalId, true);
            if ($proposal->status !== 'DRAFT' || (string) $proposal->proposed_by !== $actorId) {
                throw ValidationException::withMessages(['proposal' => 'Only the proposal author may submit an unchanged draft proposal.']);
            }
            $this->assertSourceVerified($tenantId, $proposal->instrument_version_id);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $proposal->applicability_profile_id);
            if ($profile->determination !== 'APPLIES'
                || (string) $profile->clause_id !== (string) $proposal->clause_id
                || (string) $profile->reviewed_by === $actorId) {
                throw ValidationException::withMessages(['applicability' => 'A separately reviewed APPLIES determination is required before submission.']);
            }
            if (DB::table('regulatory_proposal_impacts')->where('tenant_id', $tenantId)->where('proposal_id', $proposalId)->count() < 1) {
                throw ValidationException::withMessages(['impacts' => 'At least one bounded-context impact assessment is required.']);
            }
            DB::table('regulatory_change_proposals')->where('tenant_id', $tenantId)->where('id', $proposalId)->update([
                'status' => 'SUBMITTED',
                'submitted_at' => now(),
                'updated_at' => now(),
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_CHANGE_SUBMITTED', 'REGULATORY_CHANGE_PROPOSAL', $proposalId, [
                'proposal_code' => $proposal->proposal_code,
                'reason' => $reason,
            ], 'RegulatoryChangeSubmitted.v1');

            return $this->find('regulatory_change_proposals', $tenantId, $proposalId);
        }, 3);
    }

    public function reviewProposal(string $tenantId, string $actorId, string $proposalId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $proposalId, $data): object {
            $proposal = $this->find('regulatory_change_proposals', $tenantId, $proposalId, true);
            if ($proposal->status !== 'SUBMITTED' || (string) $proposal->proposed_by === $actorId) {
                throw ValidationException::withMessages(['proposal' => 'Professional review requires a submitted proposal and a reviewer separate from its author.']);
            }
            $version = $this->find('regulatory_instrument_versions', $tenantId, $proposal->instrument_version_id);
            $clause = $this->find('regulatory_clauses', $tenantId, $proposal->clause_id);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $proposal->applicability_profile_id);
            $sourceVerification = $this->assertSourceVerified($tenantId, $version->id);
            $priorActors = [
                (string) $version->recorded_by,
                (string) $sourceVerification->verified_by,
                (string) $clause->recorded_by,
                (string) $profile->reviewed_by,
                (string) $proposal->proposed_by,
            ];
            if (in_array($actorId, $priorActors, true)) {
                throw ValidationException::withMessages(['reviewer' => 'Professional review must be performed by a person separate from source capture, source verification, clause transcription, applicability assessment and proposal authorship.']);
            }
            if ($data['decision'] === 'ACCEPT'
                && (! $data['source_text_verified'] || ! $data['applicability_verified']
                    || ! $data['impact_mapping_reviewed'] || ! $data['test_vectors_reviewed'])) {
                throw ValidationException::withMessages(['decision' => 'Acceptance requires all four source, applicability, impact and test-vector checks.']);
            }
            $id = (string) Str::uuid();
            DB::table('regulatory_review_decisions')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'proposal_id' => $proposalId,
                'reviewer_id' => $actorId,
                'decision' => $data['decision'],
                'qualification_code' => strtoupper(trim($data['qualification_code'])),
                'qualification_reference' => trim($data['qualification_reference']),
                'source_text_verified' => (bool) $data['source_text_verified'],
                'applicability_verified' => (bool) $data['applicability_verified'],
                'impact_mapping_reviewed' => (bool) $data['impact_mapping_reviewed'],
                'test_vectors_reviewed' => (bool) $data['test_vectors_reviewed'],
                'decision_reason' => trim($data['decision_reason']),
                'decided_at' => now(),
                'created_at' => now(),
            ]);
            if ($data['decision'] === 'REJECT' || $data['decision'] === 'DEFER') {
                DB::table('regulatory_change_proposals')->where('tenant_id', $tenantId)->where('id', $proposalId)->update([
                    'status' => $data['decision'] === 'REJECT' ? 'REJECTED' : 'DEFERRED',
                    'updated_at' => now(),
                ]);
            }
            $this->recordChange($tenantId, $actorId, 'REGULATORY_CHANGE_REVIEWED', 'REGULATORY_CHANGE_PROPOSAL', $proposalId, [
                'review_decision_id' => $id,
                'decision' => $data['decision'],
                'reason' => $data['decision_reason'],
            ], 'RegulatoryChangeReviewed.v1');

            return $this->find('regulatory_review_decisions', $tenantId, $id);
        }, 3);
    }

    public function approveProposal(string $tenantId, string $actorId, string $proposalId, string $approvalReference, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $proposalId, $approvalReference, $reason): object {
            $proposal = $this->find('regulatory_change_proposals', $tenantId, $proposalId, true);
            if ($proposal->status !== 'SUBMITTED' || (string) $proposal->proposed_by === $actorId) {
                throw ValidationException::withMessages(['proposal' => 'Compliance approval requires a submitted proposal and an approver separate from its author.']);
            }
            $review = DB::table('regulatory_review_decisions')
                ->where('tenant_id', $tenantId)
                ->where('proposal_id', $proposalId)
                ->orderByDesc('decided_at')
                ->orderByDesc('id')
                ->first();
            if ($review === null
                || $review->decision !== 'ACCEPT'
                || ! $review->source_text_verified
                || ! $review->applicability_verified
                || ! $review->impact_mapping_reviewed
                || ! $review->test_vectors_reviewed
                || (string) $review->reviewer_id === $actorId
                || (string) $review->reviewer_id === (string) $proposal->proposed_by) {
                throw ValidationException::withMessages(['professional_review' => 'A qualified accepted review from an independent professional is required before compliance approval.']);
            }
            $version = $this->find('regulatory_instrument_versions', $tenantId, $proposal->instrument_version_id);
            $sourceVerification = $this->assertSourceVerified($tenantId, $version->id);
            $clause = $this->find('regulatory_clauses', $tenantId, $proposal->clause_id);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $proposal->applicability_profile_id);
            $priorActors = [
                (string) $version->recorded_by,
                (string) $sourceVerification->verified_by,
                (string) $clause->recorded_by,
                (string) $profile->reviewed_by,
                (string) $proposal->proposed_by,
                (string) $review->reviewer_id,
            ];
            if (in_array($actorId, $priorActors, true)) {
                throw ValidationException::withMessages(['approver' => 'Compliance approval must be performed by a person separate from source capture, source verification, clause transcription, applicability assessment, proposal authorship and professional review.']);
            }
            $document = $this->verifySourceDocument($tenantId, $version->source_document_reference, $version->source_sha256);
            $authority = DB::table('regulatory_instruments')
                ->join('regulatory_authorities', function ($join): void {
                    $join->on('regulatory_authorities.id', '=', 'regulatory_instruments.authority_id')
                        ->on('regulatory_authorities.tenant_id', '=', 'regulatory_instruments.tenant_id');
                })
                ->where('regulatory_instruments.tenant_id', $tenantId)
                ->where('regulatory_instruments.id', $version->instrument_id)
                ->first(['regulatory_authorities.authority_name', 'regulatory_instruments.title', 'regulatory_instruments.instrument_number', 'regulatory_instruments.jurisdiction_code']);
            $ruleId = (string) Str::uuid();
            $now = now();
            $payload = $proposal->proposed_rule_payload;
            DB::table('statutory_rule_versions')->insert([
                'id' => $ruleId,
                'tenant_id' => $tenantId,
                'jurisdiction_code' => strtoupper((string) $authority->jurisdiction_code),
                'rule_domain' => $proposal->rule_domain,
                'rule_code' => $proposal->rule_code,
                'source_authority' => (string) $authority->authority_name,
                'source_title' => (string) $authority->title,
                'source_reference' => (string) ($version->source_url ?? $authority->instrument_number),
                'source_sha256' => strtolower((string) $document->sha256),
                'source_document_reference' => $document->id,
                'publication_date' => $version->publication_date,
                'effective_from' => $proposal->effective_from,
                'effective_to' => $proposal->effective_to,
                'rule_payload' => is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'verification_status' => 'UNVERIFIED',
                'verified_by' => null,
                'verified_at' => null,
                'professional_approval_reference' => null,
                'instrument_version_id' => $version->id,
                'clause_id' => $proposal->clause_id,
                'applicability_profile_id' => $proposal->applicability_profile_id,
                'change_proposal_id' => $proposalId,
                'activation_status' => 'INACTIVE',
                'activation_sha256' => null,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('regulatory_change_proposals')->where('tenant_id', $tenantId)->where('id', $proposalId)->update([
                'status' => 'APPROVED',
                'approved_by' => $actorId,
                'approved_at' => $now,
                'professional_approval_reference' => trim($approvalReference),
                'statutory_rule_version_id' => $ruleId,
                'updated_at' => $now,
            ]);
            DB::table('statutory_rule_versions')->where('tenant_id', $tenantId)->where('id', $ruleId)->update([
                'verification_status' => 'PROFESSIONAL_APPROVED',
                'verified_by' => $review->reviewer_id,
                'verified_at' => $review->decided_at,
                'professional_approval_reference' => trim($review->qualification_reference),
                'activation_status' => 'APPROVED_FOR_ACTIVATION',
                'updated_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_CHANGE_APPROVED', 'REGULATORY_CHANGE_PROPOSAL', $proposalId, [
                'statutory_rule_version_id' => $ruleId,
                'professional_reviewer_id' => $review->reviewer_id,
                'approval_reference' => $approvalReference,
                'reason' => $reason,
            ], 'RegulatoryChangeApproved.v1');

            return $this->find('statutory_rule_versions', $tenantId, $ruleId);
        }, 3);
    }

    public function activateRule(string $tenantId, string $actorId, string $proposalId, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $proposalId, $reason): object {
            $proposal = $this->find('regulatory_change_proposals', $tenantId, $proposalId, true);
            if ($proposal->status !== 'APPROVED' || $proposal->statutory_rule_version_id === null) {
                throw ValidationException::withMessages(['proposal' => 'Only an approved regulatory proposal with its immutable rule version can be activated.']);
            }
            $rule = $this->find('statutory_rule_versions', $tenantId, $proposal->statutory_rule_version_id, true);
            if ($rule->verification_status !== 'PROFESSIONAL_APPROVED' || $rule->activation_status !== 'APPROVED_FOR_ACTIVATION') {
                throw ValidationException::withMessages(['rule' => 'The rule must carry an independent professional review and a compliance approval before activation.']);
            }
            $review = DB::table('regulatory_review_decisions')->where('tenant_id', $tenantId)->where('proposal_id', $proposalId)
                ->orderByDesc('decided_at')->orderByDesc('id')->first();
            if ($review === null || $review->decision !== 'ACCEPT'
                || ! $review->source_text_verified || ! $review->applicability_verified
                || ! $review->impact_mapping_reviewed || ! $review->test_vectors_reviewed) {
                throw ValidationException::withMessages(['review' => 'The latest qualified professional review decision must be ACCEPT with all source, applicability, impact and test-vector checks.']);
            }
            $sourceVerification = $this->assertSourceVerified($tenantId, $rule->instrument_version_id);
            $version = $this->find('regulatory_instrument_versions', $tenantId, $rule->instrument_version_id);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $rule->applicability_profile_id);
            $clause = $this->find('regulatory_clauses', $tenantId, $rule->clause_id);
            $activationActors = [
                (string) $version->recorded_by,
                (string) $sourceVerification->verified_by,
                (string) $clause->recorded_by,
                (string) $profile->reviewed_by,
                (string) $proposal->proposed_by,
                (string) $review->reviewer_id,
                (string) $proposal->approved_by,
                $actorId,
            ];
            if (count(array_unique($activationActors)) !== 8) {
                throw ValidationException::withMessages(['activation' => 'Source capture, source verification, clause transcription, applicability assessment, proposal author, professional reviewer, compliance approver and statutory activator must be eight distinct actors.']);
            }
            if ($profile->determination !== 'APPLIES'
                || (string) $profile->instrument_version_id !== (string) $rule->instrument_version_id
                || (string) $profile->clause_id !== (string) $rule->clause_id
                || (string) $clause->instrument_version_id !== (string) $rule->instrument_version_id
                || $profile->effective_from > $rule->effective_from
                || ($rule->effective_to === null && $profile->effective_to !== null)
                || ($rule->effective_to !== null && $profile->effective_to !== null && $profile->effective_to < $rule->effective_to)) {
                throw ValidationException::withMessages(['applicability' => 'A rule cannot activate without a matching APPLIES profile and exact source clause.']);
            }
            $rulePayload = is_string($rule->rule_payload)
                ? json_decode($rule->rule_payload, true, 512, JSON_THROW_ON_ERROR)
                : (array) $rule->rule_payload;

            $activationPayload = [
                'tenant_id' => $tenantId,
                'proposal_id' => $proposalId,
                'rule_version_id' => (string) $rule->id,
                'source_document_reference' => (string) $rule->source_document_reference,
                'source_sha256' => strtolower((string) $rule->source_sha256),
                'instrument_version_id' => (string) $rule->instrument_version_id,
                'clause_id' => (string) $rule->clause_id,
                'applicability_profile_id' => (string) $rule->applicability_profile_id,
                'effective_from' => (string) $rule->effective_from,
                'effective_to' => $rule->effective_to,
                'rule_payload_sha256' => hash('sha256', $this->canonicalJson($rulePayload)),
                'clause_excerpt_sha256' => strtolower((string) $clause->excerpt_sha256),
                'applicability_basis_sha256' => strtolower((string) $profile->basis_sha256),
                'source_verification_id' => (string) $sourceVerification->id,
                'source_verified_by' => (string) $sourceVerification->verified_by,
                'source_verified_at' => (string) $sourceVerification->verified_at,
                'proposer_id' => (string) $proposal->proposed_by,
                'professional_reviewer_id' => (string) $review->reviewer_id,
                'compliance_approver_id' => (string) $proposal->approved_by,
                'activated_by' => $actorId,
                'activation_reason' => trim($reason),
            ];
            $activationHash = hash('sha256', $this->canonicalJson($activationPayload));
            $now = now();
            DB::table('regulatory_rule_activation_events')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'proposal_id' => $proposalId,
                'statutory_rule_version_id' => $rule->id,
                'proposer_id' => $proposal->proposed_by,
                'professional_reviewer_id' => $review->reviewer_id,
                'compliance_approver_id' => $proposal->approved_by,
                'activated_by' => $actorId,
                'activation_reason' => trim($reason),
                'activation_sha256' => $activationHash,
                'activated_at' => $now,
                'effective_from' => $rule->effective_from,
                'effective_to' => $rule->effective_to,
            ]);
            DB::table('statutory_rule_versions')->where('tenant_id', $tenantId)->where('id', $rule->id)->update([
                'activation_status' => 'ACTIVE',
                'activation_sha256' => $activationHash,
                'updated_at' => $now,
            ]);
            DB::table('regulatory_change_proposals')->where('tenant_id', $tenantId)->where('id', $proposalId)->update([
                'status' => 'ACTIVATED',
                'updated_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_RULE_ACTIVATED', 'STATUTORY_RULE_VERSION', (string) $rule->id, [
                'proposal_id' => $proposalId,
                'activation_sha256' => $activationHash,
                'effective_from' => $rule->effective_from,
                'effective_to' => $rule->effective_to,
                'reason' => $reason,
            ], 'RegulatoryRuleActivated.v1');

            return $this->find('statutory_rule_versions', $tenantId, $rule->id);
        }, 3);
    }

    public function createObligation(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $version = $this->find('regulatory_instrument_versions', $tenantId, $data['instrument_version_id']);
            $clause = $this->find('regulatory_clauses', $tenantId, $data['clause_id']);
            $profile = $this->find('regulatory_applicability_profiles', $tenantId, $data['applicability_profile_id']);
            $this->assertSourceVerified($tenantId, $version->id);
            $authorityId = DB::table('regulatory_instruments')->where('tenant_id', $tenantId)->where('id', $version->instrument_id)->value('authority_id');
            if ($clause->instrument_version_id !== $version->id
                || $profile->instrument_version_id !== $version->id
                || $profile->clause_id !== $clause->id
                || $profile->determination !== 'APPLIES') {
                throw ValidationException::withMessages(['applicability_profile_id' => 'The obligation must link to the exact source clause and an APPLIES profile.']);
            }
            $id = (string) Str::uuid();
            $now = now();
            DB::table('regulatory_obligations')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'obligation_code' => strtoupper(trim($data['obligation_code'])),
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'authority_id' => $authorityId,
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'applicability_profile_id' => $profile->id,
                'responsible_role_code' => strtoupper($data['responsible_role_code']),
                'responsible_user_id' => $data['responsible_user_id'] ?? null,
                'frequency_code' => $data['frequency_code'],
                'due_rule' => json_encode($data['due_rule'], JSON_THROW_ON_ERROR),
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'status' => 'ACTIVE',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->recordChange($tenantId, $actorId, 'REGULATORY_OBLIGATION_REGISTERED', 'REGULATORY_OBLIGATION', $id, [
                'obligation_code' => strtoupper(trim($data['obligation_code'])),
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'reason' => $data['reason'],
            ], 'RegulatoryObligationRegistered.v1');

            return $this->find('regulatory_obligations', $tenantId, $id);
        }, 3);
    }

    public function recordOccurrence(string $tenantId, string $actorId, string $obligationId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $obligationId, $data): object {
            $obligation = $this->find('regulatory_obligations', $tenantId, $obligationId);
            if ($obligation->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['obligation' => 'Only an active obligation may receive a reporting occurrence.']);
            }
            $existing = DB::table('regulatory_obligation_occurrences')->where('tenant_id', $tenantId)
                ->where('obligation_id', $obligationId)->where('period_key', $data['period_key'])->lockForUpdate()->first();
            $status = $data['status'] ?? 'OPEN';
            $now = now();
            $documentId = null;
            if (in_array($status, ['SUBMITTED', 'COMPLETED'], true)) {
                if (empty($data['evidence_document_reference']) || empty($data['submission_reference'])) {
                    throw ValidationException::withMessages(['evidence_document_reference' => 'Submission/completion requires stored evidence and an external submission reference.']);
                }
                $doc = app(DocumentIntegrationService::class)->verifyStoredDocumentChecksum($tenantId, $data['evidence_document_reference']);
                $documentId = $doc->id;
            } elseif ($status === 'WAIVED') {
                if (mb_strlen(trim((string) ($data['waiver_reason'] ?? ''))) < 10) {
                    throw ValidationException::withMessages(['waiver_reason' => 'A waiver requires a documented reason of at least 10 characters.']);
                }
            } elseif (! in_array($status, ['OPEN', 'OVERDUE'], true)) {
                throw ValidationException::withMessages(['status' => 'Unsupported obligation occurrence status.']);
            }

            if ($existing === null) {
                $id = (string) Str::uuid();
                DB::table('regulatory_obligation_occurrences')->insert([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'obligation_id' => $obligationId,
                    'period_key' => trim($data['period_key']),
                    'due_date' => $data['due_date'],
                    'status' => $status,
                    'completed_at' => in_array($status, ['SUBMITTED', 'COMPLETED', 'WAIVED'], true) ? $now : null,
                    'evidence_document_reference' => $documentId,
                    'submission_reference' => $data['submission_reference'] ?? null,
                    'waiver_reason' => $data['waiver_reason'] ?? null,
                    'recorded_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                if (! in_array($existing->status, ['OPEN', 'OVERDUE'], true)) {
                    throw ValidationException::withMessages(['period_key' => 'A submitted, completed or waived obligation occurrence is immutable.']);
                }
                DB::table('regulatory_obligation_occurrences')->where('tenant_id', $tenantId)->where('id', $existing->id)->update([
                    'status' => $status,
                    'completed_at' => in_array($status, ['SUBMITTED', 'COMPLETED', 'WAIVED'], true) ? $now : null,
                    'evidence_document_reference' => $documentId,
                    'submission_reference' => $data['submission_reference'] ?? null,
                    'waiver_reason' => $data['waiver_reason'] ?? null,
                    'updated_at' => $now,
                ]);
                $id = $existing->id;
            }
            $this->recordChange($tenantId, $actorId, 'REGULATORY_OBLIGATION_OCCURRENCE_RECORDED', 'REGULATORY_OBLIGATION_OCCURRENCE', $id, [
                'obligation_id' => $obligationId,
                'period_key' => $data['period_key'],
                'status' => $status,
                'reason' => $data['reason'] ?? ($data['waiver_reason'] ?? 'Record regulatory reporting occurrence evidence.'),
            ], 'RegulatoryObligationOccurrenceRecorded.v1');

            return $this->find('regulatory_obligation_occurrences', $tenantId, $id);
        }, 3);
    }

    public function sourceMonitor(string $tenantId, string $instrumentId, string $versionId): array
    {
        $instrument = $this->find('regulatory_instruments', $tenantId, $instrumentId);
        $version = $this->find('regulatory_instrument_versions', $tenantId, $versionId);
        if ((string) $version->instrument_id !== (string) $instrument->id) {
            throw ValidationException::withMessages(['instrument_version_id' => 'The source version does not belong to the selected tenant instrument.']);
        }

        $monitor = DB::table('regulatory_source_monitors')
            ->where('tenant_id', $tenantId)
            ->where('instrument_version_id', $versionId)
            ->first();
        $observations = $monitor === null ? [] : DB::table('regulatory_source_monitor_observations')
            ->where('tenant_id', $tenantId)
            ->where('monitor_id', $monitor->id)
            ->orderByDesc('observation_sequence')
            ->limit(20)
            ->get()
            ->all();

        return ['monitor' => $monitor, 'observations' => $observations];
    }

    public function configureSourceMonitor(
        string $tenantId,
        string $actorId,
        string $instrumentId,
        string $versionId,
        array $data,
    ): array {
        return DB::transaction(function () use ($tenantId, $actorId, $instrumentId, $versionId, $data): array {
            $instrument = $this->find('regulatory_instruments', $tenantId, $instrumentId);
            $version = $this->find('regulatory_instrument_versions', $tenantId, $versionId);
            if ((string) $version->instrument_id !== (string) $instrument->id) {
                throw ValidationException::withMessages(['instrument_version_id' => 'The source version does not belong to the selected tenant instrument.']);
            }

            $authority = $this->find('regulatory_authorities', $tenantId, $instrument->authority_id);
            $this->assertOfficialSourceUrl($authority, (string) ($version->source_url ?? ''));
            $enabled = (bool) $data['enabled'];
            $intervalHours = (int) $data['interval_hours'];
            $existing = DB::table('regulatory_source_monitors')
                ->where('tenant_id', $tenantId)
                ->where('instrument_version_id', $versionId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->monitor_status === 'REVIEW_REQUIRED' && $enabled) {
                throw ValidationException::withMessages([
                    'enabled' => 'A detected source change is held for review. Capture and verify a new immutable source version before monitoring it.',
                ]);
            }

            $now = now();
            $status = $enabled ? 'ACTIVE' : (($existing?->monitor_status === 'REVIEW_REQUIRED') ? 'REVIEW_REQUIRED' : 'PAUSED');
            if ($existing === null) {
                $monitorId = (string) Str::uuid();
                DB::table('regulatory_source_monitors')->insert([
                    'id' => $monitorId,
                    'tenant_id' => $tenantId,
                    'instrument_version_id' => $versionId,
                    'monitor_status' => $status,
                    'interval_hours' => $intervalHours,
                    'next_check_at' => $enabled ? $now : null,
                    'created_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $monitorId = (string) $existing->id;
                DB::table('regulatory_source_monitors')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $monitorId)
                    ->update([
                        'monitor_status' => $status,
                        'interval_hours' => $intervalHours,
                        'next_check_at' => $enabled ? $now : null,
                        'updated_at' => $now,
                    ]);
            }

            $this->recordChange(
                $tenantId,
                $actorId,
                'REGULATORY_SOURCE_MONITOR_CONFIGURED',
                'REGULATORY_SOURCE_MONITOR',
                $monitorId,
                [
                    'instrument_id' => $instrumentId,
                    'instrument_version_id' => $versionId,
                    'enabled' => $enabled,
                    'interval_hours' => $intervalHours,
                    'reason' => $data['reason'],
                    'automatic_rule_update' => false,
                    'automatic_statutory_activation' => false,
                ],
                'RegulatorySourceMonitorConfigured.v1',
            );

            return $this->sourceMonitor($tenantId, $instrumentId, $versionId);
        }, 3);
    }

    private function assertSourceVerified(string $tenantId, string $versionId): object
    {
        $verification = DB::table('regulatory_source_verifications')
            ->where('tenant_id', $tenantId)
            ->where('instrument_version_id', $versionId)
            ->orderByDesc('verification_sequence')
            ->first();
        if ($verification === null
            || $verification->decision !== 'VERIFIED'
            || ! $verification->official_source_confirmed
            || ! $verification->checksum_confirmed
            || ! $verification->metadata_complete) {
            throw ValidationException::withMessages(['source_verification' => 'The latest source verification must confirm the official source, checksum and complete metadata. A later review or rejection supersedes an earlier verification.']);
        }

        return $verification;
    }

    private function verifySourceDocument(string $tenantId, string $documentId, string $expectedHash): object
    {
        if (! Str::isUuid($documentId) || ! preg_match('/^[a-f0-9]{64}$/Di', $expectedHash)) {
            throw ValidationException::withMessages(['source_document_reference' => 'A stored document UUID and SHA-256 are required.']);
        }
        $document = app(DocumentIntegrationService::class)->verifyStoredDocumentChecksum($tenantId, $documentId);
        if (strtoupper((string) $document->document_type) !== 'STATUTORY_SOURCE'
            || ! hash_equals(strtolower((string) $document->sha256), strtolower($expectedHash))
            || $document->checksum_verified_at === null) {
            throw ValidationException::withMessages(['source_document_reference' => 'The stored document must be classified as STATUTORY_SOURCE and match the source checksum.']);
        }

        return $document;
    }

    private function assertOfficialSourceUrl(object $authority, string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? null) !== 'https' || $host === '') {
            throw ValidationException::withMessages(['source_url' => 'Official source URLs must use HTTPS and include a valid host.']);
        }
        $domains = $this->jsonArray($authority->official_domains);
        $siteHost = strtolower((string) (parse_url((string) ($authority->official_website_url ?? ''), PHP_URL_HOST) ?: ''));
        if ($siteHost !== '') {
            $domains[] = $siteHost;
        }
        $domains = array_values(array_unique(array_map('strtolower', $domains)));
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return;
            }
        }
        throw ValidationException::withMessages(['source_url' => 'The source URL host is not in the official-domain allowlist for the issuing authority.']);
    }

    private function find(string $table, string $tenantId, string $id, bool $lock = false): object
    {
        $query = DB::table($table)->where('tenant_id', $tenantId)->where('id', $id);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first() ?? throw ValidationException::withMessages(['record' => 'The requested regulatory record was not found in this tenant.']);
    }

    private function recordChange(
        string $tenantId,
        string $actorId,
        string $action,
        string $objectType,
        string $objectId,
        array $scope,
        string $eventType,
    ): void {
        $reason = trim((string) ($scope['reason'] ?? ''));
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reason' => 'A regulatory audit reason of 10 to 1000 characters is required.']);
        }
        $now = now();
        $correlationId = (string) Str::uuid();
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'scope' => json_encode($scope, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'reason' => $reason,
            'correlation_id' => $correlationId,
            'occurred_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $payload = json_encode([
            'schema_version' => 1,
            'event_type' => $eventType,
            'tenant_id' => $tenantId,
            'aggregate_type' => $objectType,
            'aggregate_id' => $objectId,
            'actor_id' => $actorId,
            'correlation_id' => $correlationId,
            'occurred_at' => $now->toIso8601String(),
            'attributes' => $scope,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        DB::table('integration_outbox_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'endpoint_id' => null,
            'event_key' => $eventType.':'.$objectId.':'.$correlationId,
            'event_type' => $eventType,
            'aggregate_type' => $objectType,
            'aggregate_id' => $objectId,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $payload),
            'status' => 'PENDING',
            'attempt_count' => 0,
            'available_at' => $now,
            'locked_at' => null,
            'delivered_at' => null,
            'last_error_code' => null,
            'last_error_summary' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function legalSourceCatalogue(string $tenantId): array
    {
        $catalogue = $this->readLegalSourceCatalogue();
        $imported = DB::table('regulatory_legal_source_discovery_items')
            ->where('tenant_id', $tenantId)
            ->where('catalogue_id', $catalogue['catalogue_id'])
            ->where('catalogue_version', $catalogue['catalogue_version'])
            ->get(['source_code', 'id', 'imported_at', 'catalogue_sha256'])
            ->keyBy('source_code');

        $catalogueSha256 = hash('sha256', $this->canonicalJson($catalogue));
        foreach ($catalogue['sources'] as &$source) {
            $record = $imported->get($source['source_code']);
            $source['tenant_import_status'] = $record === null
                ? 'NOT_IMPORTED'
                : (hash_equals((string) $record->catalogue_sha256, $catalogueSha256) ? 'IMPORTED' : 'CONTENT_CONFLICT');
            $source['tenant_discovery_item_id'] = $record?->id;
            $source['tenant_imported_at'] = $record?->imported_at;
        }
        unset($source);

        $catalogue['catalogue_sha256'] = $catalogueSha256;

        return $catalogue;
    }

    /**
     * Import selected register entries as discovery records only.
     *
     * A discovery record is deliberately separate from regulatory_instruments:
     * it does not represent a captured or verified legal instrument.
     *
     * @param  array<int, string>  $sourceCodes
     */
    public function importLegalSourceCatalogue(
        string $tenantId,
        string $actorId,
        array $sourceCodes,
        string $catalogueVersion,
        string $reason,
    ): array {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reason' => 'An import reason of 10 to 1000 characters is required.']);
        }

        $catalogue = $this->readLegalSourceCatalogue();
        if (! hash_equals((string) $catalogue['catalogue_version'], $catalogueVersion)) {
            throw ValidationException::withMessages(['catalogue_version' => 'The requested legal-source catalogue version is not available. Refresh the catalogue and submit the current version.']);
        }

        $entriesByCode = [];
        foreach ($catalogue['sources'] as $entry) {
            $entriesByCode[(string) $entry['source_code']] = $entry;
        }

        $requestedCodes = array_values(array_unique(array_map(
            static fn ($code): string => strtoupper(trim((string) $code)),
            $sourceCodes,
        )));
        if ($requestedCodes === []) {
            throw ValidationException::withMessages(['source_codes' => 'Select at least one legal-source discovery entry.']);
        }
        if (count($requestedCodes) > 50) {
            throw ValidationException::withMessages(['source_codes' => 'A single import is limited to 50 discovery entries.']);
        }
        $unknownCodes = array_values(array_diff($requestedCodes, array_keys($entriesByCode)));
        if ($unknownCodes !== []) {
            throw ValidationException::withMessages(['source_codes' => 'The selection contains source codes that are not in this catalogue version: '.implode(', ', $unknownCodes)]);
        }

        $catalogueId = (string) $catalogue['catalogue_id'];
        $catalogueSha256 = hash('sha256', $this->canonicalJson($catalogue));
        $sourceRegisterPin = (string) $catalogue['source_register_git_blob_sha1'];

        return DB::transaction(function () use (
            $tenantId,
            $actorId,
            $requestedCodes,
            $entriesByCode,
            $catalogueId,
            $catalogueVersion,
            $catalogueSha256,
            $sourceRegisterPin,
            $reason,
        ): array {
            $results = [];

            foreach ($requestedCodes as $sourceCode) {
                DB::selectOne(
                    'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                    [$tenantId.':'.$catalogueId.':'.$catalogueVersion.':'.$sourceCode],
                );

                $existing = DB::table('regulatory_legal_source_discovery_items')
                    ->where('tenant_id', $tenantId)
                    ->where('catalogue_id', $catalogueId)
                    ->where('catalogue_version', $catalogueVersion)
                    ->where('source_code', $sourceCode)
                    ->first();

                if ($existing !== null) {
                    if (! hash_equals((string) $existing->catalogue_sha256, $catalogueSha256)) {
                        throw ValidationException::withMessages([
                            'catalogue_version' => 'This source code was previously imported from different catalogue content under the same version. Publish a new catalogue version before retrying.',
                        ]);
                    }

                    $results[] = [
                        'source_code' => $sourceCode,
                        'discovery_item_id' => (string) $existing->id,
                        'status' => 'ALREADY_IMPORTED',
                    ];

                    continue;
                }

                $entry = $entriesByCode[$sourceCode];
                $url = (string) $entry['source_url'];
                $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?: ''));
                if (parse_url($url, PHP_URL_SCHEME) !== 'https' || $host === ''
                    || $host !== strtolower((string) $entry['source_host'])) {
                    throw ValidationException::withMessages([
                        'source_codes' => 'A selected legal-source entry has a malformed HTTPS URL/host pair.',
                    ]);
                }

                $now = now();
                $itemId = (string) Str::uuid();
                DB::table('regulatory_legal_source_discovery_items')->insert([
                    'id' => $itemId,
                    'tenant_id' => $tenantId,
                    'catalogue_id' => $catalogueId,
                    'catalogue_version' => $catalogueVersion,
                    'catalogue_sha256' => $catalogueSha256,
                    'source_register_git_blob_sha1' => $sourceRegisterPin,
                    'source_code' => $sourceCode,
                    'source_title' => trim((string) $entry['title']),
                    'source_aliases' => json_encode($entry['aliases'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'source_url' => $url,
                    'source_host' => $host,
                    'source_host_directory_authority_code' => $entry['source_host_directory_authority_code'] ?? null,
                    'source_published_on' => $entry['source_published_on'],
                    'source_listed_on' => $entry['source_listed_on'],
                    'source_listing_url' => $entry['source_listing_url'],
                    'source_publication_reference' => $entry['source_publication_reference'],
                    'source_kind' => $entry['source_kind'],
                    'instrument_type' => $entry['instrument_type'],
                    'related_identifiers' => json_encode($entry['related_identifiers'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'register_sections' => json_encode($entry['source_register_sections'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'sector_codes' => json_encode($entry['sector_codes'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'discovery_status' => 'DISCOVERED',
                    'source_capture_status' => 'NOT_CAPTURED',
                    'source_integrity_status' => 'NOT_VERIFIED',
                    'official_source_verification_status' => 'NOT_VERIFIED',
                    'legal_applicability_status' => 'NOT_DETERMINED',
                    'statutory_activation_status' => 'NOT_ACTIVE',
                    'rule_payload_seeded' => false,
                    'statutory_rule_created' => false,
                    'statutory_activation' => false,
                    'imported_by' => $actorId,
                    'import_reason' => $reason,
                    'imported_at' => $now,
                    'created_at' => $now,
                ]);

                $this->recordChange(
                    $tenantId,
                    $actorId,
                    'REGULATORY_LEGAL_SOURCE_DISCOVERED',
                    'REGULATORY_LEGAL_SOURCE_DISCOVERY_ITEM',
                    $itemId,
                    [
                        'catalogue_id' => $catalogueId,
                        'catalogue_version' => $catalogueVersion,
                        'catalogue_sha256' => $catalogueSha256,
                        'source_register_git_blob_sha1' => $sourceRegisterPin,
                        'source_code' => $sourceCode,
                        'source_title' => (string) $entry['title'],
                        'source_url' => $url,
                        'source_host_directory_authority_code' => $entry['source_host_directory_authority_code'] ?? null,
                        'source_published_on' => $entry['source_published_on'],
                        'source_listed_on' => $entry['source_listed_on'],
                        'source_listing_url' => $entry['source_listing_url'],
                        'source_publication_reference' => $entry['source_publication_reference'],
                        'discovery_only' => true,
                        'source_captured' => false,
                        'official_source_verified' => false,
                        'legal_applicability_determined' => false,
                        'rule_payload_seeded' => false,
                        'statutory_rule_created' => false,
                        'statutory_activation' => false,
                        'reason' => $reason,
                    ],
                    'RegulatoryLegalSourceDiscovered.v1',
                );

                $results[] = [
                    'source_code' => $sourceCode,
                    'discovery_item_id' => $itemId,
                    'status' => 'IMPORTED',
                ];
            }

            $importedCount = count(array_filter($results, static fn (array $row): bool => $row['status'] === 'IMPORTED'));

            return [
                'catalogue_id' => $catalogueId,
                'catalogue_version' => $catalogueVersion,
                'catalogue_sha256' => $catalogueSha256,
                'source_register_git_blob_sha1' => $sourceRegisterPin,
                'results' => $results,
                'imported_count' => $importedCount,
                'already_imported_count' => count($results) - $importedCount,
                'discovery_only' => true,
                'statutory_rules_created' => false,
                'statutory_activation' => false,
            ];
        }, 3);
    }

    private function readAuthorityCatalogue(): array
    {
        $path = base_path('resources/regulatory/ethiopia-authority-catalogue.v1.json');
        $contents = file_get_contents($path);
        if (! is_string($contents) || $contents === '') {
            throw new RuntimeException('The versioned Ethiopia authority catalogue resource is missing or empty.');
        }

        $catalogue = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($catalogue)
            || ($catalogue['schema_version'] ?? null) !== '1.0.0'
            || ($catalogue['catalogue_id'] ?? null) !== 'ET-AUTHORITY-DISCOVERY'
            || ! is_string($catalogue['catalogue_version'] ?? null)
            || ! is_array($catalogue['source_files'] ?? null)
            || count($catalogue['source_files']) !== 2
            || ! is_array($catalogue['authorities'] ?? null)
            || ! is_array($catalogue['sectors'] ?? null)
        ) {
            throw new RuntimeException('The Ethiopia authority catalogue does not match its versioned schema.');
        }

        foreach ($catalogue['authorities'] as $entry) {
            if (! is_array($entry)
                || ! is_string($entry['authority_code'] ?? null)
                || ! is_string($entry['authority_name'] ?? null)
                || ! is_array($entry['official_domains'] ?? null)
                || ! is_array($entry['sector_codes'] ?? null)
            ) {
                throw new RuntimeException('An Ethiopia authority catalogue entry is incomplete.');
            }
        }

        return $catalogue;
    }

    private function readLegalSourceCatalogue(): array
    {
        $path = base_path('resources/regulatory/ethiopia-legal-source-catalogue.v1.json');
        $contents = file_get_contents($path);
        if (! is_string($contents) || $contents === '') {
            throw new RuntimeException('The versioned Ethiopia legal-source catalogue is missing or empty.');
        }

        $catalogue = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($catalogue)
            || ($catalogue['catalogue_id'] ?? null) !== 'ET-LEGAL-SOURCE-DISCOVERY'
            || ($catalogue['catalogue_version'] ?? null) !== '1.1.0'
            || ($catalogue['catalogue_status'] ?? null) !== 'DISCOVERY_ONLY'
            || ($catalogue['country_code'] ?? null) !== 'ETH'
            || ($catalogue['source_register_path'] ?? null) !== 'docs/localization/ethiopia-legal-regulatory-register.md'
            || ! preg_match('/^[a-f0-9]{40}$/D', (string) ($catalogue['source_register_git_blob_sha1'] ?? ''))
            || ! is_array($catalogue['sources'] ?? null)
            || count($catalogue['sources']) !== (int) ($catalogue['entry_count'] ?? 0)
        ) {
            throw new RuntimeException('The Ethiopia legal-source catalogue does not match its discovery schema.');
        }

        $seen = [];
        foreach ($catalogue['sources'] as $entry) {
            if (! is_array($entry)
                || ! is_string($entry['source_code'] ?? null)
                || ! is_string($entry['title'] ?? null)
                || ! is_string($entry['source_url'] ?? null)
                || ! is_string($entry['source_host'] ?? null)
                || ! is_array($entry['aliases'] ?? null)
                || ! is_array($entry['related_identifiers'] ?? null)
                || ! is_array($entry['source_register_sections'] ?? null)
                || ! is_array($entry['sector_codes'] ?? null)
                || ! array_key_exists('source_published_on', $entry)
                || ! array_key_exists('source_listed_on', $entry)
                || ! array_key_exists('source_listing_url', $entry)
                || ! array_key_exists('source_publication_reference', $entry)
                || ($entry['source_published_on'] !== null && ! $this->isValidSourceDate($entry['source_published_on']))
                || ($entry['source_listed_on'] !== null && ! $this->isValidSourceDate($entry['source_listed_on']))
                || ($entry['source_listing_url'] !== null
                    && (! is_string($entry['source_listing_url']) || trim($entry['source_listing_url']) === ''))
                || ($entry['source_publication_reference'] !== null
                    && (! is_string($entry['source_publication_reference']) || trim($entry['source_publication_reference']) === ''))
                || (($entry['source_published_on'] === null) !== ($entry['source_publication_reference'] === null))
                || (($entry['source_listed_on'] === null) !== ($entry['source_listing_url'] === null))
                || ($entry['discovery_status'] ?? null) !== 'DISCOVERED'
                || ($entry['source_capture_status'] ?? null) !== 'NOT_CAPTURED'
                || ($entry['source_integrity_status'] ?? null) !== 'NOT_VERIFIED'
                || ($entry['official_source_verification_status'] ?? null) !== 'NOT_VERIFIED'
                || ($entry['legal_applicability_status'] ?? null) !== 'NOT_DETERMINED'
                || ($entry['statutory_activation_status'] ?? null) !== 'NOT_ACTIVE'
                || ($entry['rate_parameters'] ?? null) !== null
                || ($entry['rule_payload'] ?? null) !== null
                || ($entry['requires_private_source_capture'] ?? false) !== true
                || ($entry['requires_independent_source_verification'] ?? false) !== true
            ) {
                throw new RuntimeException('An Ethiopia legal-source discovery entry is incomplete or contains a prohibited legal-rule value.');
            }

            if (isset($seen[$entry['source_code']])) {
                throw new RuntimeException('The Ethiopia legal-source catalogue contains duplicate source codes.');
            }
            $seen[$entry['source_code']] = true;

            $host = strtolower((string) (parse_url($entry['source_url'], PHP_URL_HOST) ?: ''));
            if (parse_url($entry['source_url'], PHP_URL_SCHEME) !== 'https'
                || $host === ''
                || $host !== strtolower($entry['source_host'])) {
                throw new RuntimeException('A legal-source discovery URL is not a matching HTTPS host.');
            }

            if ($entry['source_listing_url'] !== null) {
                $listingHost = strtolower((string) (parse_url($entry['source_listing_url'], PHP_URL_HOST) ?: ''));
                if (parse_url($entry['source_listing_url'], PHP_URL_SCHEME) !== 'https'
                    || $listingHost === ''
                    || $listingHost !== strtolower($entry['source_host'])) {
                    throw new RuntimeException('A legal-source listing URL is not a matching HTTPS host.');
                }
            }
        }

        return $catalogue;
    }

    private function isValidSourceDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $value)) {
            return false;
        }

        $date = \\DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \\DateTimeImmutable::getLastErrors();

        return $date !== false
            && $date->format('Y-m-d') === $value
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    private function authorityCatalogueImportEventKey(string $catalogueId, string $catalogueVersion, string $authorityCode): string
    {
        return 'ET-AUTHORITY-IMPORT:'.$catalogueId.':'.$catalogueVersion.':'.$authorityCode;
    }

    private function normalizedStringList(array $values): array
    {
        $normalized = array_values(array_unique(array_map(
            static fn ($value): string => strtolower(trim((string) $value)),
            $values,
        )));
        sort($normalized, SORT_STRING);

        return $normalized;
    }

    private function canonicalJson(array $value): string
    {
        $normalize = function ($item) use (&$normalize) {
            if (! is_array($item)) {
                return $item;
            }
            if (! array_is_list($item)) {
                ksort($item);
            }
            foreach ($item as $key => $child) {
                $item[$key] = $normalize($child);
            }

            return $item;
        };

        return json_encode($normalize($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function jsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function pageSize(array $filters): int
    {
        return max(1, min(100, (int) ($filters['per_page'] ?? 25)));
    }
}
