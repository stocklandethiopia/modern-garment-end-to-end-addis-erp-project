<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Localization\PublicOfficialSourceAddressResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PublicOfficialSourceAddressResolverTest extends TestCase
{
    public function test_it_selects_a_deterministic_public_ipv4_address_for_pinning(): void
    {
        $resolver = new class extends PublicOfficialSourceAddressResolver
        {
            protected function lookupARecords(string $hostname): array
            {
                if ($hostname !== 'laws.example.gov.et') {
                    throw new \\RuntimeException('The resolver received an unexpected hostname.');
                }

                return [['ip' => '8.8.8.8'], ['ip' => '1.1.1.1']];
            }
        };

        self::assertSame('1.1.1.1', $resolver->resolve('laws.example.gov.et'));
    }

    public function test_it_fails_closed_when_a_dns_answer_is_non_public_even_if_another_answer_is_public(): void
    {
        $resolver = new class extends PublicOfficialSourceAddressResolver
        {
            protected function lookupARecords(string $hostname): array
            {
                return [['ip' => '8.8.8.8'], ['ip' => '127.0.0.1']];
            }
        };

        $this->expectException(RuntimeException::class);
        $resolver->resolve('laws.example.gov.et');
    }

    public function test_it_fails_closed_when_the_hostname_has_no_ipv4_answers(): void
    {
        $resolver = new class extends PublicOfficialSourceAddressResolver
        {
            protected function lookupARecords(string $hostname): array
            {
                return [];
            }
        };

        $this->expectException(RuntimeException::class);
        $resolver->resolve('laws.example.gov.et');
    }

    public static function nonPublicIpv4Addresses(): array
    {
        return [
            'unspecified' => ['0.1.2.3'],
            'private class a' => ['10.1.2.3'],
            'shared address space' => ['100.64.1.2'],
            'loopback' => ['127.0.0.1'],
            'link local' => ['169.254.1.2'],
            'private class b' => ['172.16.0.1'],
            'protocol assignments' => ['192.0.0.8'],
            'documentation range 1' => ['192.0.2.1'],
            'private class c' => ['192.168.1.1'],
            'benchmarking' => ['198.18.0.1'],
            'documentation range 2' => ['198.51.100.1'],
            'documentation range 3' => ['203.0.113.1'],
            'multicast' => ['224.0.0.1'],
            'reserved' => ['240.0.0.1'],
            'broadcast' => ['255.255.255.255'],
        ];
    }

    #[DataProvider('nonPublicIpv4Addresses')]
    public function test_it_rejects_private_reserved_and_special_use_ipv4_ranges(string $address): void
    {
        self::assertFalse((new PublicOfficialSourceAddressResolver())->isPublicIpv4($address), $address);
    }

    public function test_it_accepts_a_public_global_ipv4_address(): void
    {
        self::assertTrue((new PublicOfficialSourceAddressResolver())->isPublicIpv4('8.8.8.8'));
    }
}
