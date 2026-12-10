<?php

namespace App\Services;

use App\Enums\ItemClaimStatus;
use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Enums\Role;
use App\Models\ItemClaim;
use App\Models\ItemReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ItemReportService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $reporter, array $data, ?UploadedFile $photo = null): ItemReport
    {
        $photoPath = $photo?->store('item-reports', 'local');

        if ($photo !== null && ! \is_string($photoPath)) {
            throw new RuntimeException('The item photo could not be stored.');
        }

        try {
            return DB::transaction(function () use ($reporter, $data, $photoPath): ItemReport {
                $itemReport = ItemReport::create([
                    ...$data,
                    'reporter_id' => $reporter->getKey(),
                    'status' => ItemReportStatus::Open,
                    'photo_path' => $photoPath,
                ]);

                $itemReport->activities()->create([
                    'user_id' => $reporter->getKey(),
                    'action' => 'created',
                ]);

                return $itemReport;
            });
        } catch (Throwable $exception) {
            if (\is_string($photoPath)) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $reporter, ItemReport $itemReport, array $data, ?UploadedFile $photo = null): ItemReport
    {
        $newPhotoPath = $photo?->store('item-reports', 'local');

        if ($photo !== null && ! \is_string($newPhotoPath)) {
            throw new RuntimeException('The item photo could not be stored.');
        }

        $oldPhotoPath = null;

        try {
            $updatedReport = DB::transaction(function () use ($reporter, $itemReport, $data, $newPhotoPath, &$oldPhotoPath): ItemReport {
                $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

                if ($lockedReport->reporter_id !== $reporter->getKey() || $lockedReport->status !== ItemReportStatus::Open) {
                    throw ValidationException::withMessages(['report' => 'This item report can no longer be edited.']);
                }

                $oldPhotoPath = $newPhotoPath !== null ? $lockedReport->photo_path : null;
                $lockedReport->update([
                    ...$data,
                    ...($newPhotoPath !== null ? ['photo_path' => $newPhotoPath] : []),
                ]);
                $lockedReport->activities()->create([
                    'user_id' => $reporter->getKey(),
                    'action' => 'updated',
                ]);

                return $lockedReport->refresh();
            });
        } catch (Throwable $exception) {
            if (\is_string($newPhotoPath)) {
                Storage::disk('local')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if (\is_string($oldPhotoPath)) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        return $updatedReport;
    }

    public function closeLost(User $actor, ItemReport $itemReport): void
    {
        DB::transaction(function () use ($actor, $itemReport): void {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            $isAuthorizedActor = $actor->role === Role::Admin || $lockedReport->reporter_id === $actor->getKey();

            if (
                ! $isAuthorizedActor
                || $lockedReport->type !== ItemReportType::Lost
                || $lockedReport->status !== ItemReportStatus::Open
            ) {
                throw ValidationException::withMessages(['report' => 'Only an open lost-item report can be closed.']);
            }

            $lockedReport->update(['status' => ItemReportStatus::Closed]);
            $lockedReport->activities()->create([
                'user_id' => $actor->getKey(),
                'action' => 'closed',
            ]);
        });
    }

    public function submitClaim(User $claimant, ItemReport $itemReport, string $message): ItemClaim
    {
        return DB::transaction(function () use ($claimant, $itemReport, $message): ItemClaim {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            if (
                ! $claimant->is_active
                || $lockedReport->type !== ItemReportType::Found
                || $lockedReport->status !== ItemReportStatus::Open
                || $lockedReport->reporter_id === $claimant->getKey()
            ) {
                throw ValidationException::withMessages(['claim' => 'This found item cannot be claimed.']);
            }

            if ($lockedReport->claims()->where('claimant_id', $claimant->getKey())->exists()) {
                throw ValidationException::withMessages(['claim' => 'You have already submitted a claim for this item.']);
            }

            $claim = $lockedReport->claims()->create([
                'claimant_id' => $claimant->getKey(),
                'message' => $message,
                'status' => ItemClaimStatus::Pending,
            ]);
            $lockedReport->activities()->create([
                'user_id' => $claimant->getKey(),
                'action' => 'claim_submitted',
            ]);

            return $claim;
        });
    }

    public function markReturned(User $finder, ItemReport $itemReport, int $claimId): void
    {
        DB::transaction(function () use ($finder, $itemReport, $claimId): void {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            if (
                ! $finder->is_active
                || $lockedReport->reporter_id !== $finder->getKey()
                || $lockedReport->type !== ItemReportType::Found
                || $lockedReport->status !== ItemReportStatus::Open
            ) {
                throw ValidationException::withMessages(['report' => 'Only the finder can close an open found-item report.']);
            }

            $claim = ItemClaim::query()
                ->where('item_report_id', $lockedReport->getKey())
                ->whereKey($claimId)
                ->lockForUpdate()
                ->first();

            if ($claim === null || $claim->status !== ItemClaimStatus::Pending) {
                throw ValidationException::withMessages(['claim_id' => 'Choose a pending claim for this found item.']);
            }

            $claim->update(['status' => ItemClaimStatus::Returned]);
            ItemClaim::query()
                ->where('item_report_id', $lockedReport->getKey())
                ->whereKeyNot($claim->getKey())
                ->where('status', ItemClaimStatus::Pending)
                ->update(['status' => ItemClaimStatus::NotSelected]);
            $lockedReport->update(['status' => ItemReportStatus::Returned]);
            $lockedReport->activities()->create([
                'user_id' => $finder->getKey(),
                'action' => 'returned',
            ]);
        });
    }
}
