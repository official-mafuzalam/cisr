<?php

namespace App\Models;

use App\Enums\CategoryType;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['department_id', 'name', 'type', 'default_priority', 'sla_hours', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
            'default_priority' => Priority::class,
            'sla_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }
}
