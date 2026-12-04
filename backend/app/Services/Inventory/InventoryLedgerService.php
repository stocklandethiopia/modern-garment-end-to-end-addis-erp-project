<?php

namespace App\Services\Inventory;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryLedgerService
{
    /**
     * Append one stock movement. The material-lot lock serializes balance checks
     * for every roll/trim item inside the lot; inventory_transactions is append-only.
     */
    public function postMovement(string $tenantId, string $actorId, array $data): object
    {
        $tenantId = strtolower(trim($tenantId));
        $actorId = strtolower(trim($actorId));
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '' || mb_strlen($idempotencyKey) > 160) {
            throw ValidationException::withMessages(['idempotency_key' => 'An inventory movement requires a non-empty idempotency key of at most 160 characters.']);
        }

        $data['idempotency_key'] = $idempotencyKey;
        $data['material_lot_id'] = strtolower(trim((string) $data['material_lot_id']));
        $data['fabric_roll_id'] = isset($data['fabric_roll_id']) ? strtolower(trim((string) $data['fabric_roll_id'])) : null;
        $data['trim_lot_id'] = isset($data['trim_lot_id']) ? strtolower(trim((string) $data['trim_lot_id'])) : null;
        $data['from_location_id'] = isset($data['from_location_id']) ? strtolower(trim((string) $data['from_location_id'])) : null;
        $data['to_location_id'] = isset($data['to_location_id']) ? strtolower(trim((string) $data['to_location_id'])) : null;
        $data['movement_type'] = strtoupper(trim((string) $data['movement_type']));
        $data['quantity'] = $this->unitsDecimal($this->decimalUnits((string) $data['quantity']));
        $data['unit_code'] = strtoupper(trim((string) $data['unit_code']));
        $data['source_document_type'] = strtoupper(trim((string) $data['source_document_type']));
        $data['source_document_id'] = strtolower(trim((string) $data['source_document_id']));
        $data['source_line_id'] = isset($data['source_line_id']) ? strtolower(trim((string) $data['source_line_id'])) : null;
        $data['reason'] = isset($data['reason']) ? trim((string) $data['reason']) : null;

        // Exclude an omitted server timestamp from the hash so a later retry
        // still resolves to the original movement despite wall-clock advancement.
        $occurredAtWasSupplied = array_key_exists('occurred_at', $data) && $data['occurred_at'] !== null;
        try {
            $occurredAt = $occurredAtWasSupplied ? Carbon::parse($data['occurred_at'])->utc() : now()->utc();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['occurred_at' => 'The movement occurrence time is invalid.']);
        }
        $data['occurred_at'] = $occurredAt;
        $payloadHash = $this->movementPayloadHash($tenantId, $actorId, $data, $occurredAtWasSupplied);

        return DB::transaction(function () use ($tenantId, $actorId, $data, $payloadHash): object {
            // Serialize tenant/key commands even when competing requests reference
            // different material lots and therefore different row-level locks.
            DB::selectOne(
                'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                ['inventory-movement:'.$tenantId.':'.$data['idempotency_key']],
            );

            $existing = $this->findMatchingReplay($tenantId, $data['idempotency_key'], $payloadHash);
            if ($existing !== null) {
                return $existing;
            }

            $lot = DB::table('material_lots')
                ->where('tenant_id', $tenantId)
                ->where('id', $data['material_lot_id'])
                ->lockForUpdate()
                ->first();

            if ($lot === null) {
                throw ValidationException::withMessages(['material_lot_id' => 'The material lot is not available in this tenant.']);
            }

            // Retain a post-lot-lock replay check for callers not yet using the
            // advisory-lock convention.
            $existing = $this->findMatchingReplay($tenantId, $data['idempotency_key'], $payloadHash);
            if ($existing !== null) {
                return $existing;
            }

            $rollId = $data['fabric_roll_id'];
            $trimId = $data['trim_lot_id'];
            if ($rollId !== null && $trimId !== null) {
                throw ValidationException::withMessages(['traceability' => 'A movement must reference a fabric roll or trim lot, never both.']);
            }

            if ($rollId !== null) {
                $roll = DB::table('fabric_rolls')->where('tenant_id', $tenantId)->where('material_lot_id', $lot->id)->where('id', $rollId)->lockForUpdate()->first();
                if ($roll === null) {
                    throw ValidationException::withMessages(['fabric_roll_id' => 'The fabric roll does not belong to the material lot.']);
                }
            }

            if ($trimId !== null) {
                $trim = DB::table('trim_lots')->where('tenant_id', $tenantId)->where('material_lot_id', $lot->id)->where('id', $trimId)->lockForUpdate()->first();
                if ($trim === null) {
                    throw ValidationException::withMessages(['trim_lot_id' => 'The trim lot does not belong to the material lot.']);
                }
            }

            $type = $data['movement_type'];
            $from = $data['from_location_id'];
            $to = $data['to_location_id'];
            $this->validateMovementShape($type, $from, $to);

            if ($type === 'RECEIPT') {
                if ($lot->status !== 'QUARANTINE') {
                    throw ValidationException::withMessages(['material_lot_id' => 'New receipts must remain in QUARANTINE until a quality release decision.']);
                }
                $destination = DB::table('inventory_locations')->where('tenant_id', $tenantId)->where('id', $to)->first();
                if ($destination === null || strtoupper($destination->location_type) !== 'QUARANTINE') {
                    throw ValidationException::withMessages(['to_location_id' => 'Receipt stock must first be placed into a QUARANTINE location.']);
                }
            }

            if (in_array($type, ['RETURN', 'CUSTOMER_RETURN'], true)) {
                $destination = DB::table('inventory_locations')->where('tenant_id', $tenantId)->where('id', $to)->first();
                if ($destination === null || strtoupper((string) $destination->location_type) !== 'QUARANTINE') {
                    throw ValidationException::withMessages(['to_location_id' => 'Returned material must enter quarantine pending inspection.']);
                }
            }

            if ($type === 'ADJUSTMENT') {
                throw ValidationException::withMessages(['movement_type' => 'Manual adjustments are disabled until the stocktake approval workflow is used.']);
            }

            if ($type === 'SCRAP') {
                $nonconformance = $data['source_document_type'] === 'QUALITY_DISPOSITION'
                    ? DB::table('quality_nonconformances')->where('tenant_id', $tenantId)
                        ->where('id', $data['source_document_id'])
                        ->where('disposition', 'SCRAP')
                        ->whereIn('status', ['RESOLVED', 'CLOSED'])->first()
                    : null;
                if ($nonconformance === null || trim((string) ($data['reason'] ?? '')) === '') {
                    throw ValidationException::withMessages(['scrap' => 'Scrap requires a resolved quality nonconformance with SCRAP disposition and a recorded reason.']);
                }
            }

            if ($type === 'QUALITY_RELEASE') {
                $releaseDecision = DB::table('quality_release_decisions')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $data['source_document_id'])
                    ->where('subject_type', 'MATERIAL_LOT')
                    ->where('subject_id', $lot->id)
                    ->whereIn('decision', ['RELEASE', 'RELEASE_WITH_DEVIATION'])
                    ->first();
                $inspection = $releaseDecision === null ? null : DB::table('quality_inspections')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $releaseDecision->linked_inspection_id)
                    ->where('subject_type', 'MATERIAL_LOT')
                    ->where('subject_id', $lot->id)
                    ->whereIn('result_status', ['PASS', 'PASS_WITH_DEVIATION'])
                    ->whereNotNull('reviewed_by')
                    ->whereNotNull('reviewed_at')
                    ->first();

                if ($lot->status !== 'QUARANTINE' || $from === null || $to === null || $inspection === null) {
                    throw ValidationException::withMessages(['quality_release' => 'Quality release requires quarantined stock, a reviewed passing inspection and an approved release decision.']);
                }
                $sourceLocation = DB::table('inventory_locations')->where('tenant_id', $tenantId)->where('id', $from)->first();
                $targetLocation = DB::table('inventory_locations')->where('tenant_id', $tenantId)->where('id', $to)->first();
                if ($sourceLocation === null || strtoupper((string) $sourceLocation->location_type) !== 'QUARANTINE' ||
                    $targetLocation === null || strtoupper((string) $targetLocation->location_type) === 'QUARANTINE') {
                    throw ValidationException::withMessages(['location' => 'Quality release must move stock from a quarantine location into a non-quarantine location.']);
                }
                $balance = $this->balanceAt($tenantId, $lot->id, $rollId, $trimId, $from);
                if ($this->decimalUnits($balance) < $this->decimalUnits((string) $data['quantity'])) {
                    throw ValidationException::withMessages(['quantity' => 'Quality release quantity exceeds quarantine balance.']);
                }
            }

            $outboundTypes = ['TRANSFER', 'ISSUE', 'SCRAP', 'CONSUMPTION', 'DISPATCH'];
            if (in_array($type, $outboundTypes, true)) {
                if ($lot->status !== 'AVAILABLE' && $type !== 'SCRAP') {
                    throw ValidationException::withMessages(['material_lot_id' => 'Only AVAILABLE material can be issued, consumed, transferred or dispatched.']);
                }
                $balance = $this->balanceAt($tenantId, $lot->id, $rollId, $trimId, $from);
                if ($this->decimalUnits($balance) < $this->decimalUnits((string) $data['quantity'])) {
                    throw ValidationException::withMessages(['quantity' => 'The movement exceeds available quantity at the source location.']);
                }
            }

            if (in_array($type, ['TRANSFER', 'ISSUE', 'CONSUMPTION', 'DISPATCH'], true) && $lot->status !== 'AVAILABLE') {
                throw ValidationException::withMessages(['material_lot_id' => 'Quarantined or blocked stock cannot be issued or dispatched.']);
            }

            $id = (string) Str::uuid();
            DB::table('inventory_transactions')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'material_lot_id' => $lot->id,
                'fabric_roll_id' => $rollId,
                'trim_lot_id' => $trimId,
                'from_location_id' => $from,
                'to_location_id' => $to,
                'movement_type' => $type,
                'quantity' => $data['quantity'],
                'unit_code' => $data['unit_code'],
                'idempotency_key' => $data['idempotency_key'],
                'idempotency_payload_sha256' => $payloadHash,
                'idempotency_payload_version' => 1,
                'source_document_type' => $data['source_document_type'],
                'source_document_id' => $data['source_document_id'],
                'source_line_id' => $data['source_line_id'],
                'reason' => $data['reason'],
                'occurred_at' => $data['occurred_at'],
                'recorded_by' => $actorId,
                'created_at' => now(),
            ]);

            return DB::table('inventory_transactions')->where('tenant_id', $tenantId)->where('id', $id)->first();
        }, 3);
    }

    private function findMatchingReplay(string $tenantId, string $idempotencyKey, string $payloadHash): ?object
    {
        $existing = DB::table('inventory_transactions')
            ->where('tenant_id', $tenantId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing === null) {
            return null;
        }

        $storedVersion = (int) ($existing->idempotency_payload_version ?? 0);
        $storedHash = (string) ($existing->idempotency_payload_sha256 ?? '');

        if ($storedVersion !== 1 || ! hash_equals($storedHash, $payloadHash)) {
            abort(409, 'The idempotency key is already bound to a different or legacy inventory payload. Use a new key for a new movement.');
        }

        return $existing;
    }

    private function movementPayloadHash(string $tenantId, string $actorId, array $data, bool $occurredAtWasSupplied): string
    {
        $payload = [
            'version' => 1,
            'tenant_id' => $tenantId,
            'actor_id' => $actorId,
            'material_lot_id' => $data['material_lot_id'],
            'fabric_roll_id' => $data['fabric_roll_id'],
            'trim_lot_id' => $data['trim_lot_id'],
            'from_location_id' => $data['from_location_id'],
            'to_location_id' => $data['to_location_id'],
            'movement_type' => $data['movement_type'],
            'quantity' => $data['quantity'],
            'unit_code' => $data['unit_code'],
            'source_document_type' => $data['source_document_type'],
            'source_document_id' => $data['source_document_id'],
            'source_line_id' => $data['source_line_id'],
            'reason' => $data['reason'],
            'occurred_at' => $occurredAtWasSupplied
                ? Carbon::parse($data['occurred_at'])->utc()->format('Y-m-d\\TH:i:s.u\\Z')
                : null,
        ];

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    public function balanceAt(string $tenantId, string $lotId, ?string $rollId, ?string $trimId, string $locationId): string
    {
        $query = DB::table('inventory_transactions')
            ->where('tenant_id', $tenantId)
            ->where('material_lot_id', $lotId)
            ->where(function ($q) use ($locationId): void {
                $q->where('from_location_id', $locationId)->orWhere('to_location_id', $locationId);
            });

        if ($rollId !== null) {
            $query->where('fabric_roll_id', $rollId);
        } elseif ($trimId !== null) {
            $query->where('trim_lot_id', $trimId);
        } else {
            $query->whereNull('fabric_roll_id')->whereNull('trim_lot_id');
        }

        $rows = $query->get(['from_location_id', 'to_location_id', 'quantity']);
        $balance = '0.000000';
        foreach ($rows as $row) {
            if ($row->to_location_id === $locationId) {
                $balance = $this->unitsDecimal($this->decimalUnits($balance) + $this->decimalUnits((string) $row->quantity));
            }
            if ($row->from_location_id === $locationId) {
                $balance = $this->unitsDecimal($this->decimalUnits($balance) - $this->decimalUnits((string) $row->quantity));
            }
        }

        return $balance;
    }

    private function decimalUnits(string $value): int
    {
        $value = trim($value);
        if (! preg_match('/^(\d+)(?:\.(\d{1,6}))?$/', $value, $matches)) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be a non-negative decimal with at most six fractional digits.']);
        }

        $whole = (int) $matches[1];
        $fraction = (int) str_pad($matches[2] ?? '', 6, '0');

        return ($whole * 1_000_000) + $fraction;
    }

    private function unitsDecimal(int $units): string
    {
        $negative = $units < 0;
        $absolute = abs($units);
        $value = intdiv($absolute, 1_000_000).'.'.str_pad((string) ($absolute % 1_000_000), 6, '0', STR_PAD_LEFT);

        return $negative ? '-'.$value : $value;
    }

    private function validateMovementShape(string $type, ?string $from, ?string $to): void
    {
        $valid = match ($type) {
            'RECEIPT', 'RETURN', 'CUSTOMER_RETURN' => $from === null && $to !== null,
            'TRANSFER' => $from !== null && $to !== null && $from !== $to,
            'ISSUE', 'SCRAP', 'CONSUMPTION', 'DISPATCH' => $from !== null && $to === null,
            'ADJUSTMENT' => ($from === null) xor ($to === null),
            'QUALITY_RELEASE' => $from !== null && $to !== null && $from !== $to,
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages(['movement_type' => 'The source and destination locations do not match the movement type.']);
        }
    }
}
