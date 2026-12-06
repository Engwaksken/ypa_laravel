<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectCategory;
use InvalidArgumentException;

/** Validates and evaluates the safe, administrator-managed harvest rules. */
class HarvestFormulaService
{
    public const VARIABLES = [
        'purchased', 'offers', 'total_units', 'purchase_price', 'purchase_discount',
        'bags_per_acre', 'kg_per_bag', 'cost_per_kg', 'seasonal_amount',
        'monthly_return', 'quarterly_payout', 'profit_per_goat', 'contract_years',
        'maturity_amount', 'contract_expiration', 'amount_at_maturity',
        'gross_amount', 'gross_quantity', 'periods_due', 'maintenance_fee',
    ];

    public const TARGETS = ['eligible_amount', 'eligible_quantity', 'total_fees', 'net_amount'];

    public function defaults(string $categoryName = ''): array
    {
        $name = strtolower($categoryName);
        if (str_contains($name, 'maize')) {
            return $this->schema(['eligible_amount' => 'seasonal_amount * 6', 'eligible_quantity' => 'bags_per_acre * total_units * 6']);
        }
        if (str_contains($name, 'bee')) {
            return $this->schema(['eligible_amount' => 'monthly_return * total_units * 48', 'eligible_quantity' => 'total_units']);
        }
        if (str_contains($name, 'cdc')) {
            return $this->schema(['eligible_amount' => '(purchase_price + profit_per_goat * 12) * total_units', 'eligible_quantity' => 'total_units']);
        }
        if (str_contains($name, 'goat') || str_contains($name, 'kid')) {
            return $this->schema(['eligible_amount' => 'maturity_amount + gross_amount', 'eligible_quantity' => 'total_units * 3']);
        }

        return $this->schema(['eligible_amount' => 'max(maturity_amount, contract_expiration)', 'eligible_quantity' => 'gross_quantity']);
    }

    private function schema(array $formulas): array
    {
        $rows = [];
        foreach ($formulas as $target => $expression) {
            $rows[] = ['target' => $target, 'expression' => $expression];
        }
        // Every category starts with editable fee and net formulas.
        $rows[] = ['target' => 'total_fees', 'expression' => 'maintenance_fee'];
        $rows[] = ['target' => 'net_amount', 'expression' => 'gross_amount - total_fees'];
        return ['formulas' => $rows];
    }

    public function validate(array $schema): void
    {
        if (!isset($schema['formulas']) || !is_array($schema['formulas']) || count($schema['formulas']) > 20) {
            throw new InvalidArgumentException('A formula schema must contain up to 20 formulas.');
        }
        $known = array_fill_keys(self::VARIABLES, 0);
        $targets = [];
        foreach ($schema['formulas'] as $formula) {
            $target = $formula['target'] ?? '';
            if (!in_array($target, self::TARGETS, true) || isset($targets[$target])) throw new InvalidArgumentException('Each supported harvest target can be configured once.');
            (new ArithmeticExpression())->evaluate((string)($formula['expression'] ?? ''), $known, true);
            $targets[$target] = true;
            $known[$target] = 0;
        }
    }

    public function forProject(Project $project): array
    {
        return $project->harvest_formula_schema
            ?? $project->category?->harvest_formula_schema
            ?? $this->defaults((string)($project->category?->category_name ?? ''));
    }

    public function evaluate(array $schema, array $context): array
    {
        $this->validate($schema);
        $values = $context;
        $results = [];
        foreach ($schema['formulas'] as $formula) {
            $target = $formula['target'];
            $value = (new ArithmeticExpression())->evaluate($formula['expression'], $values);
            if ($value < 0 && $target !== 'net_amount') throw new InvalidArgumentException('Harvest amounts, quantities, and fees cannot be negative.');
            $values[$target] = $results[$target] = round($value, 2);
        }
        return $results;
    }
}
