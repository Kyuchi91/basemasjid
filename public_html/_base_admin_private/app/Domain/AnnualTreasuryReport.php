<?php

namespace App\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AnnualTreasuryReport
{
    private const MONTHS = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];

    public function __construct(private readonly Books $books) {}

    public function statement(string $year): array
    {
        return DB::transaction(function () use ($year) {
            $start = CarbonImmutable::parse($year.'-01-01');
            $from = $start->toDateString();
            $to = $start->endOfYear()->toDateString();
            $ledger = $this->books->reports($from, $to);
            $accounts = $this->accountBalances($ledger);
            $cashflow = $this->books->monthlyStatement($from, $to);
            $categories = $this->categoryTotals($cashflow['entries']);

            $received = array_sum(array_column($categories['income'], 'total'));
            $paid = array_sum(array_column($categories['expense'], 'total'));
            $opening = $accounts->sum('opening');
            $closing = $accounts->sum('closing');

            return StatementPdf::annual($year, $from, $to, $ledger) + [
                'year' => $year,
                'tables' => [
                    [
                        'group' => 'summary', 'title' => 'Ringkasan Aliran Tunai',
                        'headers' => ['Butiran', 'Amaun (RM)'],
                        'rows' => [
                            ['Baki awal tahun', self::money($opening)],
                            ['Jumlah penerimaan', self::money($received)],
                            ['Jumlah pembayaran', self::money($paid)],
                            ['Lebihan / (Kurangan) tunai', self::money($received - $paid)],
                        ],
                        'total' => ['Baki akhir tahun', self::money($closing)],
                        'note' => 'Penerimaan dan pembayaran merangkumi tunai dan bank. Pindahan antara akaun sendiri dikecualikan.',
                    ],
                    [
                        'group' => 'summary', 'title' => 'Baki Tunai dan Bank',
                        'headers' => ['Akaun', 'Baki awal (RM)', 'Baki akhir (RM)'],
                        'rows' => $accounts->map(fn (array $account) => [
                            $account['name'], self::money($account['opening']), self::money($account['closing']),
                        ])->all(),
                        'total' => ['Jumlah baki', self::money($opening), self::money($closing)],
                    ],
                    $this->categoryTable('income', 'Penyata Pendapatan Tahunan', $categories['income']),
                    $this->categoryTable('expense', 'Penyata Perbelanjaan Tahunan', $categories['expense']),
                    $this->fridayTable($start, $this->books->fridayCollections($from, $to)),
                ],
            ];
        });
    }

    private function accountBalances(Collection $ledger): Collection
    {
        $byCode = $ledger->keyBy('code');

        return Books::cashAccounts()->orderBy('code')->get()->map(function ($account) use ($byCode) {
            $ledgerAccount = $byCode->get($account->code);
            $closing = (int) ($ledgerAccount->balance ?? 0);

            return [
                'name' => $account->code === Books::CASH ? 'Tunai di tangan' : $account->name,
                'opening' => $closing - (int) ($ledgerAccount->activity ?? 0),
                'closing' => $closing,
            ];
        });
    }

    private function categoryTotals(Collection $entries): array
    {
        $groups = ['income' => [], 'expense' => []];
        foreach ($entries as $entry) {
            $net = $entry->received - $entry->paid;
            if ($net === 0) {
                continue;
            }

            $kind = $net > 0 ? 'income' : 'expense';
            $account = $entry->ledger_categories;
            $label = $entry->category_name ?: match ($entry->document_kind) {
                'supplier' => 'Bayaran Pembekal',
                'invoice' => 'Kutipan Invois',
                default => $account ?: 'Lain-lain',
            };
            $key = $label."\0".$account;
            $groups[$kind][$key] ??= ['name' => $label, 'account' => $account, 'months' => array_fill(0, 12, 0), 'total' => 0];
            $month = (int) substr($entry->posted_on, 5, 2) - 1;
            $groups[$kind][$key]['months'][$month] += abs($net);
            $groups[$kind][$key]['total'] += abs($net);
        }

        return $groups;
    }

    private function categoryTable(string $group, string $title, array $categories): array
    {
        $labels = array_count_values(array_column($categories, 'name'));
        $categories = collect($categories)->sortBy([['name', 'asc'], ['account', 'asc']])->values();
        $totals = array_fill(0, 12, 0);
        $rows = [];
        foreach ($categories as $category) {
            $name = $category['name'];
            if ($labels[$name] > 1 && $category['account'] !== '') {
                $name .= ' ('.$category['account'].')';
            }
            foreach ($category['months'] as $month => $amount) {
                $totals[$month] += $amount;
            }
            $rows[] = [$name, ...array_map(self::cell(...), $category['months']), self::money($category['total'])];
        }

        return [
            'group' => $group, 'title' => $title,
            'headers' => ['Kategori (RM)', ...self::MONTHS, 'Jumlah'],
            'rows' => $rows,
            'total' => ['Jumlah setahun', ...array_map(self::money(...), $totals), self::money(array_sum($totals))],
            'note' => 'Catatan tanpa kategori dipaparkan mengikut akaun lejar atau jenis bayaran.',
        ];
    }

    private function fridayTable(CarbonImmutable $start, Collection $daily): array
    {
        $months = [];
        $weekCount = 0;
        for ($index = 0; $index < 12; $index++) {
            $month = $start->addMonths($index);
            $weeks = array_column(Books::fridayWeeks($month, $daily), 'amount');
            $months[] = [$month->locale('ms')->translatedFormat('F'), $weeks];
            $weekCount = max($weekCount, count($weeks));
        }

        $totals = array_fill(0, $weekCount, 0);
        $rows = [];
        foreach ($months as [$name, $weeks]) {
            foreach ($weeks as $index => $amount) {
                $totals[$index] += $amount;
            }
            $cells = array_pad(array_map(self::cell(...), $weeks), $weekCount, '—');
            $rows[] = [$name, ...$cells, self::money(array_sum($weeks))];
        }

        return [
            'group' => 'friday', 'title' => 'Penyata Kutipan Jumaat Tahunan',
            'headers' => ['Bulan (RM)', ...array_map(fn (int $week) => 'Minggu '.$week, range(1, $weekCount)), 'Jumlah'],
            'rows' => $rows,
            'total' => ['Jumlah setahun', ...array_map(self::money(...), $totals), self::money(array_sum($totals))],
            'note' => 'Minggu Isnin hingga Ahad, mengikut tarikh catatan. Minggu separa dikira dalam bulan masing-masing.',
        ];
    }

    private static function cell(int $sen): string
    {
        return $sen === 0 ? '—' : self::money($sen);
    }

    private static function money(int $sen): string
    {
        return Money::decimal($sen, true);
    }
}
