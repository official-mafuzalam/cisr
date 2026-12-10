<?php

namespace App\Services;

use App\Enums\ItemClaimStatus;
use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Enums\Role;
use App\Models\ItemClaim;
use App\Models\ItemReport;
use App\Models\User;
use App\Notifications\ItemClaimOutcomeNotification;
use App\Notifications\ItemClaimSubmittedNotification;
use App\Notifications\ItemReportClosedNotification;
use Illuminate\Auth\Access\AuthorizationException;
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

        if ($actor->role === Role::Admin && $actor->getKey() !== $itemReport->reporter_id) {
            $itemReport->loadMissing('reporter');

            if ($itemReport->reporter->is_active) {
                $itemReport->reporter->notify(new ItemReportClosedNotification($itemReport));
            }
        }
    }

    public function submitClaim(User $claimant, ItemReport $itemReport, string $message): ItemClaim
    {
        $claim = DB::transaction(function () use ($claimant, $itemReport, $message): ItemClaim {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            if (
                ! $claimant->is_active
                || $lockedReport->type !== ItemReportType::Found
                || $lockedReport->status !== ItemReportStatus::Open
                || $lockedReport->moderated_at !== null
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

        $itemReport->loadMissing('reporter');

        if ($itemReport->reporter->is_active) {
            $itemReport->reporter->notify(new ItemClaimSubmittedNotification($itemReport));
        }

        return $claim;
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
                || $lockedReport->moderated_at !== null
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

        ItemClaim::query()
            ->with('claimant')
            ->where('item_report_id', $itemReport->getKey())
            ->get()
            ->each(function (ItemClaim $claim) use ($itemReport): void {
                if ($claim->claimant->is_active) {
                    $claim->claimant->notify(new ItemClaimOutcomeNotification(
                        $itemReport,
                        $claim->status === ItemClaimStatus::Returned,
                    ));
                }
            });
    }

    public function hideForModeration(User $moderator, ItemReport $itemReport, string $reason): void
    {
        $this->authorizeModerator($moderator);

        DB::transaction(function () use ($moderator, $itemReport, $reason): void {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            if ($lockedReport->moderated_at !== null) {
                throw ValidationException::withMessages(['report' => 'This item report is already hidden.']);
            }

            $lockedReport->update([
                'moderated_at' => now(),
                'moderated_by' => $moderator->getKey(),
                'moderation_reason' => $reason,
            ]);
            $lockedReport->activities()->create([
                'user_id' => $moderator->getKey(),
                'action' => 'moderated_hidden',
                'note' => $reason,
            ]);
        });
    }

    public function restoreAfterModeration(User $moderator, ItemReport $itemReport): void
    {
        $this->authorizeModerator($moderator);

        DB::transaction(function () use ($moderator, $itemReport): void {
            $lockedReport = ItemReport::query()->lockForUpdate()->findOrFail($itemReport->getKey());

            if ($lockedReport->moderated_at === null) {
                throw ValidationException::withMessages(['report' => 'This item report is not hidden.']);
            }

            $lockedReport->update([
                'moderated_at' => null,
                'moderated_by' => null,
                'moderation_reason' => null,
            ]);
            $lockedReport->activities()->create([
                'user_id' => $moderator->getKey(),
                'action' => 'moderated_restored',
            ]);
        });
    }

    private function authorizeModerator(User $user): void
    {
        if (! $user->is_active || $user->role !== Role::Admin) {
            throw new AuthorizationException;
        }
    }
}
