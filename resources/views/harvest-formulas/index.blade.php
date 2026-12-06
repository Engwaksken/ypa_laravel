@extends('layouts.app')
@section('title', 'Harvest Formula Management')
@section('content')
<div class="container py-4">
    <h1 class="h3 mb-2">Harvest Formula Management</h1>
    <p class="text-muted">Edit each calculation in the fields below. Formulas use arithmetic (+ − * /), parentheses, and min, max, round. Available values: <code>purchased, offers, total_units, purchase_price, purchase_discount, bags_per_acre, kg_per_bag, cost_per_kg, seasonal_amount, monthly_return, quarterly_payout, profit_per_goat, contract_years, maturity_amount, contract_expiration, amount_at_maturity, gross_amount, gross_quantity, periods_due, maintenance_fee</code>.</p>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <ul class="nav nav-tabs mt-4 mb-3" id="harvestFormulaTabs" role="tablist">
        <li class="nav-item" role="presentation"><button class="nav-link active" id="category-defaults-tab" data-bs-toggle="tab" data-bs-target="#category-defaults" type="button" role="tab" aria-controls="category-defaults" aria-selected="true">Category defaults <span class="badge text-bg-secondary ms-1">{{ $categories->count() }}</span></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="project-overrides-tab" data-bs-toggle="tab" data-bs-target="#project-overrides" type="button" role="tab" aria-controls="project-overrides" aria-selected="false">Project overrides <span class="badge text-bg-secondary ms-1">{{ $projects->count() }}</span></button></li>
    </ul>
    <div class="tab-content" id="harvestFormulaTabContent">
        <section class="tab-pane fade show active" id="category-defaults" role="tabpanel" aria-labelledby="category-defaults-tab" tabindex="0">
            <p class="text-muted">These defaults apply to projects in the category unless a project has its own override.</p>
            @forelse($categories as $category)
                @php($schema = $category->harvest_formula_schema ?? $defaults->defaults($category->category_name))
                <form method="POST" action="{{ route('harvest-formulas.category', $category) }}" class="card card-body mb-3">@csrf @method('PUT')
                    <label class="form-label fw-bold">{{ $category->category_name }} <span class="text-muted">({{ $category->projects_count }} projects)</span></label>
                    @foreach($defaults::TARGETS as $target)
                        @php($formula = collect($schema['formulas'] ?? [])->firstWhere('target', $target))
                        <div class="row g-2 mb-2 align-items-center"><div class="col-md-3"><label class="form-label mb-0">{{ str($target)->replace('_', ' ')->title() }}</label><input type="hidden" name="formulas[{{ $target }}][target]" value="{{ $target }}"></div><div class="col-md-9"><input class="form-control font-monospace" name="formulas[{{ $target }}][expression]" value="{{ $formula['expression'] ?? '' }}" placeholder="{{ $target === 'total_fees' ? '0' : 'Enter expression' }}" required></div></div>
                    @endforeach
                    <div class="mt-2"><button class="btn btn-primary">Save category formulas</button></div>
                </form>
            @empty
                <div class="alert alert-light border">No project categories are available.</div>
            @endforelse
        </section>
        <section class="tab-pane fade" id="project-overrides" role="tabpanel" aria-labelledby="project-overrides-tab" tabindex="0">
            <p class="text-muted">Overrides apply only to the selected project. Projects without an override use their category defaults.</p>
            @forelse($projects as $project)
                @php($schema = $project->harvest_formula_schema ?? $project->category?->harvest_formula_schema ?? $defaults->defaults($project->category?->category_name ?? ''))
                <form method="POST" action="{{ route('harvest-formulas.project', $project) }}" class="card card-body mb-3">@csrf @method('PUT')
                    <label class="form-label fw-bold">{{ $project->project_name }} <span class="text-muted">— {{ $project->category?->category_name ?? 'No category' }}</span></label>
                    @foreach($defaults::TARGETS as $target)
                        @php($formula = collect($schema['formulas'] ?? [])->firstWhere('target', $target))
                        <div class="row g-2 mb-2 align-items-center"><div class="col-md-3"><label class="form-label mb-0">{{ str($target)->replace('_', ' ')->title() }}</label><input type="hidden" name="formulas[{{ $target }}][target]" value="{{ $target }}"></div><div class="col-md-9"><input class="form-control font-monospace" name="formulas[{{ $target }}][expression]" value="{{ $formula['expression'] ?? '' }}" required></div></div>
                    @endforeach
                    <div class="mt-2 d-flex gap-2"><button class="btn btn-outline-primary">Save project override</button>@if($project->harvest_formula_schema)<button class="btn btn-outline-secondary" name="reset" value="1" formnovalidate>Reset to category default</button>@endif</div>
                </form>
            @empty
                <div class="alert alert-light border">No projects are available to customize.</div>
            @endforelse
        </section>
    </div>
</div>
@endsection
