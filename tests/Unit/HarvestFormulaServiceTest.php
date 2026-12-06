<?php

namespace Tests\Unit;

use App\Services\HarvestFormulaService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HarvestFormulaServiceTest extends TestCase
{
    public function test_it_preloads_type_specific_harvest_formulas_and_fee_net_calculation(): void
    {
        $service = new HarvestFormulaService();
        $schema = $service->defaults('Maize Project');
        $result = $service->evaluate($schema, [
            'seasonal_amount' => 1000, 'bags_per_acre' => 4, 'total_units' => 2,
            'maintenance_fee' => 50, 'gross_amount' => 1000, 'gross_quantity' => 8,
        ]);

        self::assertSame(6000.0, $result['eligible_amount']);
        self::assertSame(48.0, $result['eligible_quantity']);
        self::assertSame(50.0, $result['total_fees']);
        self::assertSame(950.0, $result['net_amount']);
    }

    public function test_it_rejects_unapproved_targets_and_unsafe_expressions(): void
    {
        $service = new HarvestFormulaService();
        $this->expectException(InvalidArgumentException::class);
        $service->validate(['formulas' => [['target' => 'net_amount', 'expression' => 'system(1)']]]);
    }
}
