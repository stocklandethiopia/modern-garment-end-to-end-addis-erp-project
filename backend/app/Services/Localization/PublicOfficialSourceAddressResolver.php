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
    private const NON_PUBLIC_IPV4_RANGES = [
        [0x00000000, 8],
        [0x0A000000, 8],
        [0x64400000, 10],
        [0x7F000000, 8],
        [0xA9FE0000, 16],
        [0xAC100000, 12],
        [0xC0000000, 24],
        [0xC0000200, 24],
        [0xC0586300, 24],
        [0xC0A80000, 16],
        [0xC6120000, 15],
        [0xC6336400, 24],
        [0xCB007100, 24],
        [0xE0000000, 4],
        [0xF0000000, 4],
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

        $unpacked = unpack('Naddress', $packedAddress);
        $numericAddress = (int) ($unpacked['address'] ?? 0);

        foreach (self::NON_PUBLIC_IPV4_RANGES as [$network, $prefix]) {
            $mask = (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
            if (($numericAddress & $mask) === ($network & $mask)) {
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
