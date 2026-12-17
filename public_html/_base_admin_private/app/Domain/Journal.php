<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;
use LogicException;

final class Journal
{
    /** @param list<array{account_code: string, debit: int, credit: int}> $lines Amounts are in sen. */
    public function post(string $day, string $memo, array $lines, string $event, ?int $documentId = null, ?string $requestId = null): void
    {
        $this->validateLines($lines);

        DB::transaction(function () use ($day, $memo, $lines, $event, $documentId, $requestId) {
            $id = DB::table('journals')->insertGetId([
                'request_id' => $requestId, 'document_id' => $documentId, 'event' => $event,
                'posted_on' => $day, 'memo' => $memo,
            ]);
            $this->insertLines($id, $lines);
        });
    }

    public function replace(int $id, string $day, string $memo, array $lines): void
    {
        $this->validateLines($lines);

        DB::transaction(function () use ($id, $day, $memo, $lines) {
            DB::table('journals')->where('id', $id)->update(['posted_on' => $day, 'memo' => $memo]);
            DB::table('journal_lines')->where('journal_id', $id)->delete();
            $this->insertLines($id, $lines);
        });
    }

    private function validateLines(array $lines): void
    {
        $debit = $credit = 0;
        foreach ($lines as $line) {
            if ($line['debit'] < 0 || $line['credit'] < 0 || ($line['debit'] > 0) === ($line['credit'] > 0)) {
                throw new LogicException('Each journal line must have one positive debit or credit.');
            }
            $debit += $line['debit'];
            $credit += $line['credit'];
        }
        if ($debit <= 0 || $debit !== $credit) {
            throw new LogicException('Cannot post an unbalanced or empty journal.');
        }
    }

    private function insertLines(int $id, array $lines): void
    {
        DB::table('journal_lines')->insert(array_map(fn (array $line) => ['journal_id' => $id] + $line, $lines));
    }
}
