<?php

declare(strict_types=1);

namespace App\Services\Manufacturing;

use Illuminate\Validation\ValidationException;

class CuttingBundleGenealogyRules
{
    public function validateSplit(object $source, array $children): int
    {
        if (count($children) < 2 || count($children) > 20) {
            throw ValidationException::withMessages(['children' => 'A bundle split must create between 2 and 20 child bundles.']);
        }

        $codes = [];
        $total = 0;
        foreach ($children as $index => $child) {
            $code = strtoupper(trim((string) ($child['bundle_code'] ?? '')));
            $quantity = $child['panel_quantity'] ?? null;
            if ($code === '' || strlen($code) > 120) {
                throw ValidationException::withMessages(["children.{$index}.bundle_code" => 'Every child bundle requires a unique code of at most 120 characters.']);
            }
            if (isset($codes[$code])) {
                throw ValidationException::withMessages(["children.{$index}.bundle_code" => 'Child bundle codes must be unique within the split.']);
            }
            $codes[$code] = true;
            if (! is_int($quantity) || $quantity < 1) {
                throw ValidationException::withMessages(["children.{$index}.panel_quantity" => 'Every child bundle requires a positive integer panel quantity.']);
            }
            $total += $quantity;
        }

        if ($total !== (int) $source->panel_quantity) {
            throw ValidationException::withMessages(['children' => 'Child panel quantities must exactly conserve the source bundle quantity.']);
        }

        return $total;
    }

    /**
     * @param array<int, object> $sources
     */
    public function assertMergeCompatible(array $sources): int
    {
        if (count($sources) < 2 || count($sources) > 20) {
            throw ValidationException::withMessages(['source_bundle_ids' => 'A bundle merge requires between 2 and 20 source bundles.']);
        }

        $first = $sources[0];
        $reference = [
            'production_order_id' => (string) $first->production_order_id,
            'fabric_roll_id' => (string) $first->fabric_roll_id,
            'cut_plan_reference' => $first->cut_plan_reference,
            'marker_reference' => $first->marker_reference,
            'shade_code' => $first->shade_code,
            'size_breakdown' => $this->canonicalize($this->decodeBreakdown($first->size_breakdown)),
        ];

        $total = 0;
        foreach ($sources as $index => $source) {
            if (! in_array($source->status, ['CUT', 'INSPECTED'], true)) {
                throw ValidationException::withMessages(["source_bundle_ids.{$index}" => 'Only unstarted CUT or INSPECTED bundles can be merged.']);
            }

            $candidate = [
                'production_order_id' => (string) $source->production_order_id,
                'fabric_roll_id' => (string) $source->fabric_roll_id,
                'cut_plan_reference' => $source->cut_plan_reference,
                'marker_reference' => $source->marker_reference,
                'shade_code' => $source->shade_code,
                'size_breakdown' => $this->canonicalize($this->decodeBreakdown($source->size_breakdown)),
            ];

            if ($candidate !== $reference) {
                throw ValidationException::withMessages([
                    'source_bundle_ids' => 'Merged bundles must share one production order, fabric roll, cut plan, marker, shade and exact size breakdown.',
                ]);
            }

            $quantity = (int) $source->panel_quantity;
            if ($quantity < 1) {
                throw ValidationException::withMessages(["source_bundle_ids.{$index}" => 'A source bundle must contain a positive panel quantity.']);
            }
            $total += $quantity;
        }

        return $total;
    }

    private function decodeBreakdown(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            try {
                $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw ValidationException::withMessages(['size_breakdown' => 'The bundle size breakdown is not valid JSON.']);
            }
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw ValidationException::withMessages(['size_breakdown' => 'The bundle size breakdown must be an object or array.']);
    }

    private function canonicalize(array $value): array
    {
        foreach ($value as $key => $entry) {
            if (is_array($entry)) {
                $value[$key] = $this->canonicalize($entry);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
