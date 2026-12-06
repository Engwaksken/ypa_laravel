<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_categories') && !Schema::hasColumn('project_categories', 'harvest_formula_schema')) {
            Schema::table('project_categories', fn (Blueprint $table) => $table->json('harvest_formula_schema')->nullable());
        }
        if (Schema::hasTable('projects') && !Schema::hasColumn('projects', 'harvest_formula_schema')) {
            Schema::table('projects', fn (Blueprint $table) => $table->json('harvest_formula_schema')->nullable());
        }
        if (Schema::hasTable('project_categories') && !Schema::hasColumn('project_categories', 'calculation_schema')) {
            Schema::table('project_categories', fn (Blueprint $table) => $table->json('calculation_schema')->nullable());
        }
        if (Schema::hasTable('project_categories') && Schema::hasColumn('project_categories', 'harvest_formula_schema')) {
            DB::table('project_categories')->whereNull('harvest_formula_schema')->orderBy('id')->each(function ($category): void {
                $name = strtolower((string) $category->category_name);
                if (str_contains($name, 'maize')) $rules = [['target'=>'eligible_amount','expression'=>'seasonal_amount * 6'], ['target'=>'eligible_quantity','expression'=>'bags_per_acre * total_units * 6']];
                elseif (str_contains($name, 'bee')) $rules = [['target'=>'eligible_amount','expression'=>'monthly_return * total_units * 48'], ['target'=>'eligible_quantity','expression'=>'total_units']];
                elseif (str_contains($name, 'cdc')) $rules = [['target'=>'eligible_amount','expression'=>'(purchase_price + profit_per_goat * 12) * total_units'], ['target'=>'eligible_quantity','expression'=>'total_units']];
                elseif (str_contains($name, 'goat') || str_contains($name, 'kid')) $rules = [['target'=>'eligible_amount','expression'=>'maturity_amount + gross_amount'], ['target'=>'eligible_quantity','expression'=>'total_units * 3']];
                else $rules = [['target'=>'eligible_amount','expression'=>'max(maturity_amount, contract_expiration)'], ['target'=>'eligible_quantity','expression'=>'gross_quantity']];
                $rules[] = ['target'=>'total_fees','expression'=>'maintenance_fee'];
                $rules[] = ['target'=>'net_amount','expression'=>'gross_amount - total_fees'];
                DB::table('project_categories')->where('id', $category->id)->update(['harvest_formula_schema' => json_encode(['formulas' => $rules])]);
            });
        }
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'calculation_schema') && Schema::hasColumn('projects', 'project_name')) {
            $defaults = app(\App\Services\ProjectFormulaDefaults::class);
            DB::table('projects')->whereNull('calculation_schema')->orderBy('id')->each(function ($project) use ($defaults): void {
                $category = DB::table('project_categories')->where('id', $project->project_category_id)->value('category_name') ?? '';
                DB::table('projects')->where('id', $project->id)->update([
                    'calculation_schema' => json_encode($defaults->forLabels((string)$project->project_name, (string)$category)),
                ]);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'harvest_formula_schema')) Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('harvest_formula_schema'));
        if (Schema::hasColumn('project_categories', 'calculation_schema')) Schema::table('project_categories', fn (Blueprint $table) => $table->dropColumn('calculation_schema'));
        if (Schema::hasColumn('project_categories', 'harvest_formula_schema')) Schema::table('project_categories', fn (Blueprint $table) => $table->dropColumn('harvest_formula_schema'));
    }
};
