<?php

declare(strict_types=1);

namespace App\Services\Manufacturing;

use Illuminate\Validation\ValidationException;

final class RouteConditionEvaluator
{
    private const FIELD_TYPES = [
        'style.category_code' => 'string',
        'style_revision.silhouette' => 'string',
        'style_revision.construction_intent' => 'string',
        'style_revision.material_direction.requires_wash' => 'boolean',
        'style_revision.material_direction.requires_dye' => 'boolean',
        'style_revision.material_direction.requires_print' => 'boolean',
        'style_revision.material_direction.requires_embroidery' => 'boolean',
        'style_revision.material_direction.requires_special_process' => 'boolean',
        'style_revision.material_direction.requires_subcontract' => 'boolean',
        'style_revision.material_direction.requires_metal_detection' => 'boolean',
        'style_revision.material_direction.requires_needle_detection' => 'boolean',
        'style_revision.material_direction.fabric_type' => 'string',
        'style_revision.material_direction.finish_type' => 'string',
        'style_revision.material_direction.wash_type' => 'string',
        'style_revision.material_direction.dye_type' => 'string',
        'style_revision.material_direction.print_method' => 'string',
        'style_revision.material_direction.embroidery_method' => 'string',
        'bom.component_types' => 'array',
        'site.id' => 'string',
        'site.site_type' => 'string',
        'site.legal_entity_id' => 'string',
        'site.country_code' => 'string',
        'site.region' => 'string',
        'site.city' => 'string',
    ];

    /**
     * Validate a route-step condition before it is persisted.
     *
     * An empty expression means an unconditional step. Optional steps must
     * have an explicit expression so that "optional" never means "silently skip".
     */
    public function validateStepExpression(?array $expression, bool $isOptional): void
    {
        if ($expression === null || $expression === []) {
            if ($isOptional) {
                throw ValidationException::withMessages([
                    'condition_expression' => 'Optional route steps require an explicit versioned condition.',
                ]);
            }

            return;
        }

        $this->parse($expression);
    }

    /**
     * Evaluate only the versioned, allow-listed condition language.
     *
     * Missing or null referenced values fail closed. The caller supplies a
     * server-derived context assembled from persisted product/BOM/site records;
     * request-supplied context is never accepted here.
     *
     * @return array{matches: bool, evidence: array<string, mixed>}
     */
    public function evaluate(array $expression, array $context): array
    {
        $parsed = $this->parse($expression);
        $allResults = [];
        $anyResults = [];
        $facts = [];

        foreach ($parsed['all'] as $clause) {
            [$actual, $passed] = $this->evaluateClause($clause, $context);
            $facts[$clause['field']] = $actual;
            $allResults[] = [
                'field' => $clause['field'],
                'operator' => $clause['operator'],
                'expected' => $clause['value'],
                'actual' => $actual,
                'passed' => $passed,
            ];
        }

        foreach ($parsed['any'] as $clause) {
            [$actual, $passed] = $this->evaluateClause($clause, $context);
            $facts[$clause['field']] = $actual;
            $anyResults[] = [
                'field' => $clause['field'],
                'operator' => $clause['operator'],
                'expected' => $clause['value'],
                'actual' => $actual,
                'passed' => $passed,
            ];
        }

        ksort($facts);
        $allMatches = true;
        foreach ($allResults as $result) {
            $allMatches = $allMatches && $result['passed'];
        }
        $anyMatches = $anyResults === [];
        foreach ($anyResults as $result) {
            $anyMatches = $anyMatches || $result['passed'];
        }
        $matches = $allMatches && $anyMatches;

        $evidence = [
            'language_version' => 1,
            'expression' => $expression,
            'facts' => $facts,
            'all_results' => $allResults,
            'any_results' => $anyResults,
            'matches' => $matches,
        ];
        $evidence['sha256'] = hash('sha256', json_encode(
            $this->canonicalize($evidence),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        ));

        return ['matches' => $matches, 'evidence' => $evidence];
    }

    /**
     * @return array{all: array<int, array{field: string, operator: string, value: mixed}>, any: array<int, array{field: string, operator: string, value: mixed}>}
     */
    private function parse(array $expression): array
    {
        $allowedKeys = ['version', 'all', 'any'];
        if (array_diff(array_keys($expression), $allowedKeys) !== []) {
            throw ValidationException::withMessages([
                'condition_expression' => 'Route condition contains an unsupported property.',
            ]);
        }

        if (($expression['version'] ?? null) !== 1) {
            throw ValidationException::withMessages([
                'condition_expression.version' => 'Only route condition language version 1 is supported.',
            ]);
        }

        $all = $expression['all'] ?? [];
        $any = $expression['any'] ?? [];
        if (! is_array($all) || ! array_is_list($all) || ! is_array($any) || ! array_is_list($any)) {
            throw ValidationException::withMessages([
                'condition_expression' => 'Condition all/any groups must be arrays of clauses.',
            ]);
        }
        if ($all === [] && $any === []) {
            throw ValidationException::withMessages([
                'condition_expression' => 'A condition must contain at least one all or any clause.',
            ]);
        }
        if (count($all) + count($any) > 20) {
            throw ValidationException::withMessages([
                'condition_expression' => 'A route condition is limited to 20 clauses.',
            ]);
        }

        return [
            'all' => array_map(fn (mixed $clause): array => $this->validateClause($clause), $all),
            'any' => array_map(fn (mixed $clause): array => $this->validateClause($clause), $any),
        ];
    }

    /**
     * @return array{field: string, operator: string, value: mixed}
     */
    private function validateClause(mixed $clause): array
    {
        if (! is_array($clause) || array_diff(array_keys($clause), ['field', 'operator', 'value']) !== []
            || count($clause) !== 3) {
            throw ValidationException::withMessages([
                'condition_expression' => 'Each condition clause must contain only field, operator and value.',
            ]);
        }

        $field = $clause['field'];
        $operator = $clause['operator'];
        if (! is_string($field) || ! array_key_exists($field, self::FIELD_TYPES)) {
            throw ValidationException::withMessages([
                'condition_expression.field' => 'The condition field is not allow-listed.',
            ]);
        }
        if (! is_string($operator)) {
            throw ValidationException::withMessages([
                'condition_expression.operator' => 'A supported condition operator is required.',
            ]);
        }

        $type = self::FIELD_TYPES[$field];
        $value = $clause['value'];
        $valid = match ($type) {
            'boolean' => in_array($operator, ['equals', 'not_equals'], true) && is_bool($value),
            'string' => match ($operator) {
                'equals', 'not_equals', 'contains' => is_string($value) && $value !== '',
                'in' => is_array($value) && array_is_list($value) && $value !== []
                    && count($value) <= 20 && collect($value)->every(fn (mixed $item): bool => is_string($item) && $item !== ''),
                default => false,
            },
            'array' => $operator === 'contains' && is_string($value) && $value !== '',
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'condition_expression.operator' => 'The operator or value type is not valid for this field.',
            ]);
        }

        return ['field' => $field, 'operator' => $operator, 'value' => $value];
    }

    /**
     * @return array{0: mixed, 1: bool}
     */
    private function evaluateClause(array $clause, array $context): array
    {
        $actual = $this->resolve($context, $clause['field']);
        $operator = $clause['operator'];
        $expected = $clause['value'];

        $passed = match ($operator) {
            'equals' => $actual === $expected,
            'not_equals' => $actual !== $expected,
            'in' => in_array($actual, $expected, true),
            'contains' => is_array($actual)
                ? in_array($expected, $actual, true)
                : (is_string($actual) && str_contains($actual, $expected)),
            default => false,
        };

        return [$actual, $passed];
    }

    private function resolve(array $context, string $field): mixed
    {
        $segments = explode('.', $field);
        $value = $context;
        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                throw ValidationException::withMessages([
                    'condition_expression' => "Required route condition context is missing: {$field}.",
                ]);
            }
            $value = $value[$segment];
        }

        if ($value === null) {
            throw ValidationException::withMessages([
                'condition_expression' => "Required route condition context is null: {$field}.",
            ]);
        }

        $expectedType = self::FIELD_TYPES[$field];
        $validType = match ($expectedType) {
            'boolean' => is_bool($value),
            'string' => is_string($value),
            'array' => is_array($value) && array_is_list($value),
            default => false,
        };
        if (! $validType) {
            throw ValidationException::withMessages([
                'condition_expression' => "Required route condition context has the wrong type: {$field}.",
            ]);
        }

        return $value;
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }

        return $value;
    }
}
