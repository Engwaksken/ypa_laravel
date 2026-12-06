@extends('layouts.app')
@section('title', 'Harvest Formula Management')
@section('content')
<div class="container py-4">
    <h1 class="h3 mb-2">Harvest Formula Management</h1>
    <p class="text-muted">Edit each calculation in the fields below. Formulas use arithmetic (+ − * /), parentheses, and min, max, round. Available values: <code>purchased, offers, total_units, purchase_price, purchase_discount, bags_per_acre, kg_per_bag, cost_per_kg, seasonal_amount, monthly_return, quarterly_payout, profit_per_goat, contract_years, maturity_amount, contract_expiration, amount_at_maturity, gross_amount, gross_quantity, periods_due, maintenance_fee</code>.</p>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <h2 class="h5 mt-4">Category defaults</h2>
    @foreach($categories as $category)
        @php($schema = $category->harvest_formula_schema ?? $defaults->defaults($category->category_name))
        <form method="POST" action="{{ route('harvest-formulas.category', $category) }}" class="card card-body mb-3">@csrf @method('PUT')
            <label class="form-label fw-bold">{{ $category->category_name }} <span class="text-muted">({{ $category->projects_count }} projects)</span></label>
            @foreach($defaults::TARGETS as $target)
                @php($formula = collect($schema['formulas'] ?? [])->firstWhere('target', $target))
                <div class="row g-2 mb-2 align-items-center"><div class="col-md-3"><label class="form-label mb-0">{{ str($target)->replace('_', ' ')->title() }}</label><input type="hidden" name="formulas[{{ $target }}][target]" value="{{ $target }}"></div><div class="col-md-9"><input class="form-control font-monospace" name="formulas[{{ $target }}][expression]" value="{{ $formula['expression'] ?? '' }}" placeholder="{{ $target === 'total_fees' ? '0' : 'Enter expression' }}" required></div></div>
            @endforeach
            <div class="mt-2"><button class="btn btn-primary">Save category formulas</button></div>
        </form>
    @endforeach
    <h2 class="h5 mt-5">Project overrides</h2>
    @foreach($projects as $project)
        @php($schema = $project->harvest_formula_schema ?? $project->category?->harvest_formula_schema ?? $defaults->defaults($project->category?->category_name ?? ''))
        <form method="POST" action="{{ route('harvest-formulas.project', $project) }}" class="card card-body mb-3">@csrf @method('PUT')
            <label class="form-label fw-bold">{{ $project->project_name }} <span class="text-muted">— {{ $project->category?->category_name ?? 'No category' }}</span></label>
            @foreach($defaults::TARGETS as $target)
                @php($formula = collect($schema['formulas'] ?? [])->firstWhere('target', $target))
                <div class="row g-2 mb-2 align-items-center"><div class="col-md-3"><label class="form-label mb-0">{{ str($target)->replace('_', ' ')->title() }}</label><input type="hidden" name="formulas[{{ $target }}][target]" value="{{ $target }}"></div><div class="col-md-9"><input class="form-control font-monospace" name="formulas[{{ $target }}][expression]" value="{{ $formula['expression'] ?? '' }}" required></div></div>
            @endforeach
            <div class="mt-2 d-flex gap-2"><button class="btn btn-outline-primary">Save project override</button>@if($project->harvest_formula_schema)<button class="btn btn-outline-secondary" name="reset" value="1" formnovalidate>Reset to category default</button>@endif</div>
        </form>
    @endforeach
</div>
@endsection
