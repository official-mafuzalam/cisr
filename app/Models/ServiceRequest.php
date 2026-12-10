<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\RequestStatus;
use App\Enums\RequestType;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'requests';

    protected $fillable = [
        'ticket_no',
        'type',
        'title',
        'description',
        'requester_id',
        'category_id',
        'department_id',
        'location_id',
        'location_detail',
        'priority',
        'status',
        'assigned_to',
        'is_anonymous',
        'due_at',
        'resolved_at',
        'closed_at',
        'resolution_note',
        'rejection_reason',
        'escalation_level',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => RequestType::class,
            'priority' => Priority::class,
            'status' => RequestStatus::class,
            'is_anonymous' => 'boolean',
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'escalated_at' => 'datetime',
            'escalation_level' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(RequestComment::class, 'request_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RequestAttachment::class, 'request_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RequestActivity::class, 'request_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(RequestFeedback::class, 'request_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Requester => $query->where('requester_id', $user->id),
            Role::Handler => $query->where(function (Builder $query) use ($user) {
                $query->where('assigned_to', $user->id)
                    ->orWhere('requester_id', $user->id);
            }),
            Role::Supervisor => $query->where('department_id', $user->department_id),
            Role::Admin => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }
}
