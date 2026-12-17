<?php

namespace App\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class StatementPdf
{
    public static function branded(array $statement, array $branding): array
    {
        $workspace = json_decode($branding['workspace'] ?? '{}', true) ?? [];
        $details = $workspace['co'] ?? [];
        $signers = json_decode($branding['statement_signatories'] ?? '{}', true) ?? [];

        return $statement + [
            'mosque' => $branding['company'],
            'theme' => $branding['theme'] ?? 'sakura',
            'motif' => '/art/statement-zellige.svg?v='.config('app.asset_revision'),
            'logo' => ($workspace['logo'] ?? null) ?: asset('art/mosque.png'),
            'particulars' => array_values(array_filter([
                empty($details['reg']) ? null : 'No. pendaftaran '.$details['reg'],
                $details['addr'] ?? null,
                empty($details['phone']) ? null : 'Tel. '.$details['phone'],
                $details['email'] ?? null,
                $details['web'] ?? null,
            ])),
            'preparedBy' => [$signers['treasurer_name'] ?? '', $signers['treasurer_position'] ?? 'Bendahari'],
            'verifiedBy' => [$signers['chairperson_name'] ?? '', $signers['chairperson_position'] ?? 'Pengerusi'],
        ];
    }

    public static function cashflow(array $statement): array
    {
        $entries = $statement['entries'];
        $from = self::date($statement['from']);
        $to = self::date($statement['to']);

        return [
            'filename' => $statement['filename'],
            'title' => $statement['title'],
            'scope' => $statement['scope'],
            'period' => $from.' – '.$to,
            'from' => $from,
            'to' => $to,
            'opening' => self::money($statement['opening']),
            'closing' => self::money($statement['closing']),
            'totalReceived' => self::money($entries->sum('received')),
            'totalPaid' => self::money($entries->sum('paid')),
            'entries' => $entries->map(function ($entry) {
                $accounts = $entry->accounts->map(function ($account) use ($entry) {
                    $name = $account->account_code === Books::CASH ? 'Tunai' : $account->account_name;
                    if ($entry->accounts->count() > 1) {
                        $name .= $account->received ? ' +'.self::money($account->received) : '';
                        $name .= $account->paid ? ' -'.self::money($account->paid) : '';
                    }

                    return $name;
                });

                return [
                    self::date($entry->posted_on),
                    array_values(array_filter([$entry->memo, $entry->party, $entry->categories,
                        $entry->payment_reference ? ($entry->payment_method === 'cheque' ? 'No. cek ' : 'Ruj. ').$entry->payment_reference : null])),
                    $accounts->when($entry->method !== '—' && ! $accounts->contains($entry->method),
                        fn ($list) => $list->push($entry->method))->all(),
                    $entry->received ? self::money($entry->received) : '',
                    $entry->paid ? self::money($entry->paid) : '',
                    self::money($entry->balance),
                ];
            })->all(),
        ];
    }

    public static function friday(string $month, array $weeks, int $total): array
    {
        return [
            'filename' => 'Penyata-Kutipan-Jumaat-'.$month,
            'title' => 'Penyata Kutipan Jumaat',
            'scope' => 'friday',
            'period' => self::date($weeks[0]['from']).' – '.self::date($weeks[array_key_last($weeks)]['to']),
            'entries' => array_map(
                fn ($week, $index) => ['Minggu '.($index + 1), self::date($week['from']).' – '.self::date($week['to']), self::money($week['amount'])],
                $weeks,
                array_keys($weeks),
            ),
            'totalReceived' => self::money($total),
            'note' => 'Minggu Isnin hingga Ahad, mengikut tarikh catatan dalam bulan yang dipilih.',
        ];
    }

    public static function annual(string $year, string $from, string $to, Collection $rows): array
    {
        $types = $rows->groupBy('type');
        $income = $types->get('income', collect());
        $expense = $types->get('expense', collect());
        $assets = $types->get('asset', collect());
        $liabilities = $types->get('liability', collect());
        $equity = $types->get('equity', collect());

        $incomeTotal = -$income->sum('activity');
        $expenseTotal = $expense->sum('activity');
        $assetTotal = $assets->sum('balance');
        $liabilityTotal = -$liabilities->sum('balance');
        $capital = -$equity->sum('balance');
        $earnings = -$income->sum('balance') - $expense->sum('balance');

        return [
            'filename' => 'Laporan-Tahunan-'.$year,
            'title' => 'Laporan Tahunan '.$year,
            'scope' => 'annual',
            'period' => self::date($from).' – '.self::date($to),
            'note' => 'Laporan pengurusan berdasarkan catatan jurnal.',
            'sections' => [
                [
                    'title' => 'Penyata Pendapatan',
                    'rows' => [
                        ['Jumlah Pendapatan', self::money($incomeTotal), true],
                        ...self::accountRows($income, 'activity', -1),
                        ['Jumlah Perbelanjaan', self::money($expenseTotal), true],
                        ...self::accountRows($expense, 'activity'),
                        ['Lebihan / (Kurangan) Bersih', self::money($incomeTotal - $expenseTotal), true],
                    ],
                ],
                [
                    'title' => 'Penyata Kedudukan Kewangan',
                    'rows' => [
                        ['Jumlah Aset', self::money($assetTotal), true],
                        ...self::accountRows($assets, 'balance'),
                        ['Jumlah Liabiliti', self::money($liabilityTotal), true],
                        ...self::accountRows($liabilities, 'balance', -1),
                        ['Modal', self::money($capital), true],
                        ...self::accountRows($equity, 'balance', -1),
                        ['Pendapatan Terkumpul', self::money($earnings)],
                        ['Jumlah Liabiliti dan Ekuiti', self::money($liabilityTotal + $capital + $earnings), true],
                    ],
                ],
            ],
        ];
    }

    private static function accountRows(Collection $rows, string $field, int $sign = 1): array
    {
        return $rows->filter(fn ($row) => (int) $row->{$field} !== 0)
            ->map(fn ($row) => [$row->name, self::money($sign * $row->{$field})])->values()->all();
    }

    private static function money(int $sen): string
    {
        return Money::decimal($sen, true);
    }

    private static function date(string $day): string
    {
        return CarbonImmutable::parse($day)->format('d/m/Y');
    }
}
