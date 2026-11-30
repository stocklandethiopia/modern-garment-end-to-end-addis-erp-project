<?php

namespace Tests\Feature;

use App\Services\Distribution\FinishedGoodsService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('postgresql')]
class CustomerOrderAtomicityTest extends TestCase
{
    private string $tenantId;

    private string $actorId;

    private string $legalEntityId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $this->tenantId = (string) Str::uuid();
        $this->actorId = (string) Str::uuid();
        $this->legalEntityId = (string) Str::uuid();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'ORDER-'.Str::upper(Str::random(8)),
                'name' => 'Customer order atomicity tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('users')->insert([
                'id' => $this->actorId,
                'name' => 'Order Test Owner',
                'email' => 'order-'.Str::lower(Str::random(10)).'@example.test',
                'password' => Hash::make('order-integrity-test-password'),
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('tenant_memberships')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->actorId,
                'membership_role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('legal_entities')->insert([
                'id' => $this->legalEntityId,
                'tenant_id' => $this->tenantId,
                'registration_number' => 'REG-'.Str::upper(Str::random(8)),
                'legal_name' => 'Order Atomicity Test PLC',
                'country_code' => 'ET',
                'base_currency' => 'ETB',
                'status' => 'DRAFT',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function test_customer_order_header_and_all_lines_roll_back_when_a_later_line_is_invalid(): void
    {
        $service = app(FinishedGoodsService::class);

        try {
            DB::transaction(function () use ($service): void {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                $service->createCustomerOrder($this->tenantId, $this->actorId, [
                    'legal_entity_id' => $this->legalEntityId,
                    'order_number' => 'ORD-ATOMIC-'.Str::upper(Str::random(8)),
                    'channel_code' => 'WHOLESALE',
                    'customer_name_snapshot' => 'Atomicity Test Buyer',
                    'currency' => 'ETB',
                    'lines' => [
                        [
                            'sku_code' => 'STYLE-001-BLK-M',
                            'description' => 'Valid first line',
                            'ordered_quantity' => '10.0000',
                            'unit_price' => '125.000000',
                        ],
                        [
                            'sku_code' => 'STYLE-002-BLU-L',
                            'description' => str_repeat('X', 401),
                            'ordered_quantity' => '5.0000',
                            'unit_price' => '150.000000',
                        ],
                    ],
                ]);
            });

            self::fail('A customer order with an invalid later line must fail.');
        } catch (QueryException) {
            // Expected: the service transaction rolls back the header and earlier lines.
        }

        $admin = DB::connection('pgsql_test_admin');
        self::assertSame(
            0,
            $admin->table('customer_orders')->where('tenant_id', $this->tenantId)->count(),
        );
        self::assertSame(
            0,
            $admin->table('customer_order_lines')->where('tenant_id', $this->tenantId)->count(),
        );
    }
}
