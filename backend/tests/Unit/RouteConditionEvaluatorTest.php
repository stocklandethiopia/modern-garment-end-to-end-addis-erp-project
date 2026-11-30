<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Manufacturing\RouteConditionEvaluator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class RouteConditionEvaluatorTest extends TestCase
{
    private RouteConditionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new RouteConditionEvaluator;
    }

    public function test_all_and_any_groups_resolve_against_typed_persisted_context(): void
    {
        $result = $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'style.category_code', 'operator' => 'equals', 'value' => 'OUTERWEAR'],
                ['field' => 'style_revision.material_direction.requires_wash', 'operator' => 'equals', 'value' => true],
            ],
            'any' => [
                ['field' => 'bom.component_types', 'operator' => 'contains', 'value' => 'FABRIC'],
                ['field' => 'site.site_type', 'operator' => 'equals', 'value' => 'FACTORY'],
            ],
        ], $this->context());

        self::assertTrue($result['matches']);
        self::assertSame('OUTERWEAR', $result['evidence']['facts']['style.category_code']);
        self::assertSame(true, $result['evidence']['facts']['style_revision.material_direction.requires_wash']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result['evidence']['sha256']);
    }

    public function test_false_optional_condition_is_a_recorded_non_match(): void
    {
        $result = $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'style_revision.material_direction.requires_embroidery', 'operator' => 'equals', 'value' => true],
            ],
        ], $this->context());

        self::assertFalse($result['matches']);
        self::assertFalse($result['evidence']['all_results'][0]['passed']);
        self::assertSame(false, $result['evidence']['facts']['style_revision.material_direction.requires_embroidery']);
    }

    public function test_string_membership_and_substring_operators_are_deterministic(): void
    {
        $result = $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'style_revision.construction_intent', 'operator' => 'contains', 'value' => 'Seam'],
                ['field' => 'site.country_code', 'operator' => 'in', 'value' => ['ET', 'KE']],
            ],
        ], $this->context());

        self::assertTrue($result['matches']);
    }

    public function test_missing_referenced_context_fails_closed(): void
    {
        $this->expectException(ValidationException::class);
        $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'style_revision.material_direction.requires_dye', 'operator' => 'equals', 'value' => false],
            ],
        ], [
            'style' => ['category_code' => 'OUTERWEAR'],
            'style_revision' => [
                'silhouette' => 'REGULAR',
                'construction_intent' => 'Seamed shell',
                'material_direction' => ['requires_wash' => true],
            ],
            'bom' => ['component_types' => ['FABRIC']],
            'site' => [
                'id' => 'site-1',
                'site_type' => 'FACTORY',
                'legal_entity_id' => 'entity-1',
                'country_code' => 'ET',
                'region' => 'Oromia',
                'city' => 'Addis Ababa',
            ],
        ]);
    }

    public function test_unknown_field_and_arbitrary_expression_operator_are_rejected(): void
    {
        try {
            $this->evaluator->evaluate([
                'version' => 1,
                'all' => [
                    ['field' => 'request.user_is_admin', 'operator' => 'equals', 'value' => true],
                ],
            ], $this->context());
            self::fail('Unknown condition field should be rejected.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }

        $this->expectException(ValidationException::class);
        $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'site.site_type', 'operator' => 'eval', 'value' => 'FACTORY'],
            ],
        ], $this->context());
    }

    public function test_condition_value_types_must_match_the_allow_listed_field_type(): void
    {
        $this->expectException(ValidationException::class);
        $this->evaluator->evaluate([
            'version' => 1,
            'all' => [
                ['field' => 'style_revision.material_direction.requires_wash', 'operator' => 'equals', 'value' => 'true'],
            ],
        ], $this->context());
    }

    public function test_optional_route_step_requires_an_explicit_condition(): void
    {
        $this->expectException(ValidationException::class);
        $this->evaluator->validateStepExpression([], true);
    }

    public function test_unconditional_mandatory_route_step_is_allowed(): void
    {
        $this->evaluator->validateStepExpression([], false);
        self::assertTrue(true);
    }

    public function test_evidence_hash_is_stable_for_the_same_expression_and_context(): void
    {
        $expression = [
            'version' => 1,
            'all' => [
                ['field' => 'site.site_type', 'operator' => 'equals', 'value' => 'FACTORY'],
                ['field' => 'style.category_code', 'operator' => 'equals', 'value' => 'OUTERWEAR'],
            ],
        ];

        $first = $this->evaluator->evaluate($expression, $this->context());
        $second = $this->evaluator->evaluate($expression, $this->context());

        self::assertSame($first['evidence']['sha256'], $second['evidence']['sha256']);
    }

    private function context(): array
    {
        return [
            'style' => ['category_code' => 'OUTERWEAR'],
            'style_revision' => [
                'silhouette' => 'REGULAR',
                'construction_intent' => 'Seamed shell construction',
                'material_direction' => [
                    'requires_wash' => true,
                    'requires_dye' => false,
                    'requires_print' => false,
                    'requires_embroidery' => false,
                    'requires_special_process' => false,
                    'requires_subcontract' => false,
                    'requires_metal_detection' => false,
                    'requires_needle_detection' => true,
                    'fabric_type' => 'WOVEN',
                    'finish_type' => 'WATER_REPELLENT',
                    'wash_type' => 'GARMENT_WASH',
                    'dye_type' => 'NONE',
                    'print_method' => 'NONE',
                    'embroidery_method' => 'NONE',
                ],
            ],
            'bom' => ['component_types' => ['FABRIC', 'TRIM', 'PACKAGING']],
            'site' => [
                'id' => 'eac98275-68ea-4b6f-8da2-0a5e8df35716',
                'site_type' => 'FACTORY',
                'legal_entity_id' => '5a84c500-4c0f-4d8e-8e93-1c4a9ea1bc18',
                'country_code' => 'ET',
                'region' => 'Oromia',
                'city' => 'Addis Ababa',
            ],
        ];
    }
}
