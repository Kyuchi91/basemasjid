<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;

final class ReceiptQueue
{
    /** Allocate inside the same database transaction that saves the receipt. */
    public static function next(string $day): int
    {
        $sequences = DB::table('receipt_queue_sequences');
        $sequences->insertOrIgnore(['day' => $day, 'last_number' => 0]);

        $sequence = $sequences->where('day', $day);
        $sequence->increment('last_number');

        return (int) $sequence->value('last_number');
    }
}
