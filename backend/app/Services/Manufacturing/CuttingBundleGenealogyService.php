<?php

declare(strict_types=1);

namespace App\Services\Manufacturing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CuttingBundleGenealogyService
{
    public function __construct(private readonly CuttingBundleGenealogyRules $rules) {}

    public function createBundle(string $tenantId, string $actorId, string $orderId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $actorId, $orderId, $data): array {
            $this->lockIdempotencyKey($tenantId, $data['event_key']);
            $existing = $this->existingEvent($tenantId, $data['event_key'], 'CUTTING_BUNDLE_CREATED');
            if ($existing !== null) {
                $existingBundle = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $existing->bundle_id)->first();
                if ($existingBundle === null || $existingBundle->production_order_id !== $orderId) {
                    throw ValidationException::withMessages(['event_key' => 'The idempotency key belongs to a different production order.']);
                }

                return ['bundle' => $existingBundle, 'event' => $existing];
            }

            $order = $this->lockActiveOrderAndCuttingOperation($tenantId, $orderId);
            $roll = DB::table('fabric_rolls as roll')
                ->join('material_lots as lot', function ($join): void {
                    $join->on('lot.tenant_id', '=', 'roll.tenant_id')
                        ->on('lot.id', '=', 'roll.material_lot_id');
                })
                ->where('roll.tenant_id', $tenantId)
                ->where('roll.id', $data['fabric_roll_id'])
                ->lockForUpdate()
                ->first([
                    'roll.id', 'roll.material_lot_id', 'roll.roll_code', 'roll.shade_code',
                    'roll.status as roll_status', 'lot.status as lot_status',
                ]);

            if ($roll === null || $roll->roll_status !== 'AVAILABLE' || $roll->lot_status !== 'AVAILABLE') {
                throw ValidationException::withMessages(['fabric_roll_id' => 'Bundle cutting requires an available tenant-owned fabric roll and an available material lot.']);
            }

            $issued = DB::table('inventory_transactions')
                ->where('tenant_id', $tenantId)
                ->where('fabric_roll_id', $roll->id)
                ->where('movement_type', 'ISSUE')
                ->where('source_document_type', 'PRODUCTION_ORDER')
                ->where('source_document_id', $orderId)
                ->exists();
            if (! $issued) {
                throw ValidationException::withMessages(['fabric_roll_id' => 'The fabric roll must have an append-only ISSUE movement linked to this production order before cut bundles are created.']);
            }

            $shadeCode = $data['shade_code'] ?? $roll->shade_code;
            if ($roll->shade_code !== null && $shadeCode !== $roll->shade_code) {
                throw ValidationException::withMessages(['shade_code' => 'The bundle shade must match the issued fabric roll dye lot.']);
            }

            $this->assertBundleCodeAvailable($tenantId, $data['bundle_code']);
            $bundleId = (string) Str::uuid();
            $now = now();
            DB::table('cutting_bundles')->insert([
                'id' => $bundleId,
                'tenant_id' => $tenantId,
                'production_order_id' => $orderId,
                'fabric_roll_id' => $roll->id,
                'bundle_code' => strtoupper(trim($data['bundle_code'])),
                'cut_plan_reference' => $data['cut_plan_reference'] ?? null,
                'marker_reference' => $data['marker_reference'] ?? null,
                'panel_quantity' => $data['panel_quantity'],
                'size_breakdown' => json_encode($data['size_breakdown'] ?? (object) [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'shade_code' => $shadeCode,
                'status' => 'CUT',
                'cut_by' => $actorId,
                'cut_at' => $data['occurred_at'] ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $event = $this->recordBundleEvent(
                $tenantId,
                $actorId,
                $bundleId,
                $data['event_key'],
                'CUTTING_BUNDLE_CREATED',
                'SCAN_IN',
                (int) $data['panel_quantity'],
                $data['reason'],
                $data['occurred_at'] ?? $now
            );

            return [
                'bundle' => DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->first(),
                'event' => $event,
            ];
        }, 3);
    }

    public function splitBundle(string $tenantId, string $actorId, string $bundleId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $actorId, $bundleId, $data): array {
            $this->lockIdempotencyKey($tenantId, $data['event_key']);
            $existing = $this->existingEvent($tenantId, $data['event_key'], 'BUNDLE_SPLIT_OUT');
            if ($existing !== null) {
                if ((string) $existing->bundle_id !== $bundleId) {
                    throw ValidationException::withMessages(['event_key' => 'The idempotency key belongs to a different source bundle.']);
                }

                return $this->splitResult($tenantId, $bundleId, $existing);
            }

            $sourceOrderId = DB::table('cutting_bundles')
                ->where('tenant_id', $tenantId)
                ->where('id', $bundleId)
                ->value('production_order_id');
            if ($sourceOrderId === null) {
                throw ValidationException::withMessages(['bundle' => 'The source bundle is not available in this tenant.']);
            }
            $this->lockActiveOrderAndCuttingOperation($tenantId, (string) $sourceOrderId);
            $source = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->lockForUpdate()->first();
            if ($source === null || ! in_array($source->status, ['CUT', 'INSPECTED'], true)) {
                throw ValidationException::withMessages(['bundle' => 'Only an unstarted CUT or INSPECTED bundle can be split.']);
            }
            $this->assertBundleHasNoDownstreamEvents($tenantId, $bundleId);
            $this->rules->validateSplit($source, $data['children']);
            $this->assertBundleCodesAvailable($tenantId, array_column($data['children'], 'bundle_code'));

            $now = now();
            $children = [];
            $lineage = [];
            foreach ($data['children'] as $index => $child) {
                $childId = (string) Str::uuid();
                $childCode = strtoupper(trim($child['bundle_code']));
                DB::table('cutting_bundles')->insert([
                    'id' => $childId,
                    'tenant_id' => $tenantId,
                    'production_order_id' => $source->production_order_id,
                    'fabric_roll_id' => $source->fabric_roll_id,
                    'bundle_code' => $childCode,
                    'cut_plan_reference' => $source->cut_plan_reference,
                    'marker_reference' => $source->marker_reference,
                    'panel_quantity' => $child['panel_quantity'],
                    'size_breakdown' => $source->size_breakdown,
                    'shade_code' => $source->shade_code,
                    'status' => 'CUT',
                    'cut_by' => $actorId,
                    'cut_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $lineage[] = $this->recordLineage($tenantId, $actorId, $bundleId, $childId, 'SPLIT', (int) $child['panel_quantity'], $data['reason'], $now);
                $this->recordBundleEvent(
                    $tenantId,
                    $actorId,
                    $childId,
                    $data['event_key'].'::CHILD::'.$childId,
                    'BUNDLE_SPLIT_IN',
                    'SCAN_IN',
                    (int) $child['panel_quantity'],
                    $data['reason'],
                    $now
                );
                $children[] = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $childId)->first();
            }

            DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->update([
                'status' => 'COMPLETED',
                'updated_at' => $now,
            ]);
            $parentEvent = $this->recordBundleEvent(
                $tenantId,
                $actorId,
                $bundleId,
                $data['event_key'],
                'BUNDLE_SPLIT_OUT',
                'TRANSFER',
                (int) $source->panel_quantity,
                $data['reason'],
                $now
            );

            return [
                'parent' => DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->first(),
                'children' => $children,
                'genealogy' => $lineage,
                'event' => $parentEvent,
            ];
        }, 3);
    }

    public function mergeBundles(string $tenantId, string $actorId, string $orderId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $actorId, $orderId, $data): array {
            $this->lockIdempotencyKey($tenantId, $data['event_key']);
            $existing = $this->existingEvent($tenantId, $data['event_key'], 'BUNDLE_MERGE_IN');
            if ($existing !== null) {
                $existingBundle = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $existing->bundle_id)->first();
                if ($existingBundle === null || $existingBundle->production_order_id !== $orderId) {
                    throw ValidationException::withMessages(['event_key' => 'The idempotency key belongs to a different production order.']);
                }

                return [
                    'bundle' => $existingBundle,
                    'genealogy' => DB::table('cutting_bundle_genealogy')->where('tenant_id', $tenantId)
                        ->where('target_bundle_id', $existing->bundle_id)->where('relation_type', 'MERGE')->get()->all(),
                    'event' => $existing,
                ];
            }

            $this->lockActiveOrderAndCuttingOperation($tenantId, $orderId);
            $sourceIds = array_values(array_unique($data['source_bundle_ids']));
            if (count($sourceIds) !== count($data['source_bundle_ids'])) {
                throw ValidationException::withMessages(['source_bundle_ids' => 'A bundle cannot be included more than once in the merge.']);
            }
            sort($sourceIds);
            $sources = DB::table('cutting_bundles')
                ->where('tenant_id', $tenantId)
                ->where('production_order_id', $orderId)
                ->whereIn('id', $sourceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->all();

            if (count($sources) !== count($sourceIds)) {
                throw ValidationException::withMessages(['source_bundle_ids' => 'Every source bundle must belong to this production order and tenant.']);
            }
            $total = $this->rules->assertMergeCompatible($sources);
            foreach ($sources as $source) {
                $this->assertBundleHasNoDownstreamEvents($tenantId, (string) $source->id);
            }
            $this->assertBundleCodesAvailable($tenantId, [$data['bundle_code']]);

            $now = now();
            $mergedId = (string) Str::uuid();
            $first = $sources[0];
            DB::table('cutting_bundles')->insert([
                'id' => $mergedId,
                'tenant_id' => $tenantId,
                'production_order_id' => $orderId,
                'fabric_roll_id' => $first->fabric_roll_id,
                'bundle_code' => strtoupper(trim($data['bundle_code'])),
                'cut_plan_reference' => $first->cut_plan_reference,
                'marker_reference' => $first->marker_reference,
                'panel_quantity' => $total,
                'size_breakdown' => $first->size_breakdown,
                'shade_code' => $first->shade_code,
                'status' => 'CUT',
                'cut_by' => $actorId,
                'cut_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $lineage = [];
            foreach ($sources as $source) {
                $lineage[] = $this->recordLineage($tenantId, $actorId, (string) $source->id, $mergedId, 'MERGE', (int) $source->panel_quantity, $data['reason'], $now);
                $this->recordBundleEvent(
                    $tenantId,
                    $actorId,
                    (string) $source->id,
                    $data['event_key'].'::SOURCE::'.$source->id,
                    'BUNDLE_MERGE_OUT',
                    'TRANSFER',
                    (int) $source->panel_quantity,
                    $data['reason'],
                    $now
                );
                DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $source->id)->update([
                    'status' => 'COMPLETED',
                    'updated_at' => $now,
                ]);
            }
            $event = $this->recordBundleEvent(
                $tenantId,
                $actorId,
                $mergedId,
                $data['event_key'],
                'BUNDLE_MERGE_IN',
                'SCAN_IN',
                $total,
                $data['reason'],
                $now
            );

            return [
                'bundle' => DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $mergedId)->first(),
                'sources' => $sources,
                'genealogy' => $lineage,
                'event' => $event,
            ];
        }, 3);
    }

    private function lockIdempotencyKey(string $tenantId, string $eventKey): void
    {
        DB::selectOne('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [
            $tenantId.':cutting-bundle:'.$eventKey,
        ]);
    }

    private function lockActiveOrderAndCuttingOperation(string $tenantId, string $orderId): object
    {
        $order = DB::table('production_orders')->where('tenant_id', $tenantId)->where('id', $orderId)->lockForUpdate()->first();
        if ($order === null || $order->status !== 'IN_PROGRESS') {
            throw ValidationException::withMessages(['production_order' => 'Cutting bundle changes require an IN_PROGRESS production order.']);
        }

        $operation = DB::table('production_order_operations')
            ->where('tenant_id', $tenantId)
            ->where('production_order_id', $orderId)
            ->where('department_code', 'CUTTING')
            ->where('status', 'IN_PROGRESS')
            ->lockForUpdate()
            ->first();

        if ($operation === null) {
            throw ValidationException::withMessages(['cutting_operation' => 'A CUTTING operation must be active before bundles are created, split or merged.']);
        }

        return $order;
    }

    private function assertBundleHasNoDownstreamEvents(string $tenantId, string $bundleId): void
    {
        $events = DB::table('bundle_operation_events')
            ->where('tenant_id', $tenantId)
            ->where('bundle_id', $bundleId)
            ->get(['operation_code']);

        if ($events->isEmpty()) {
            throw ValidationException::withMessages(['bundle' => 'Bundle lineage requires a recorded original cut/scan event.']);
        }

        $allowed = ['CUTTING_BUNDLE_CREATED', 'BUNDLE_SPLIT_IN', 'BUNDLE_MERGE_IN'];
        foreach ($events as $event) {
            if (! in_array($event->operation_code, $allowed, true)) {
                throw ValidationException::withMessages(['bundle' => 'A bundle with downstream operation, quality or hold events cannot be split or merged.']);
            }
        }
    }

    private function assertBundleCodeAvailable(string $tenantId, string $bundleCode): void
    {
        if (DB::table('cutting_bundles')->where('tenant_id', $tenantId)->whereRaw('UPPER(bundle_code) = ?', [strtoupper(trim($bundleCode))])->exists()) {
            throw ValidationException::withMessages(['bundle_code' => 'The bundle code already exists in this tenant.']);
        }
    }

    private function assertBundleCodesAvailable(string $tenantId, array $bundleCodes): void
    {
        $normalized = array_map(static fn ($code) => strtoupper(trim((string) $code)), $bundleCodes);
        if (count(array_unique($normalized)) !== count($normalized)) {
            throw ValidationException::withMessages(['bundle_code' => 'Bundle codes must be unique within this command.']);
        }
        foreach ($normalized as $code) {
            $this->assertBundleCodeAvailable($tenantId, $code);
        }
    }

    private function existingEvent(string $tenantId, string $eventKey, string $expectedOperation): ?object
    {
        $existing = DB::table('bundle_operation_events')
            ->where('tenant_id', $tenantId)
            ->where('event_key', $eventKey)
            ->first();

        if ($existing !== null && $existing->operation_code !== $expectedOperation) {
            throw ValidationException::withMessages(['event_key' => 'The idempotency key was already used for a different bundle command.']);
        }

        return $existing;
    }

    private function recordBundleEvent(
        string $tenantId,
        string $actorId,
        string $bundleId,
        string $eventKey,
        string $operationCode,
        string $eventType,
        int $quantity,
        string $reason,
        mixed $occurredAt
    ): object {
        $id = (string) Str::uuid();
        DB::table('bundle_operation_events')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'bundle_id' => $bundleId,
            'event_key' => $eventKey,
            'operation_code' => $operationCode,
            'department_code' => 'CUTTING',
            'event_type' => $eventType,
            'quantity' => $quantity,
            'reason_code' => $operationCode,
            'operator_reference' => null,
            'occurred_at' => $occurredAt,
            'recorded_by' => $actorId,
            'created_at' => now(),
        ]);

        return DB::table('bundle_operation_events')->where('tenant_id', $tenantId)->where('id', $id)->first();
    }

    private function recordLineage(
        string $tenantId,
        string $actorId,
        string $sourceId,
        string $targetId,
        string $relationType,
        int $panelQuantity,
        string $reason,
        mixed $occurredAt
    ): object {
        $id = (string) Str::uuid();
        DB::table('cutting_bundle_genealogy')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'source_bundle_id' => $sourceId,
            'target_bundle_id' => $targetId,
            'relation_type' => $relationType,
            'panel_quantity' => $panelQuantity,
            'reason' => $reason,
            'recorded_by' => $actorId,
            'recorded_at' => $occurredAt,
            'created_at' => now(),
        ]);

        return DB::table('cutting_bundle_genealogy')->where('tenant_id', $tenantId)->where('id', $id)->first();
    }

    private function splitResult(string $tenantId, string $parentId, object $event): array
    {
        $lineage = DB::table('cutting_bundle_genealogy')
            ->where('tenant_id', $tenantId)
            ->where('source_bundle_id', $parentId)
            ->where('relation_type', 'SPLIT')
            ->orderBy('created_at')
            ->get()
            ->all();

        $childIds = array_map(static fn ($row) => $row->target_bundle_id, $lineage);
        $children = $childIds === [] ? [] : DB::table('cutting_bundles')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $childIds)
            ->orderBy('bundle_code')
            ->get()
            ->all();

        return [
            'parent' => DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $parentId)->first(),
            'children' => $children,
            'genealogy' => $lineage,
            'event' => $event,
        ];
    }
}
