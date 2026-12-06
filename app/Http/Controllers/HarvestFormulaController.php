<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Services\HarvestFormulaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class HarvestFormulaController extends Controller
{
    public static function middleware(): array
    {
        return [new Middleware('auth'), new Middleware('user.status')];
    }

    private function authorizeSuperAdmin(): void
    {
        abort_unless(app(\App\Services\PermissionService::class)->roleAllowed('supper_admin'), 403);
    }

    public function index(HarvestFormulaService $formulas): View
    {
        $this->authorizeSuperAdmin();
        return view('harvest-formulas.index', [
            'categories' => ProjectCategory::withCount('projects')->orderBy('category_name')->get(),
            'projects' => Project::with('category')->orderBy('project_name')->get(),
            'defaults' => $formulas,
        ]);
    }

    public function updateCategory(Request $request, ProjectCategory $projectCategory, HarvestFormulaService $formulas): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        $projectCategory->harvest_formula_schema = $this->schema($request, $formulas);
        $projectCategory->save();
        return back()->with('success', 'Category harvest formulas saved.');
    }

    public function updateProject(Request $request, Project $project, HarvestFormulaService $formulas): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        $project->harvest_formula_schema = $request->boolean('reset') ? null : $this->schema($request, $formulas);
        $project->save();
        return back()->with('success', 'Project harvest formula override saved.');
    }

    private function schema(Request $request, HarvestFormulaService $formulas): ?array
    {
        $data = $request->validate(['formulas' => ['required', 'array'], 'formulas.*.target' => ['required', 'string'], 'formulas.*.expression' => ['required', 'string', 'max:500']]);
        $schema = ['formulas' => array_values($data['formulas'])];
        try { $formulas->validate($schema); }
        catch (\InvalidArgumentException $e) { throw \Illuminate\Validation\ValidationException::withMessages(['schema' => $e->getMessage()]); }
        return $schema;
    }
}
