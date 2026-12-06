<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectCategory extends Model
{
    protected $table = 'project_categories';

    /** The legacy production table has created_at but no updated_at column. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'category_name',
        'description',
        'status',
        'created_by',
        'harvest_formula_schema',
        'calculation_schema',
    ];

    protected $casts = [
        'status' => 'integer',
        'created_by' => 'integer',
        'harvest_formula_schema' => 'array',
        'calculation_schema' => 'array',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'project_category_id');
    }
}
