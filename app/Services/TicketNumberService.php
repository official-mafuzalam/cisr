<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use OverflowException;

class TicketNumberService
{
    public function next(): string
    {
        $year = (int) now()->format('Y');
        $now = now();

        DB::table('ticket_sequences')->insertOrIgnore([
            'year' => $year,
            'last_number' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $sequence = DB::table('ticket_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            throw new \RuntimeException('Unable to reserve the next ticket number.');
        }

        if ($sequence->last_number >= 999_999) {
            throw new OverflowException("Ticket number capacity for {$year} has been reached.");
        }

        $number = $sequence->last_number + 1;

        DB::table('ticket_sequences')
            ->where('year', $year)
            ->update(['last_number' => $number, 'updated_at' => $now]);

        return sprintf('CIS-%04d-%06d', $year, $number);
    }
}
