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

        $this->tenantId = (string) Str::uuid();
        $this->actorId = (string) Str::uuid();
        $this->legalEntityId = (string) Str::uuid();

        $admin = DB::connection('pgsql_test_admin');
        $now = now();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'ORDER-ATOMICITY-'.Str::upper(Str::random(8)),
                'name' => 'Customer order transaction test tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('users')->insert([
                'id' => $this->actorId,
                'name' => 'Customer Order Test Actor',
                'email' => 'order-atomicity-'.Str::lower(Str::random(8)).'@example.test',
                'password' => Hash::make('order-atomicity-long-test-password'),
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
                'registration_number' => 'ORDER-REG-'.Str::upper(Str::random(8)),
                'legal_name' => 'Customer Order Test Manufacturing PLC',
                'legal_form' => 'PLC',
                'country_code' => 'ET',
                'base_currency' => 'ETB',
                'status' => 'DRAFT',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function test_customer_order_header_and_all_lines_commit_as_one_unit(): void
    {
        $service = app(FinishedGoodsService::class);
        $orderNumber = 'SO-'.Str::upper(Str::random(12));

        DB::connection('pgsql')->transaction(function () use ($service, $orderNumber): void {
            DB::connection('pgsql')->selectOne(
                "SELECT set_config('app.current_tenant_id', ?, true)",
                [$this->tenantId],
            );

            $order = $service->createCustomerOrder($this->tenantId, $this->actorId, [
                'legal_entity_id' => $this->legalEntityId,
                'order_number' => $orderNumber,
                'channel_code' => 'WHOLESALE',
                'customer_name_snapshot' => 'Test wholesale account',
                'currency' => 'ETB',
                'lines' => [
                    [
                        'sku_code' => 'TSHIRT-001',
                        'description' => 'Cotton jersey crew neck T-shirt',
                        'ordered_quantity' => '120.0000',
                        'unit_price' => '250.000000',
                        'unit_code' => 'PCS',
                    ],
                    [
                        'sku_code' => 'TROUSER-002',
                        'description' => 'Woven workwear trouser',
                        'ordered_quantity' => '80.0000',
                        'unit_price' => '420.000000',
                        'unit_code' => 'PCS',
                    ],
                ],
            ]);

            self::assertSame($orderNumber, $order->order_number);
            self::assertSame('DRAFT', $order->status);
            self::assertSame(2, (int) DB::table('customer_order_lines')
                ->where('tenant_id', $this->tenantId)
                ->where('customer_order_id', $order->id)
                ->count());
        });
    }

    public function test_failed_later_line_rolls_back_order_header_and_earlier_lines(): void
    {
        $service = app(FinishedGoodsService::class);
        $orderNumber = 'SO-ROLLBACK-'.Str::upper(Str::random(8));

        DB::connection('pgsql')->transaction(function () use ($service, $orderNumber): void {
            DB::connection('pgsql')->selectOne(
                "SELECT set_config('app.current_tenant_id', ?, true)",
                [$this->tenantId],
            );

            try {
                $service->createCustomerOrder($this->tenantId, $this->actorId, [
                    'legal_entity_id' => $this->legalEntityId,
                    'order_number' => $orderNumber,
                    'channel_code' => 'WHOLESALE',
                    'customer_name_snapshot' => 'Test wholesale account',
                    'currency' => 'ETB',
                    'lines' => [
                        [
                            'sku_code' => 'TSHIRT-001',
                            'description' => 'Valid first line',
                            'ordered_quantity' => '120.0000',
                            'unit_price' => '250.000000',
                        ],
                        [
                            'sku_code' => 'TROUSER-INVALID',
                            // Deliberately exceed the PostgreSQL varchar(400)
                            // limit after the header and first line have inserted.
                            'description' => str_repeat('X', 401),
                            'ordered_quantity' => '80.0000',
                            'unit_price' => '420.000000',
                        ],
                    ],
                ]);
                self::fail('The invalid second line must cause the order command to fail.');
            } catch (QueryException) {
                // The service transaction must roll back to its savepoint so the
                // surrounding tenant-context transaction remains queryable.
            }

            self::assertSame(0, (int) DB::table('customer_orders')
                ->where('tenant_id', $this->tenantId)
                ->where('order_number', $orderNumber)
                ->count());
            self::assertSame(0, (int) DB::table('customer_order_lines')
                ->where('tenant_id', $this->tenantId)
                ->count());
        });

        self::assertSame(0, (int) DB::connection('pgsql_test_admin')->table('customer_orders')
            ->where('tenant_id', $this->tenantId)
            ->where('order_number', $orderNumber)
            ->count());
    }
}
