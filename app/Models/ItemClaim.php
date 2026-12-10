<?php

namespace App\Models;

use App\Enums\ItemClaimStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $item_report_id
 * @property int $claimant_id
 * @property string $message
 * @property ItemClaimStatus $status
 * @property Carbon $created_at
 */
class ItemClaim extends Model
{
    protected $fillable = ['item_report_id', 'claimant_id', 'message', 'status'];

    protected function casts(): array
    {
        return [
            'status' => ItemClaimStatus::class,
        ];
    }

    public function itemReport(): BelongsTo
    {
        return $this->belongsTo(ItemReport::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }
}
