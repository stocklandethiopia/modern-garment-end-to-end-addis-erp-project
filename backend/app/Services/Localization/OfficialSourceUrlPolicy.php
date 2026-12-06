<?php

declare(strict_types=1);

namespace App\Services\Localization;

use RuntimeException;

final class OfficialSourceUrlPolicy
{
    /**
     * Validate a source URL against one authority's exact official host list.
     *
     * Only HTTPS DNS hostnames on the configured allowlist are accepted.
     * Credentials, IP literals, malformed hosts and non-default ports are
     * rejected before either persistence or a server-side network request.
     *
     * Query strings and fragments are retained because official legal source
     * pages may use them for document revision or clause navigation.
     *
     * @param  array<int, string>|string|null  $officialDomains
     */
    public function assertAllowed(string $url, mixed $officialDomains, ?string $officialWebsite = null): void
    {
        if ($url === '' || trim($url) !== $url || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            throw new RuntimeException('The official source URL contains whitespace or control characters.');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new RuntimeException('The official source URL is malformed.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        $port = $parts['port'] ?? null;

        if ($scheme !== 'https'
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || ($port !== null && (int) $port !== 443)
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || ! str_contains($host, '.')) {
            throw new RuntimeException('Official source URLs must use HTTPS on an allowlisted DNS hostname without credentials, IP literals or nonstandard ports.');
        }

        $domains = is_array($officialDomains)
            ? $officialDomains
            : (json_decode((string) $officialDomains, true) ?: []);

        if (! is_array($domains)) {
            throw new RuntimeException('The issuing authority has no valid official-domain allowlist.');
        }

        $websiteParts = $officialWebsite !== null ? parse_url($officialWebsite) : false;
        if (is_array($websiteParts)) {
            $websiteHost = strtolower(rtrim((string) ($websiteParts['host'] ?? ''), '.'));
            $websitePort = $websiteParts['port'] ?? null;
            $websiteIsSecureDnsHost = strtolower((string) ($websiteParts['scheme'] ?? '')) === 'https'
                && $websiteHost !== ''
                && ! isset($websiteParts['user'])
                && ! isset($websiteParts['pass'])
                && ($websitePort === null || (int) $websitePort === 443)
                && filter_var($websiteHost, FILTER_VALIDATE_IP) === false
                && filter_var($websiteHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
                && str_contains($websiteHost, '.');

            if ($websiteIsSecureDnsHost) {
                $domains[] = $websiteHost;
            }
        }

        foreach (array_unique(array_map(
            static fn ($domain): string => strtolower(rtrim(ltrim(trim((string) $domain), '.'), '.')),
            $domains,
        )) as $domain) {
            if ($domain === ''
                || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
                || ! str_contains($domain, '.')) {
                continue;
            }

            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return;
            }
        }

        throw new RuntimeException('The source URL host is not in the issuing authority official-domain allowlist.');
    }
}
