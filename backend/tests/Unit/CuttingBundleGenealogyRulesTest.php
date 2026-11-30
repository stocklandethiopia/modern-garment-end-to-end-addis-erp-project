<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Manufacturing\CuttingBundleGenealogyRules;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CuttingBundleGenealogyRulesTest extends TestCase
{
    public function test_split_requires_exact_panel_quantity_conservation(): void
    {
        $rules = new CuttingBundleGenealogyRules();
        $source = (object) ['panel_quantity' => 120];

        self::assertSame(120, $rules->validateSplit($source, [
            ['bundle_code' => 'BUNDLE-A', 'panel_quantity' => 55],
            ['bundle_code' => 'BUNDLE-B', 'panel_quantity' => 65],
        ]));
    }

    public function test_split_rejects_under_or_over_allocation_and_duplicate_codes(): void
    {
        $rules = new CuttingBundleGenealogyRules();
        $source = (object) ['panel_quantity' => 120];

        foreach ([
            [
                ['bundle_code' => 'BUNDLE-A', 'panel_quantity' => 55],
                ['bundle_code' => 'BUNDLE-B', 'panel_quantity' => 64],
            ],
            [
                ['bundle_code' => 'BUNDLE-A', 'panel_quantity' => 55],
                ['bundle_code' => 'BUNDLE-B', 'panel_quantity' => 66],
            ],
            [
                ['bundle_code' => 'BUNDLE-A', 'panel_quantity' => 60],
                ['bundle_code' => 'BUNDLE-A', 'panel_quantity' => 60],
            ],
        ] as $children) {
            try {
                $rules->validateSplit($source, $children);
                self::fail('Expected invalid split to be rejected.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_merge_requires_identical_order_roll_cut_marker_shade_and_size_context(): void
    {
        $rules = new CuttingBundleGenealogyRules();
        $sources = [
            (object) [
                'production_order_id' => 'order-1',
                'fabric_roll_id' => 'roll-1',
                'cut_plan_reference' => 'CUT-REV-2',
                'marker_reference' => 'MARKER-7',
                'shade_code' => 'NAVY-01',
                'size_breakdown' => '{"S":20,"M":30}',
                'panel_quantity' => 50,
                'status' => 'CUT',
            ],
            (object) [
                'production_order_id' => 'order-1',
                'fabric_roll_id' => 'roll-1',
                'cut_plan_reference' => 'CUT-REV-2',
                'marker_reference' => 'MARKER-7',
                'shade_code' => 'NAVY-01',
                'size_breakdown' => '{"M":30,"S":20}',
                'panel_quantity' => 70,
                'status' => 'INSPECTED',
            ],
        ];

        self::assertSame(120, $rules->assertMergeCompatible($sources));
    }

    public function test_merge_rejects_cross_roll_or_cross_shade_genealogy(): void
    {
        $rules = new CuttingBundleGenealogyRules();
        $source = (object) [
            'production_order_id' => 'order-1',
            'fabric_roll_id' => 'roll-1',
            'cut_plan_reference' => 'CUT-REV-2',
            'marker_reference' => 'MARKER-7',
            'shade_code' => 'NAVY-01',
            'size_breakdown' => ['M' => 10],
            'panel_quantity' => 10,
            'status' => 'CUT',
        ];
        $otherRoll = clone $source;
        $otherRoll->fabric_roll_id = 'roll-2';
        $otherShade = clone $source;
        $otherShade->shade_code = 'NAVY-02';

        foreach ([[$source, $otherRoll], [$source, $otherShade]] as $sources) {
            try {
                $rules->assertMergeCompatible($sources);
                self::fail('Expected incompatible bundles to be rejected.');
            } catch (ValidationException) {
                self::assertTrue(true);
            }
        }
    }
}
