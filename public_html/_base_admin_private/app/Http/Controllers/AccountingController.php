<?php

namespace App\Http\Controllers;

use App\Domain\Books;
use App\Domain\GeminiConnection;
use App\Domain\Money;
use App\Domain\StatementPdf;
use App\Domain\TreasuryCategories;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AccountingController
{
    public function __construct(private readonly Books $books) {}

    private function page(string $view, array $data = []): View
    {
        $data['branding'] ??= $this->branding();

        return view($view, $data + [
            'themes' => config('app.themes'),
            'cashAccounts' => Books::cashAccounts()->orderBy('code')->pluck('name', 'code')->all(),
            'today' => today()->toDateString(),
        ]);
    }

    private function branding(): array
    {
        return DB::table('settings')->whereIn('key', ['company', 'theme', 'footer', 'workspace', 'statement_signatories'])
            ->pluck('value', 'key')->all() + [
                'company' => config('app.name'), 'theme' => 'sakura', 'footer' => '',
            ];
    }

    public function overview(): View
    {
        $documents = DB::table('documents');
        $accounts = $this->books->reports(null, today()->toDateString());
        return $this->page('overview', [
            'cash' => $accounts->whereIn('code', Books::cashAccounts()->pluck('code'))->sum('balance'),
            'receivable' => (clone $documents)->where('kind', 'invoice')->whereNull('paid_on')->sum('amount'),
            'payable' => (clone $documents)->where('kind', 'supplier')->whereNull('paid_on')->sum('amount'),
            'entries' => DB::table('journals')->latest('posted_on')->orderByDesc('id')->limit(6)->get(),
        ]);
    }

    public function invoices(): View
    {
        return $this->page('invoices', [
            'invoices' => DB::table('documents')->where('kind', 'invoice')->orderByDesc('id')->simplePaginate(25),
        ]);
    }

    public function invoice(int $id): View
    {
        $invoice = DB::table('documents')->where('id', $id)->where('kind', 'invoice')->first();
        abort_unless($invoice, 404);
        return $this->page('invoice', [
            'invoice' => $invoice,
            'customerPhone' => $invoice->customer_phone ?? DB::table('workspace_customers')->where('lookup', Str::lower($invoice->party))->value('phone'),
            'receipt' => DB::table('customer_receipts')->where('document_id', $id)->value('id'),
            'items' => DB::table('invoice_lines')->where('document_id', $id)->orderBy('id')->get(),
        ]);
    }

    public function receipt(int $id): View
    {
        $receipt = DB::table('customer_receipts as receipt')->join('documents as doc', 'doc.id', '=', 'receipt.document_id')
            ->select('receipt.*', 'doc.party', 'doc.kind', 'doc.paid_account', 'doc.notes', 'doc.discount_amount', 'doc.tax_amount')->where('receipt.id', $id)->first();
        abort_unless($receipt, 404);
        $items = DB::table('invoice_lines')->where('document_id', $receipt->document_id)->orderBy('id')->get();
        return $this->page('receipt', compact('receipt', 'items'));
    }

    public function voucher(int $id): View
    {
        $voucher = TreasuryCategories::withDocument($this->books->paidExpenses(), 'documents')
            ->leftJoin('accounts as paid_account', 'paid_account.code', '=', 'documents.paid_account')
            ->where('documents.id', $id)
            ->first(['documents.*', 'paid_account.name as bank_name', 'treasury_category.name as category_name']);
        abort_unless($voucher, 404);

        $details = $voucher->kind === 'supplier'
            ? json_decode(DB::table('workspace_purchases')->where('document_id', $id)->value('items') ?? '[]', true)
            : DB::table('invoice_lines')->where('document_id', $id)->orderBy('id')->pluck('description')->all();

        return $this->page('voucher', ['voucher' => $voucher, 'details' => $details ?: ['Bayaran pembekal']]);
    }

    public function issue(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'customer' => ['required', 'string', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_on'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['required', 'array:name,description,quantity,price,product_id'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:workspace_products,id'],
            ...Books::discountRules(),
            'items.*.name' => ['nullable', 'string', 'max:160'],
            'items.*.description' => ['required_without_all:items.*.product_id,items.*.name', 'nullable', 'string', 'max:160'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.price' => $this->moneyRules(),
        ]);
        if (array_key_exists('customer_phone', $data)) {
            $data['customer_phone'] ??= '';
        }
        foreach ($data['items'] as &$item) {
            if (isset($item['product_id'])) {
                unset($item['name']);
            }
        }
        unset($item);
        $created = true;
        try {
            $id = $this->books->invoice($data);
        } catch (UniqueConstraintViolationException $exception) {
            $id = $this->findDocument($data['request_id'], 'invoice') ?? throw $exception;
            $created = false;
        }
        if ($request->expectsJson()) {
            return response()->json(['number' => Books::invoiceNumber($id)], $created ? 201 : 200);
        }
        $message = $created ? 'Invoice issued.' : 'This form already issued an invoice.';
        return to_route('invoices.show', $id)->with('status', $message);
    }

    public function suppliers(): View
    {
        return $this->page('suppliers', [
            'balances' => DB::table('documents')->where('kind', 'supplier')->orderByDesc('id')->simplePaginate(25),
        ]);
    }

    public function owe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'supplier' => ['required', 'string', 'max:160'],
            'reference' => ['nullable', 'string', 'max:120'],
            'amount' => $this->moneyRules(),
        ]);
        try {
            $this->books->supplier($data);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $this->findDocument($data['request_id'], 'supplier')) {
                throw $exception;
            }
            return to_route('suppliers')->with('status', 'This form already recorded a supplier balance.');
        }
        return to_route('suppliers')->with('status', 'Supplier balance recorded.');
    }

    public function pay(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            ...Books::paymentRules(),
        ]);
        $posted = $this->books->settle($id, $data);
        $invoice = DB::table('documents')->where('id', $id)->value('kind') === 'invoice';
        $destination = $invoice ? to_route('invoices.show', $id) : to_route('suppliers');
        return $destination->with('status', $posted ? 'Full payment recorded.' : 'This balance was already paid.');
    }

    public function accounts(): View
    {
        return $this->page('accounts', [
            'accounts' => DB::table('accounts')->orderBy('code')->get(),
        ]);
    }

    public function bankAccounts(): View
    {
        return $this->page('bank-accounts', ['bankAccounts' => Books::bankAccounts()->orderBy('code')->get(['code', 'name'])]);
    }

    public function addBankAccount(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $code = 1101;
        while (! DB::table('accounts')->insertOrIgnore([
            'code' => (string) $code, 'name' => $data['name'], 'type' => 'asset', 'is_bank' => true,
        ])) {
            $code++;
        }

        return to_route('bank-accounts')->with('status', 'Akaun bank ditambah.');
    }

    public function renameBankAccount(Request $request, string $code): RedirectResponse
    {
        $account = Books::bankAccounts()->where('code', $code);
        abort_unless($account->exists(), 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $account->update($data);

        return to_route('bank-accounts')->with('status', 'Nama akaun bank dikemas kini.');
    }

    public function addAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{3,12}$/D', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(Books::TYPES)],
        ]);
        try {
            DB::table('accounts')->insert($data);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['code' => 'This account code is already in use.']);
        }
        return to_route('accounts')->with('status', 'Account added.');
    }

    public function journal(): View
    {
        $entries = DB::table('journals')->latest('posted_on')->orderByDesc('id')->simplePaginate(30);
        return $this->page('journal', [
            'entries' => $entries,
            'lines' => $this->books->journalRows()->whereIn('entry.id', $entries->pluck('id'))->get()->groupBy('id'),
            'categories' => DB::table('accounts')->whereIn('type', ['income', 'expense'])->orderBy('code')->get(),
            'journalAccounts' => DB::table('accounts')->whereNotIn('code', [Books::RECEIVABLE, Books::PAYABLE])->orderBy('code')->get(),
        ]);
    }

    public function movement(Request $request): RedirectResponse
    {
        $direction = $request->input('direction');
        $data = $request->validate([
            ...$this->entryRules(),
            'direction' => ['required', Rule::in(['in', 'out'])],
            'amount' => $this->moneyRules(),
            'account' => ['required', Rule::in(Books::cashAccounts()->pluck('code')->all())],
            'category' => ['required', 'string', Rule::exists('accounts', 'code')->where('type', $direction === 'in' ? 'income' : 'expense')],
        ]);
        $posted = $this->addJournalOnce($data, 'movement');
        return to_route('journal')->with('status', $posted ? 'Cash or bank transaction posted.' : 'This form already posted an entry.');
    }

    public function manual(Request $request): RedirectResponse
    {
        $rules = ['nullable', 'string', 'regex:'.Money::PATTERN];
        $data = $request->validate([
            ...$this->entryRules(),
            'lines' => ['required', 'array', 'min:2', 'max:20'],
            'lines.*' => ['array:code,debit,credit'],
            'lines.*.code' => ['required', 'string', 'exists:accounts,code', Rule::notIn([Books::RECEIVABLE, Books::PAYABLE])],
            'lines.*.debit' => $rules,
            'lines.*.credit' => $rules,
        ]);
        $posted = $this->addJournalOnce($data, 'manual');
        return to_route('journal')->with('status', $posted ? 'Journal entry posted.' : 'This form already posted an entry.');
    }

    public function reports(Request $request): View
    {
        $dates = Validator::make([
            'from' => $request->query('from'),
            'to' => $request->query('to') ?? today()->toDateString(),
        ], [
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d'],
        ])->validate();
        $from = $dates['from'];
        $to = $dates['to'];
        $rows = $this->books->reports($from, $to);
        return $this->page('reports', compact('from', 'to', 'rows'));
    }

    public function monthlyStatement(Request $request): View|JsonResponse
    {
        return $this->cashflowStatement($request);
    }

    public function incomeStatement(Request $request): View|JsonResponse
    {
        return $this->cashflowStatement($request, 'income');
    }

    public function expenseStatement(Request $request): View|JsonResponse
    {
        return $this->cashflowStatement($request, 'expense');
    }

    private function cashflowStatement(Request $request, ?string $scope = null): View|JsonResponse
    {
        $period = $this->statementMonth($request);
        $month = $period->format('Y-m');
        $from = $period->toDateString();
        $to = $period->endOfMonth()->toDateString();
        $statement = $this->books->monthlyStatement($from, $to);
        [$title, $filenamePrefix, $statementRoute, $direction] = match ($scope) {
            'income' => ['Penyata Pendapatan', 'Penyata-Pendapatan', 'reports.income-statement', 'received'],
            'expense' => ['Penyata Perbelanjaan', 'Penyata-Perbelanjaan', 'reports.expense-statement', 'paid'],
            default => ['Penyata Bulanan', 'Penyata-Bulanan', 'reports.monthly-statement', null],
        };
        if ($direction !== null) {
            $statement['entries'] = $statement['entries']->where($direction, '>', 0)->map(function (object $entry) use ($direction) {
                $entry->accounts = $entry->accounts->where($direction, '>', 0)->values();

                return $entry;
            })->values();
        }
        $filename = $filenamePrefix.'-'.$month;

        $data = compact('month', 'from', 'to', 'scope', 'title', 'filename', 'statementRoute') + $statement;

        return $this->statementPage($request, 'monthly-statement', $data, StatementPdf::cashflow($data));
    }

    public function transactions(Request $request): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            $query = $request->only(['month', 'page']);

            return redirect()->to(route('home').'#transactions'.($query ? '?'.http_build_query($query) : ''));
        }

        $period = $this->statementMonth($request);
        $month = $period->format('Y-m');
        $entries = $this->books->cashTransactions($period->toDateString(), $period->endOfMonth()->toDateString())
            ->simplePaginate(30);

        return response()->json([
            'month' => $month, 'page' => $entries->currentPage(), 'hasMore' => $entries->hasMorePages(),
            'rows' => $entries->getCollection()->map(fn (object $entry) => [
                'day' => $entry->posted_on, 'memo' => $entry->memo, 'category' => $entry->category_name,
                'editable_id' => in_array($entry->document_kind, Books::TREASURY_KINDS, true) ? (int) $entry->document_id : null,
                'account' => $entry->account_code === Books::CASH ? 'Tunai' : $entry->account_name,
                'method' => Books::activityMethod($entry),
                'cheque_number' => $entry->payment_method === 'cheque' ? $entry->payment_reference : null,
                'received' => (int) $entry->received, 'paid' => (int) $entry->paid,
            ]),
        ]);
    }

    public function fridayStatement(Request $request): View|JsonResponse
    {
        $period = $this->statementMonth($request);
        $month = $period->format('Y-m');
        $lastDay = $period->endOfMonth()->startOfDay();
        $daily = $this->books->fridayCollections($period->toDateString(), $lastDay->toDateString());
        $weeks = [];
        for ($start = $period; $start->lte($lastDay); $start = $end->addDay()) {
            $end = $start->endOfWeek(CarbonInterface::SUNDAY)->startOfDay()->min($lastDay);
            $from = $start->toDateString();
            $to = $end->toDateString();
            $amount = (int) $daily->whereBetween('posted_on', [$from, $to])->sum('amount');
            $weeks[] = compact('from', 'to', 'amount');
        }
        $total = (int) $daily->sum('amount');

        return $this->statementPage($request, 'friday-statement', compact('month', 'weeks', 'total'),
            StatementPdf::friday($month, $weeks, $total));
    }

    public function annualStatement(Request $request): JsonResponse
    {
        $year = $request->validate(['year' => ['required', 'string', 'regex:/\A(?!0000)[0-9]{4}\z/']])['year'];
        $from = $year.'-01-01';
        $to = $year.'-12-31';
        $pdf = StatementPdf::annual($year, $from, $to, $this->books->reports($from, $to));

        return $this->statementJson(StatementPdf::branded($pdf, $this->branding()));
    }

    private function statementPage(Request $request, string $view, array $data, array $pdf): View|JsonResponse
    {
        $branding = $this->branding();
        $statementPdf = StatementPdf::branded($pdf, $branding);

        return $request->expectsJson()
            ? $this->statementJson($statementPdf)
            : $this->page($view, $data + compact('branding', 'statementPdf'));
    }

    private function statementJson(array $pdf): JsonResponse
    {
        return response()->json($pdf)->header('Cache-Control', 'private, no-store');
    }

    private function statementMonth(Request $request): CarbonImmutable
    {
        $filter = Validator::make(['month' => $request->query('month', today()->format('Y-m'))], [
            'month' => ['required', 'date_format:Y-m'],
        ])->validate();

        return CarbonImmutable::createFromFormat('!Y-m', $filter['month'], config('app.timezone'));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['Journal ID', 'Date', 'Description', 'Account code', 'Account', 'Debit (MYR)', 'Credit (MYR)'], escape: '');
            foreach ($this->books->journalRows()->cursor() as $row) {
                fputcsv($stream, [$row->id, $row->posted_on, $this->csvText($row->memo), $row->code,
                    $this->csvText($row->name), Money::decimal($row->debit), Money::decimal($row->credit)], escape: '');
            }
            fclose($stream);
        }, 'journal.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings(): View
    {
        return $this->page('settings');
    }

    public function aiSettings(GeminiConnection $gemini): View
    {
        return $this->page('ai-settings', ['configured' => $gemini->configured()]);
    }

    public function saveAiSettings(Request $request, GeminiConnection $gemini): RedirectResponse
    {
        $data = $request->validate([
            'gemini_api_key' => ['required', 'string', 'max:512', 'regex:/\A[\x21-\x7E]+\z/'],
        ], ['gemini_api_key.*' => 'Masukkan kunci API Gemini yang sah.']);
        $gemini->save($data['gemini_api_key']);

        return to_route('settings.ai')->with('status', 'Kunci API Gemini disimpan.');
    }

    public function testAiSettings(GeminiConnection $gemini): RedirectResponse
    {
        [$connected, $message] = $gemini->test();

        return $connected
            ? to_route('settings.ai')->with('status', $message)
            : to_route('settings.ai')->withErrors(['gemini_api_key' => $message]);
    }

    public function clearAiSettings(GeminiConnection $gemini): RedirectResponse
    {
        $gemini->clear();

        return to_route('settings.ai')->with('status', 'Kunci API Gemini dibuang.');
    }

    public function statementSignatures(): View
    {
        return $this->page('statement-signatures');
    }

    public function saveStatementSignatures(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'treasurer_name' => ['nullable', 'string', 'max:100'],
            'treasurer_position' => ['nullable', 'string', 'max:100'],
            'chairperson_name' => ['nullable', 'string', 'max:100'],
            'chairperson_position' => ['nullable', 'string', 'max:100'],
        ]);
        DB::table('settings')->updateOrInsert(['key' => 'statement_signatories'], [
            'value' => json_encode($data, JSON_THROW_ON_ERROR),
        ]);

        return to_route('settings.statement-signatures')->with('status', 'Butiran tandatangan penyata disimpan.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:100'],
            'theme' => ['required', Rule::in(array_keys(config('app.themes')))],
            'footer' => ['nullable', 'string', 'max:300'],
        ]);
        DB::table('settings')->upsert([
            ['key' => 'company', 'value' => $data['company']],
            ['key' => 'theme', 'value' => $data['theme']],
            ['key' => 'footer', 'value' => $data['footer'] ?? ''],
        ], ['key'], ['value']);
        return to_route('settings')->with('status', 'Settings saved.');
    }

    private function findDocument(string $requestId, string $kind): ?int
    {
        return DB::table('documents')->where('request_id', $requestId)->where('kind', $kind)->value('id');
    }

    private function entryRules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'posted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'memo' => ['required', 'string', 'max:200'],
        ];
    }

    private function moneyRules(): array
    {
        return ['bail', 'required', 'string', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'];
    }

    private function addJournalOnce(array $data, string $event): bool
    {
        try {
            if ($event === 'movement') {
                $this->books->movement($data);
            } else {
                $this->books->manual($data);
            }
        } catch (UniqueConstraintViolationException $exception) {
            if (! DB::table('journals')->where('request_id', $data['request_id'])->where('event', $event)->exists()) {
                throw $exception;
            }
            return false;
        }
        return true;
    }

    private function csvText(string $value): string
    {
        return preg_match('/^(?:[\t\r\n]|\s*[=+@-])/', $value) ? "'".$value : $value;
    }
}
