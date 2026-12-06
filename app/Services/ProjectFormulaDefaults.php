<?php

namespace App\Services;

/** Starter, editable formula fields ported from the legacy project engine. */
class ProjectFormulaDefaults
{
    public function forLabels(string $projectName, string $categoryName = ''): array
    {
        $label = strtolower($projectName . ' ' . $categoryName);
        if (str_contains($label, 'maize')) {
            return $this->schema([
                ['key'=>'acreages_purchased','label'=>'Acres purchased'], ['key'=>'acreages_offers','label'=>'Acres offered'],
                ['key'=>'purchase_fee','label'=>'Purchase fee per acre'], ['key'=>'purchase_discount','label'=>'Purchase discount'],
                ['key'=>'bags_per_acre','label'=>'Bags per acre'], ['key'=>'kg_per_bag','label'=>'Kg per bag'], ['key'=>'cost_per_kg','label'=>'Price per kg'],
            ], [
                ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, acreages_purchased * purchase_fee - purchase_discount)','target'=>'total_payable'],
                ['key'=>'harvest_projection','label'=>'Projected harvest amount','expression'=>'bags_per_acre * kg_per_bag * cost_per_kg * (acreages_purchased + acreages_offers) * 6','target'=>'projected_harvest_amount'],
                ['key'=>'harvest_quantity','label'=>'Expected harvest quantity','expression'=>'bags_per_acre * (acreages_purchased + acreages_offers) * 6','target'=>'expected_quantity'],
            ]);
        }
        if (str_contains($label, 'venom')) {
            return $this->schema([['key'=>'hives','label'=>'Hives purchased'],['key'=>'hive_offers','label'=>'Hives offered'],['key'=>'monthly_return','label'=>'Monthly return per hive']], [
                ['key'=>'maturity','label'=>'Venom maturity payout','expression'=>'(hives + hive_offers) * monthly_return * 48','target'=>'projected_harvest_amount'],
                ['key'=>'quantity','label'=>'Expected hives','expression'=>'hives + hive_offers','target'=>'expected_quantity'],
            ]);
        }
        if (str_contains($label, 'bee') || str_contains($label, 'honey')) {
            return $this->schema([['key'=>'hives','label'=>'Hives purchased'],['key'=>'hive_offers','label'=>'Hives offered'],['key'=>'purchase_fee','label'=>'Purchase fee per hive'],['key'=>'purchase_discount','label'=>'Purchase discount'],['key'=>'monthly_return','label'=>'Monthly return per hive']], [
                ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, hives * purchase_fee - purchase_discount)','target'=>'total_payable'],
                ['key'=>'quarterly','label'=>'Quarterly payout','expression'=>'(hives + hive_offers) * monthly_return * 3'],
                ['key'=>'maturity','label'=>'Honey maturity payout','expression'=>'quarterly * 20 + hives * purchase_fee','target'=>'projected_harvest_amount'],
                ['key'=>'quantity','label'=>'Expected hives','expression'=>'hives + hive_offers','target'=>'expected_quantity'],
            ]);
        }
        if (str_contains($label, 'cdc')) {
            return $this->schema([['key'=>'goats_purchased','label'=>'Goats purchased'],['key'=>'goats_offers','label'=>'Goats offered'],['key'=>'purchase_price','label'=>'Purchase price per goat'],['key'=>'purchase_discount','label'=>'Purchase discount'],['key'=>'profit_per_goat','label'=>'Profit per goat per season']], [
                ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, goats_purchased * purchase_price - purchase_discount)','target'=>'total_payable'],
                ['key'=>'projected_maturity','label'=>'CDC maturity amount','expression'=>'(purchase_price + profit_per_goat * 12) * (goats_purchased + goats_offers)','target'=>'projected_harvest_amount'],
                ['key'=>'goat_quantity','label'=>'Expected goats','expression'=>'goats_purchased + goats_offers','target'=>'expected_quantity'],
            ]);
        }
        if ((str_contains($label, 'goat') || str_contains($label, 'kid')) && !str_contains($label, 'mighty')) {
            return $this->schema([['key'=>'goats_purchased','label'=>'Goats purchased'],['key'=>'goats_offers','label'=>'Goats offered'],['key'=>'purchase_price','label'=>'Purchase price per goat'],['key'=>'purchase_discount','label'=>'Purchase discount'],['key'=>'profit_per_goat','label'=>'Maturity profit per goat'],['key'=>'period_years','label'=>'Investment period (years)','default'=>3]], [
                ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, goats_purchased * purchase_price - purchase_discount)','target'=>'total_payable'],
                ['key'=>'expected_herd','label'=>'Expected herd size','expression'=>'(goats_purchased + goats_offers) * period_years','target'=>'expected_quantity'],
                ['key'=>'goat_maturity','label'=>'Maturity amount plus payable','expression'=>'expected_herd * profit_per_goat + total_payable','target'=>'projected_harvest_amount'],
            ]);
        }
        if (str_contains($label, 'mighty')) {
            return $this->schema([['key'=>'bucks_count','label'=>'Total bucks'],['key'=>'does_count','label'=>'Total does'],['key'=>'bucks_amount','label'=>'Bucks purchase total'],['key'=>'does_amount','label'=>'Does purchase total'],['key'=>'purchase_discount','label'=>'Discount'],['key'=>'average_price','label'=>'Average herd value per goat'],['key'=>'period_years','label'=>'Projection years','default'=>3],['key'=>'profit_per_goat','label'=>'Maturity profit per goat']], [
                ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, bucks_amount + does_amount - purchase_discount)','target'=>'total_payable'],
                ['key'=>'herd','label'=>'Projected herd','expression'=>'(bucks_count + does_count) * period_years','target'=>'expected_quantity'],
                ['key'=>'maturity','label'=>'Projected maturity payout','expression'=>'herd * (average_price + profit_per_goat)','target'=>'projected_harvest_amount'],
            ]);
        }
        return $this->schema([['key'=>'quantity','label'=>'Units'],['key'=>'unit_price','label'=>'Price per unit'],['key'=>'purchase_discount','label'=>'Discount'],['key'=>'monthly_return','label'=>'Monthly return per unit'],['key'=>'duration_months','label'=>'Duration (months)']], [
            ['key'=>'total_payable','label'=>'Contract total','expression'=>'max(0, quantity * unit_price - purchase_discount)','target'=>'total_payable'],
            ['key'=>'projected_maturity','label'=>'Maturity payout','expression'=>'quantity * monthly_return * duration_months','target'=>'projected_harvest_amount'],
            ['key'=>'expected_units','label'=>'Expected quantity','expression'=>'quantity','target'=>'expected_quantity'],
        ]);
    }

    private function schema(array $inputs, array $formulas): array
    {
        return [
            'inputs' => array_map(fn ($input) => array_merge(['type'=>'number','required'=>true,'default'=>0], $input), $inputs),
            'formulas' => $formulas,
        ];
    }
}
