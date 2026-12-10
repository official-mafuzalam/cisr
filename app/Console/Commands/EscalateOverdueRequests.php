<?php

namespace App\Console\Commands;

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EscalateOverdueRequests extends Command
{
    protected $signature = 'cisrs:escalate-overdue';

    protected $description = 'Escalate active CISRS requests at configured overdue thresholds';

    public function handle(): int
    {
        $thresholds = collect(config('cisrs.sla.escalation_after_hours', []))
            ->map(fn (mixed $hours): int => (int) $hours)
            ->filter(fn (int $hours): bool => $hours >= 0)
            ->unique()
            ->sort()
            ->values();

        if ($thresholds->isEmpty()) {
            $this->info('No CISRS escalation thresholds are configured.');

            return self::SUCCESS;
        }

        $activeStatuses = [
            RequestStatus::Pending->value,
            RequestStatus::Assigned->value,
            RequestStatus::InProgress->value,
            RequestStatus::OnHold->value,
        ];
        $now = now();
        $updated = 0;

        ServiceRequest::query()
            ->whereIn('status', $activeStatuses)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $now->copy()->subHours($thresholds->first()))
            ->select('id')
            ->chunkById(100, function ($requests) use ($thresholds, $now, &$updated): void {
                foreach ($requests as $candidate) {
                    $escalated = DB::transaction(function () use ($candidate, $thresholds, $now): bool {
                        $request = ServiceRequest::query()
                            ->whereKey($candidate->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $request || ! in_array($request->status, [
                            RequestStatus::Pending,
                            RequestStatus::Assigned,
                            RequestStatus::InProgress,
                            RequestStatus::OnHold,
                        ], true) || ! $request->due_at) {
                            return false;
                        }

                        $targetLevel = 0;

                        foreach ($thresholds as $index => $hours) {
                            if ($request->due_at->copy()->addHours($hours)->lte($now)) {
                                $targetLevel = $index + 1;
                            }
                        }

                        if ($targetLevel <= $request->escalation_level) {
                            return false;
                        }

                        $previousLevel = $request->escalation_level;
                        $request->forceFill([
                            'escalation_level' => $targetLevel,
                            'escalated_at' => $now,
                        ])->save();

                        RequestActivity::create([
                            'request_id' => $request->id,
                            'action' => ActivityAction::Escalated,
                            'from_value' => (string) $previousLevel,
                            'to_value' => (string) $targetLevel,
                            'note' => 'Configured overdue SLA threshold reached.',
                        ]);

                        return true;
                    });

                    if ($escalated) {
                        $updated++;
                    }
                }
            });

        $this->info("Escalated {$updated} CISRS request(s).");

        return self::SUCCESS;
    }
}
