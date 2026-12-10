<?php

namespace App\Console\Commands;

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoCloseResolvedRequests extends Command
{
    protected $signature = 'cisrs:auto-close-resolved';

    protected $description = 'Close resolved CISRS requests after the configured waiting period';

    public function handle(): int
    {
        $hours = max(0, (int) config('cisrs.sla.resolved_auto_close_hours', 72));
        $now = now();
        $cutoff = $now->copy()->subHours($hours);
        $closed = 0;

        ServiceRequest::query()
            ->where('status', RequestStatus::Resolved->value)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', $cutoff)
            ->select('id')
            ->chunkById(100, function ($requests) use ($cutoff, $now, &$closed): void {
                foreach ($requests as $candidate) {
                    $autoClosed = DB::transaction(function () use ($candidate, $cutoff, $now): bool {
                        $request = ServiceRequest::query()
                            ->whereKey($candidate->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $request
                            || $request->status !== RequestStatus::Resolved
                            || ! $request->resolved_at
                            || $request->resolved_at->gt($cutoff)) {
                            return false;
                        }

                        $request->forceFill([
                            'status' => RequestStatus::Closed,
                            'closed_at' => $now,
                        ])->save();

                        RequestActivity::create([
                            'request_id' => $request->id,
                            'action' => ActivityAction::AutoClosed,
                            'from_value' => RequestStatus::Resolved->value,
                            'to_value' => RequestStatus::Closed->value,
                            'note' => 'Automatically closed after the configured resolved period.',
                        ]);

                        return true;
                    });

                    if ($autoClosed) {
                        $closed++;
                    }
                }
            });

        $this->info("Automatically closed {$closed} CISRS request(s).");

        return self::SUCCESS;
    }
}
