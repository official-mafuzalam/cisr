<?php

namespace App\Models;

use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ItemReportType $type
 * @property string $title
 * @property string $description
 * @property string $category
 * @property Carbon $occurred_on
 * @property string $location
 * @property int $reporter_id
 * @property ItemReportStatus $status
 * @property string|null $photo_path
 * @property Carbon|null $moderated_at
 * @property int|null $moderated_by
 * @property string|null $moderation_reason
 */
class ItemReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'title',
        'description',
        'category',
        'occurred_on',
        'location',
        'reporter_id',
        'status',
        'photo_path',
        'moderated_at',
        'moderated_by',
        'moderation_reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemReportType::class,
            'status' => ItemReportStatus::class,
            'occurred_on' => 'date',
            'moderated_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ItemReportActivity::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ItemClaim::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }
}
