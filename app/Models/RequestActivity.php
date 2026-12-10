<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestActivity extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['request_id', 'user_id', 'action', 'from_value', 'to_value', 'note', 'is_internal'];

    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'is_internal' => 'boolean',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
