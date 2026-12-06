<?php

declare(strict_types=1);

namespace App\Services\Localization;

use RuntimeException;

/**
 * Resolves an official-source hostname to one public IPv4 address.
 *
 * The returned address is pinned into cURL so a second DNS lookup cannot
 * rebind the hostname between validation and connection.
 */
class PublicOfficialSourceAddressResolver
{
    private const NON_PUBLIC_IPV4_CIDRS = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];

    public function resolve(string $hostname): string
    {
        $host = strtolower(rtrim(trim($hostname), '.'));
        if ($host === ''
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || filter_var($host, FILTER_VALIDATE_IP) !== false
        ) {
            throw new RuntimeException('The official-source hostname is invalid.');
        }

        $records = $this->lookupARecords($host);
        if ($records === []) {
            throw new RuntimeException('The official-source hostname did not resolve to a public IPv4 address.');
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = is_array($record) ? (string) ($record['ip'] ?? '') : '';
            if (! $this->isPublicIpv4($address)) {
                throw new RuntimeException('The official-source hostname resolved to a non-public or invalid IPv4 address.');
            }
            $addresses[$address] = true;
        }

        $publicAddresses = array_keys($addresses);
        sort($publicAddresses, SORT_STRING);

        return $publicAddresses[0];
    }

    public function isPublicIpv4(string $address): bool
    {
        if (filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false) {
            return false;
        }

        $packedAddress = inet_pton($address);
        if ($packedAddress === false || strlen($packedAddress) !== 4) {
            return false;
        }

        foreach (self::NON_PUBLIC_IPV4_CIDRS as $cidr) {
            [$network, $prefixText] = explode('/', $cidr, 2);
            $packedNetwork = inet_pton($network);
            $prefix = (int) $prefixText;
            if ($packedNetwork === false) {
                continue;
            }

            $wholeBytes = intdiv($prefix, 8);
            if (substr($packedAddress, 0, $wholeBytes) !== substr($packedNetwork, 0, $wholeBytes)) {
                continue;
            }

            $remainingBits = $prefix % 8;
            if ($remainingBits === 0) {
                return false;
            }

            $mask = (0xff << (8 - $remainingBits)) & 0xff;
            if ((ord($packedAddress[$wholeBytes]) & $mask) === (ord($packedNetwork[$wholeBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array{ip?: string}>
     */
    protected function lookupARecords(string $hostname): array
    {
        $records = @dns_get_record($hostname, DNS_A);

        if (! is_array($records)) {
            return [];
        }

        return array_values(array_filter(
            $records,
            static fn (mixed $record): bool => is_array($record) && isset($record['ip']) && is_string($record['ip']),
        ));
    }
}
