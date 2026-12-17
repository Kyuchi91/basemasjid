<?php

namespace App\Http\Controllers;

use App\Domain\Books;
use App\Domain\Money;
use App\Domain\QuickSales;
use App\Domain\TreasuryCategories;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class WorkspaceController
{
    private const COMPANY = ['name', 'tag', 'reg', 'tin', 'sst', 'web', 'addr', 'phone', 'email', 'bank', 'acc', 'accn'];
    private const AVATARS = ['avatar-emma', 'avatar-liam', 'avatar-sophia', 'avatar-noah', 'cat', 'bonsai'];

    public function __construct(private readonly Books $books, private readonly QuickSales $quickSales) {}

    public function show(): View
    {
        return view('workspace.dashboard');
    }

    public function data(): JsonResponse
    {
        if (! Schema::hasTable('customer_receipts') || ! Schema::hasTable('workspace_commitments') || ! Schema::hasColumn('invoice_lines', 'product_name')
            || ! Schema::hasColumn('documents', 'customer_phone') || ! Schema::hasColumn('workspace_quotes', 'customer_phone')
            || ! Schema::hasColumn('workspace_products', 'track_stock')
            || ! Schema::hasColumn('workspace_products', 'pos_variable_price')
            || ! Schema::hasColumn('customer_receipts', 'queue_number')
            || ! Schema::hasTable('document_treasury_categories') || ! Schema::hasTable('treasury_history')) {
            return response()->json(['code' => 'WORKSPACE_MIGRATION_PENDING'], 503);
        }

        $invoices = DB::table('documents')->where('kind', 'invoice')->orderByDesc('id')->get();
        $lines = DB::table('invoice_lines')->orderBy('id')->get()->groupBy('document_id');
        $receiptsQuery = DB::table('customer_receipts as receipt')->join('documents as doc', 'doc.id', '=', 'receipt.document_id');
        $receiptRows = TreasuryCategories::withDocument($receiptsQuery, 'doc')
            ->select('receipt.*', 'doc.party', 'doc.kind', 'doc.paid_account', 'doc.notes', 'treasury_category.name as category_name')
            ->orderByDesc('receipt.id')->get();
        $bankAccounts = Books::bankAccounts()->orderBy('code')->get(['code', 'name']);
        $bankNames = $bankAccounts->pluck('name', 'code');
        $byDocument = $receiptRows->keyBy('document_id');
        $receipts = $receiptRows->map(fn ($row) => [
            'id' => (int) $row->id, 'number' => Books::receiptNumber($row->id),
            'editable_id' => $row->kind === 'receipt' ? (int) $row->document_id : null,
            'document' => match ($row->kind) {
                'sale' => Books::saleNumber($row->document_id),
                'invoice' => Books::invoiceNumber($row->document_id),
                default => null,
            },
            'day' => $row->received_on, 'customer' => $row->party, 'amount' => $row->amount / 100,
            'method' => Books::PAYMENT_METHODS[$row->method], 'reference' => $row->reference,
            'account' => $row->paid_account === Books::CASH ? null : $bankNames->get($row->paid_account),
            'notes' => $row->notes,
            'category' => $row->category_name,
            'purpose' => $row->kind === 'receipt' ? $lines->get($row->document_id)?->first()?->description : null,
            'queue_number' => $row->queue_number === null ? null : (int) $row->queue_number,
            'url' => route('receipts.show', $row->id),
        ]);
        $sales = DB::table('documents')->where('kind', 'sale')->orderByDesc('id')->get();
        $orders = $invoices->concat($sales)->map(fn ($doc) => $this->order($doc, $lines->get($doc->id, collect())->map(fn ($line) => [
            'name' => $line->product_name ?? $line->description,
            'description' => $line->product_name === null ? '' : $line->description,
            'quantity' => (int) $line->quantity, 'price' => $line->unit_price / 100,
        ])->all()));
        $quotes = DB::table('workspace_quotes as quote')->join('workspace_customers as customer', 'quote.customer_id', '=', 'customer.id')
            ->select('quote.*', 'customer.name')->orderByDesc('quote.id')->get();
        $invoiceNumbers = $quotes->whereNotNull('invoice_id')->keyBy('invoice_id');
        $orders = $orders->map(function (array $order) use ($invoiceNumbers, $byDocument) {
            $order['quote'] = $invoiceNumbers->get($order['id'])?->id;
            $receipt = $byDocument->get($order['id']);
            $order['receipt_url'] = $receipt ? route('receipts.show', $receipt->id) : null;
            $order['receipt_number'] = $receipt ? Books::receiptNumber($receipt->id) : null;
            return $order;
        })->concat($quotes->map(fn ($quote) => [
            'id' => (int) $quote->id, 'kind' => 'quotation', 'number' => $this->quoteNumber($quote->id),
            'party' => $quote->name, 'day' => $quote->issued_on, 'due' => $quote->due_on,
            'customer_phone' => $quote->customer_phone,
            'amount' => ($quote->subtotal + $quote->tax) / 100, 'tax' => $quote->tax / 100,
            'paid' => false, 'quote' => (int) $quote->id,
            'invoice_number' => $quote->invoice_id ? Books::invoiceNumber($quote->invoice_id) : null,
            'items' => array_map(fn ($line) => [
                'name' => $line['name'], 'description' => $this->quoteDescription($line),
                'quantity' => $line['quantity'], 'price' => $line['price'] / 100,
            ], $this->decode($quote->items)),
        ]))->sortByDesc('day')->values();
        $customers = DB::table('workspace_customers')->orderByDesc('id')->get()
            ->map(function ($customer) use ($invoices) {
                $sales = $invoices->filter(fn ($doc) => Str::lower($doc->party) === $customer->lookup);
                return ['id' => (int) $customer->id, 'name' => $customer->name, 'email' => $customer->email,
                    'count' => $sales->count(), 'spent' => $sales->whereNotNull('paid_on')->sum('amount') / 100,
                    'phone' => $customer->phone, 'address' => $customer->address, 'brn' => $customer->brn,
                    'tin' => $customer->tin, 'avatar' => $customer->avatar];
            });
        // Include customers from invoices issued before the workspace existed.
        $known = $customers->map(fn ($customer) => Str::lower($customer['name']))->all();
        foreach ($invoices->groupBy(fn ($doc) => Str::lower($doc->party)) as $name => $sales) {
            if (! in_array($name, $known, true)) {
                $customers->push(['id' => null, 'name' => $sales->first()->party, 'count' => $sales->count(),
                    'spent' => $sales->whereNotNull('paid_on')->sum('amount') / 100]);
            }
        }
        $purchases = DB::table('documents as doc')->leftJoin('workspace_purchases as details', 'doc.id', '=', 'details.document_id')
            ->where('doc.kind', 'supplier')->select('doc.*', 'details.category', 'details.items')->orderByDesc('doc.id')->get()
            ->map(fn ($doc) => [
                'id' => (int) $doc->id, 'supplier' => $doc->party, 'reference' => $doc->reference,
                'items' => $this->decode($doc->items), 'category' => $doc->category ?? 'Other', 'day' => $doc->issued_on,
                'amount' => $doc->amount / 100, 'paid' => $doc->paid_on !== null,
                'voucher_url' => $doc->paid_on ? route('vouchers.show', $doc->id) : null,
            ]);
        $products = DB::table('workspace_products')->orderByDesc('id')->get()->map(fn ($product) => [
            'id' => (int) $product->id, 'name' => $product->name, 'price' => $product->price / 100,
            'stock' => (int) $product->stock, 'track_stock' => (bool) $product->track_stock,
            'pos_variable_price' => (bool) $product->pos_variable_price, 'image' => $product->image, 'description' => $product->description,
        ]);
        $staff = DB::table('workspace_staff')->orderBy('id')->get()->map(fn ($row) => [
            'id' => (int) $row->id, 'name' => $row->name, 'role' => $row->position, 'kind' => $row->pay_type,
            'rate' => $row->rate / 100, 'contributions' => (bool) $row->contributions,
            'start' => $row->started_on, 'end' => $row->ended_on,
        ]);
        $days = DB::table('workspace_days')->orderByDesc('day')->get()->map(fn ($row) => [
            'id' => (int) $row->id, 'staff' => (int) $row->staff_id, 'day' => $row->day, 'amount' => $row->amount / 100,
        ]);
        $chart = DB::table('journal_lines as line')
            ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
            ->join('accounts as account', 'account.code', '=', 'line.account_code')
            ->whereIn('account.type', ['income', 'expense'])->where('entry.posted_on', '>=', today()->subYear()->startOfMonth()->toDateString())
            ->groupBy('entry.posted_on')->orderBy('entry.posted_on')->select('entry.posted_on as day')
            ->selectRaw("SUM(CASE WHEN account.type = 'income' THEN line.credit - line.debit ELSE 0 END) AS revenue")
            ->selectRaw("SUM(CASE WHEN account.type = 'expense' THEN line.debit - line.credit ELSE 0 END) AS expense")->get();
        $categories = DB::table('workspace_purchase_categories')->orderBy('lookup')->pluck('name');
        $outstanding = $purchases->where('paid', false)->groupBy(fn ($purchase) => Str::lower($purchase['supplier']));
        $suppliers = DB::table('workspace_suppliers')->orderBy('lookup')->get()->map(fn ($supplier) => [
            'name' => $supplier->name, 'phone' => $supplier->phone, 'email' => $supplier->email,
            'outstanding' => $outstanding->get($supplier->lookup, collect())->sum('amount'),
        ]);
        $commitments = DB::table('workspace_commitments')->where('active', true)->orderBy('next_due')->get()
            ->map(fn ($row) => ['id' => (int) $row->id, 'supplier' => $row->supplier, 'amount' => $row->amount / 100,
                'frequency' => $row->frequency, 'next_due' => $row->next_due]);
        $settings = $this->settings();
        $purchaseDetails = $purchases->keyBy('id');
        $expenseRows = TreasuryCategories::withDocument($this->books->paidExpenses(), 'documents')
            ->orderByDesc('paid_on')->orderByDesc('documents.id')->get(['documents.*', 'treasury_category.name as category_name']);
        $expenses = $expenseRows->map(function ($doc) use ($lines, $purchaseDetails, $bankNames) {
            $cash = $doc->paid_account === Books::CASH;
            $purpose = $doc->kind === 'supplier'
                ? implode(', ', $purchaseDetails->get($doc->id)['items'] ?? [])
                : $lines->get($doc->id)?->first()?->description;
            return ['number' => Books::voucherNumber($doc->id), 'reference' => $doc->payment_reference ?: $doc->reference,
                'editable_id' => in_array($doc->kind, Books::TREASURY_KINDS, true) ? (int) $doc->id : null,
                'party' => $doc->party, 'purpose' => $purpose, 'category' => $doc->category_name,
                'day' => $doc->paid_on, 'amount' => $doc->amount / 100,
                'method' => Books::EXPENSE_PAYMENT_METHODS[$doc->payment_method]
                    ?? Books::PAYMENT_METHODS[$doc->payment_method] ?? ($cash ? 'Cash' : 'Bank transfer'),
                'account' => $cash ? null : $bankNames->get($doc->paid_account),
                'url' => route('vouchers.show', $doc->id)];
        });
        $vouchers = $expenses;
        $treasuryAccounts = DB::table('accounts')->whereIn('type', ['income', 'expense'])->orderBy('code')->get(['code', 'name', 'type']);
        $treasuryCategories = TreasuryCategories::query()->orderBy('treasury_categories.name')->get([
            'treasury_categories.id', 'treasury_categories.name', 'treasury_categories.account_code', 'accounts.type',
        ]);
        $fridayCollectionAccount = $this->books->fridayCollectionAccount();
        $first = min(array_filter([today()->toDateString(), DB::table('journals')->min('posted_on'), DB::table('workspace_staff')->min('started_on')]));
        return response()->json(compact('customers', 'orders', 'receipts', 'products', 'purchases', 'commitments', 'categories', 'suppliers', 'staff', 'days', 'chart', 'settings', 'first')
            + compact('expenses', 'vouchers', 'treasuryAccounts', 'treasuryCategories', 'fridayCollectionAccount', 'bankAccounts') + ['today' => today()->toDateString()]);
    }

    public function report(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d'],
        ]);
        return response()->json($this->books->reports($data['from'], $data['to']));
    }

    public function write(Request $request, string $operation): JsonResponse
    {
        try {
            $result = match ($operation) {
                'customer' => $this->customer($request),
                'product' => $this->product($request),
                'quote' => $this->quote($request),
                'invoice' => $this->issue($request),
                'quick-sale' => $this->quickSale($request),
                'commitment-record' => $this->recordCommitment($request),
                'commitment-stop' => $this->stopCommitment($request),
                'purchase' => $this->purchase($request),
                'purchase-category' => $this->purchaseCategory($request),
                'supplier' => $this->supplier($request),
                'payment' => $this->payment($request),
                'employee' => $this->employee($request),
                'staff-update' => $this->staffUpdate($request),
                'day' => $this->workDay($request),
                'day-update' => $this->dayUpdate($request),
                'settings' => $this->saveSettings($request),
                'treasury-edit' => $this->editTreasuryDocument($request),
                'treasury-delete' => $this->deleteTreasuryDocument($request),
                'treasury-category' => $this->addTreasuryCategory($request),
                'receipt', 'voucher', 'expense' => $this->treasuryDocument($request, $operation),
                default => abort(404),
            };
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['record' => 'That record has already been saved. Refresh before trying again.']);
        }

        return response()->json($result);
    }

    private function addTreasuryCategory(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'name' => ['required', 'string', 'max:100'],
            'account_code' => ['required', 'string'],
        ]);
        $account = DB::table('accounts')->where('code', $data['account_code'])->where('type', $data['type']);
        if (! $account->exists() || $data['account_code'] === $this->books->fridayCollectionAccount()) {
            throw ValidationException::withMessages(['account_code' => 'Pilih akaun lejar yang sesuai. Akaun Kutipan Jumaat dikhaskan untuk kategori Kutipan Jumaat.']);
        }

        $name = Str::squish($data['name']);
        $lookup = TreasuryCategories::lookup($name);
        if ($lookup === '' || ! DB::table('treasury_categories')->insertOrIgnore([
            'name' => $name, 'lookup' => $lookup, 'account_code' => $data['account_code'],
        ])) {
            throw ValidationException::withMessages(['name' => 'Masukkan nama kategori yang belum digunakan untuk akaun lejar ini.']);
        }

        return ['saved' => true];
    }

    public function treasuryRecord(int $id): JsonResponse
    {
        return response()->json($this->books->treasuryRecord($id))->header('Cache-Control', 'private, no-store');
    }

    private function editTreasuryDocument(Request $request): array
    {
        $target = $this->treasuryChangeTarget($request);
        $record = $this->books->treasuryRecord($target['id']);
        $data = $this->treasuryInput($request, $record['income'] ? 'receipt' : 'expense', creating: false);
        $this->books->updateTreasuryDocument($target['id'], $target['version'], $request->user()->id, $data);

        return ['saved' => true];
    }

    private function deleteTreasuryDocument(Request $request): array
    {
        $target = $this->treasuryChangeTarget($request);
        $this->books->deleteTreasuryDocument($target['id'], $target['version'], $request->user()->id);

        return ['deleted' => true];
    }

    private function treasuryChangeTarget(Request $request): array
    {
        return $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
        ]);
    }

    private function treasuryDocument(Request $request, string $operation): array
    {
        $income = $operation === 'receipt';
        $data = $this->treasuryInput($request, $operation);
        $data['method'] ??= 'cash';
        $kind = $income ? 'receipt' : ($data['method'] === 'cash' ? 'voucher' : 'expense');
        $document = $this->books->treasuryDocument($kind, $data);

        return $document + ($income
            ? ['url' => route('receipts.show', $document['id']), 'number' => Books::receiptNumber($document['id'])]
            : ['url' => route('vouchers.show', $document['id']), 'number' => Books::voucherNumber($document['id'])]);
    }

    private function treasuryInput(Request $request, string $operation, bool $creating = true): array
    {
        $income = $operation === 'receipt';
        return $request->validate([
            'request_id' => $creating ? ['required', 'uuid'] : ['exclude'],
            'party' => ['required', 'string', 'max:160'],
            'purpose' => ['required_without:category_id', 'nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1200'],
            'day' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => $this->moneyRules(),
            'category' => ['required_without:category_id', 'prohibits:category_id', 'nullable', 'string',
                Rule::exists('accounts', 'code')->where('type', $income ? 'income' : 'expense')],
            'category_id' => ['required_without:category', 'nullable', 'integer', 'min:1'],
            'method' => match ($operation) {
                'voucher' => ['exclude'],
                'expense' => ['required', Rule::in(array_keys(Books::EXPENSE_PAYMENT_METHODS))],
                default => ['required', Rule::in(array_keys(Books::PAYMENT_METHODS))],
            },
            'payment_reference' => ['required_if:method,cheque', 'nullable', 'string', 'max:120'],
            'account' => $operation === 'voucher' ? ['exclude'] : [
                'required_if:method,cheque', 'nullable', Rule::in(Books::cashAccounts()->pluck('code')->all()),
            ],
        ], [
            'payment_reference.required_if' => 'Masukkan nombor cek.',
            'account.required_if' => 'Pilih akaun bank untuk bayaran cek.',
        ]);
    }

    private function customer(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'address' => ['nullable', 'string', 'max:400'],
            'brn' => ['nullable', 'string', 'max:100'], 'tin' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', Rule::in(self::AVATARS)],
        ]);
        $data['lookup'] = Str::lower($data['name']);
        $data['avatar'] = $data['avatar'] ?? '';
        return ['id' => DB::table('workspace_customers')->insertGetId($data)];
    }

    private function product(Request $request): array
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:workspace_products,id'],
            'name' => ['required', 'string', 'max:160'], 'price' => $this->moneyRules(),
            'stock' => ['required', 'integer', 'between:0,1000000'], 'track_stock' => ['sometimes', 'boolean'],
            'pos_variable_price' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:400'],
            'image' => $this->imageRules(),
        ]);
        $data['price'] = Money::sen($data['price']);
        $id = $data['id'] ?? null;
        unset($data['id']);
        if ($id) {
            DB::table('workspace_products')->where('id', $id)->update($data);
            return ['id' => (int) $id];
        }
        return ['id' => DB::table('workspace_products')->insertGetId($data)];
    }

    private function quote(Request $request): array
    {
        $data = $request->validate([
            'customer' => ['required', 'string', 'max:160'], 'request_id' => ['required', 'uuid'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.id' => ['nullable', 'integer', 'exists:workspace_products,id'],
            'items.*.name' => ['nullable', 'string', 'max:160'],
            'items.*.description' => ['required_without_all:items.*.id,items.*.name', 'nullable', 'string', 'max:160'],
            'items.*.quantity' => ['required', 'integer', 'between:1,10000'],
            'items.*.price' => ['required_without:items.*.id', 'nullable', 'string', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
        ]);
        return DB::transaction(function () use ($data) {
            $lookup = Str::lower($data['customer']);
            DB::table('workspace_customers')->insertOrIgnore(['name' => $data['customer'], 'lookup' => $lookup]);
            $existing = DB::table('workspace_quotes')->where('request_id', $data['request_id'])->value('id');
            if ($existing) {
                return ['number' => $this->quoteNumber($existing)];
            }
            $ids = array_column($data['items'], 'id');
            $products = DB::table('workspace_products')->whereIn('id', $ids)->get()->keyBy('id');
            $items = array_map(function ($item) use ($products) {
                $product = $products->get($item['id'] ?? null);
                if (isset($item['id']) && ! $product) {
                    throw ValidationException::withMessages(['items' => 'A selected product is no longer available.']);
                }
                return ['id' => $product?->id, 'name' => $product?->name ?? $item['name'] ?? $item['description'],
                    'line_description' => $product || isset($item['name']) ? ($item['description'] ?? '') : '',
                    'price' => isset($item['price']) ? Money::sen($item['price']) : (int) $product->price, 'quantity' => (int) $item['quantity']];
            }, $data['items']);
            $subtotal = array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $items));
            $template = $this->settings()['tpl']['q'] ?? [];
            $this->validateTotal($subtotal);
            $tax = $this->tax($subtotal, $template);
            $this->validateTotal($subtotal + $tax);
            $id = DB::table('workspace_quotes')->insertGetId([
                'customer_id' => DB::table('workspace_customers')->where('lookup', $lookup)->value('id'),
                'customer_phone' => array_key_exists('customer_phone', $data) ? ($data['customer_phone'] ?? '') : null,
                'request_id' => $data['request_id'], 'issued_on' => today()->toDateString(),
                'due_on' => today()->addDays((int) ($template['days'] ?? 14))->toDateString(),
                'subtotal' => $subtotal, 'tax' => $tax, 'items' => json_encode($items, JSON_THROW_ON_ERROR),
            ]);
            return ['number' => $this->quoteNumber($id)];
        });
    }

    private function issue(Request $request): array
    {
        $data = $request->validate([
            'id' => ['required', 'integer'], 'customer_phone' => ['nullable', 'string', 'max:40'],
            ...Books::discountRules(),
        ]);
        return DB::transaction(function () use ($data) {
            // Acquire the write lock before reading the quote on SQLite.
            DB::table('workspace_quotes')->where('id', $data['id'])->update(['id' => DB::raw('id')]);
            $quote = DB::table('workspace_quotes')->where('id', $data['id'])->first();
            abort_unless($quote, 404);
            if ($quote->invoice_id) {
                return ['number' => Books::invoiceNumber($quote->invoice_id)];
            }
            $items = $this->decode($quote->items);
            $template = $this->settings()['tpl']['i'] ?? [];

            $invoice = $this->books->invoice([
                'request_id' => (string) Str::uuid(), 'customer' => DB::table('workspace_customers')->where('id', $quote->customer_id)->value('name'),
                'customer_phone' => array_key_exists('customer_phone', $data) ? ($data['customer_phone'] ?? '') : $quote->customer_phone,
                'issued_on' => today()->toDateString(), 'due_on' => today()->addDays((int) ($template['days'] ?? 7))->toDateString(),
                'tax_basis' => Money::sen((string) ($template['sst'] ?? 0)),
                'discount_type' => $data['discount_type'] ?? null, 'discount_value' => $data['discount_value'] ?? null,
                'items' => array_map(fn ($item) => [
                    'product_id' => $item['id'] ?? null, 'name' => $item['name'], 'description' => $this->quoteDescription($item),
                    'quantity' => $item['quantity'], 'price' => Money::decimal($item['price']),
                ], $items),
            ]);
            DB::table('workspace_quotes')->where('id', $quote->id)->update(['invoice_id' => $invoice]);
            return ['number' => Books::invoiceNumber($invoice)];
        });
    }

    private function purchase(Request $request): array
    {
        $data = $request->validate([
            'supplier' => ['required', 'string', 'max:160'], 'reference' => ['nullable', 'string', 'max:120'],
            'amount' => $this->moneyRules(), 'request_id' => ['required', 'uuid'],
            'category' => ['nullable', 'string', 'max:40', 'exists:workspace_purchase_categories,name'], 'items' => ['nullable', 'array', 'max:30'],
            'items.*' => ['required', 'string', 'max:160'],
            'frequency' => ['nullable', Rule::in(['weekly', 'monthly', 'yearly'])],
            'next_due' => ['required_with:frequency', 'nullable', 'date_format:Y-m-d', 'after:today'],
        ]);
        return DB::transaction(function () use ($data) {
            $id = $this->books->supplier($data);
            $category = $data['category'] ?? 'Other';
            $items = json_encode($data['items'] ?? [], JSON_THROW_ON_ERROR);
            DB::table('workspace_purchases')->insert(['document_id' => $id, 'category' => $category, 'items' => $items]);
            if (! empty($data['frequency'])) {
                DB::table('workspace_commitments')->insert([
                    'source_id' => $id, 'supplier' => $data['supplier'], 'reference' => $data['reference'] ?? null,
                    'category' => $category, 'items' => $items, 'amount' => Money::sen($data['amount']),
                    'frequency' => $data['frequency'], 'next_due' => $data['next_due'],
                    'anchor_day' => (int) substr($data['next_due'], -2),
                ]);
            }
            return ['id' => $id];
        });
    }

    private function quickSale(Request $request): array
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'], 'customer' => ['nullable', 'string', 'max:160'],
            'expected_total' => ['sometimes', 'integer', 'between:1,9999999999'],
            'use_queue' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:workspace_products,id'],
            'items.*.unit_price' => ['nullable', 'integer', 'between:1,9999999999'],
            'items.*.name' => ['nullable', 'string', 'max:160'],
            'items.*.price' => ['nullable', 'string', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
            'items.*.quantity' => ['required', 'integer', 'between:1,10000'],
            ...Books::paymentRules(),
        ]);
        $sale = $this->quickSales->record($data, $this->settings()['quick_sale_custom'] ?? false);
        return ['number' => Books::saleNumber($sale['document_id']), 'receipt_number' => Books::receiptNumber($sale['receipt_id']),
            'receipt_url' => route('receipts.show', $sale['receipt_id'])];
    }

    private function recordCommitment(Request $request): array
    {
        $data = $request->validate([
            'id' => ['required', 'integer'], 'due' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        return DB::transaction(function () use ($data) {
            $query = DB::table('workspace_commitments')->where('id', $data['id'])->where('active', true)
                ->where('next_due', $data['due']);
            $claimed = $query->update(['id' => DB::raw('id')]);
            if (! $claimed) {
                throw ValidationException::withMessages(['due' => 'This occurrence is no longer due. Refresh the purchase list.']);
            }
            $row = $query->first();
            $id = $this->books->supplier([
                'supplier' => $row->supplier, 'reference' => $row->reference, 'issued_on' => $data['due'],
                'amount' => Money::decimal($row->amount), 'request_id' => (string) Str::uuid(),
            ]);
            DB::table('workspace_purchases')->insert([
                'document_id' => $id, 'category' => $row->category, 'items' => $row->items,
            ]);
            $date = Carbon::parse($row->next_due);
            $next = match ($row->frequency) {
                'weekly' => $date->addWeek(),
                'monthly' => $date->addMonthNoOverflow(),
                'yearly' => $date->addYearNoOverflow(),
            };
            if ($row->frequency !== 'weekly') {
                $next->day(min($row->anchor_day, $next->daysInMonth));
            }
            $query->update(['next_due' => $next->toDateString()]);
            return ['id' => $id];
        });
    }

    private function stopCommitment(Request $request): array
    {
        $data = $request->validate(['id' => ['required', 'integer']]);
        DB::table('workspace_commitments')->where('id', $data['id'])->update(['active' => false]);
        return ['saved' => true];
    }

    private function purchaseCategory(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:40']]);
        $lookup = Str::lower($data['name']);
        DB::table('workspace_purchase_categories')->insertOrIgnore(['name' => $data['name'], 'lookup' => $lookup]);
        return ['name' => DB::table('workspace_purchase_categories')->where('lookup', $lookup)->value('name')];
    }

    private function supplier(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
        $lookup = Str::lower($data['name']);
        $contact = array_filter(['phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null]);
        if ($contact) {
            DB::table('workspace_suppliers')->upsert($data + ['lookup' => $lookup], ['lookup'], array_keys($contact));
        } else {
            DB::table('workspace_suppliers')->insertOrIgnore(['name' => $data['name'], 'lookup' => $lookup]);
        }
        return ['name' => DB::table('workspace_suppliers')->where('lookup', $lookup)->value('name')];
    }

    private function payment(Request $request): array
    {
        $data = $request->validate([
            'id' => ['required', 'integer'], 'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            ...Books::paymentRules(),
        ]);
        $posted = $this->books->settle($data['id'], $data);
        $receipt = DB::table('customer_receipts')->where('document_id', $data['id'])->value('id');
        return ['posted' => $posted, 'receipt_url' => $receipt ? route('receipts.show', $receipt) : null];
    }

    private function employee(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'position' => ['required', 'string', 'max:160'],
            'pay_type' => ['required', Rule::in(['M', 'D'])], 'rate' => $this->moneyRules(),
            'contributions' => ['required', 'boolean'], 'started_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $data['rate'] = Money::sen($data['rate']);
        return ['id' => DB::table('workspace_staff')->insertGetId($data)];
    }

    private function staffUpdate(Request $request): array
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:workspace_staff,id'], 'archive' => ['nullable', 'boolean'],
            'contributions' => [$request->boolean('archive') ? 'nullable' : 'required', 'boolean'],
        ]);
        $values = ($data['archive'] ?? false) ? ['ended_on' => today()->toDateString()] : ['contributions' => $data['contributions']];
        DB::table('workspace_staff')->where('id', $data['id'])->whereNull('ended_on')->update($values);
        return ['saved' => true];
    }

    private function workDay(Request $request): array
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:workspace_staff,id'],
            'day' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'amount' => $this->moneyRules(false),
        ]);
        return DB::transaction(function () use ($data) {
            $staff = DB::table('workspace_staff')->where('id', $data['staff_id']);
            $staff->update(['id' => DB::raw('id')]);
            $person = $staff->first();
            if ($person->pay_type !== 'D' || ($person->ended_on && $data['day'] > $person->ended_on)) {
                throw ValidationException::withMessages(['day' => 'Choose a day when this daily-wage employee was active.']);
            }
            if ($data['day'] < $person->started_on) {
                $staff->update(['started_on' => $data['day']]);
            }
            $data['amount'] = Money::sen($data['amount']);
            return ['id' => DB::table('workspace_days')->insertGetId($data)];
        });
    }

    private function dayUpdate(Request $request): array
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:workspace_days,id'], 'remove' => ['nullable', 'boolean'],
            'amount' => [$request->boolean('remove') ? 'nullable' : 'required', 'string', 'regex:'.Money::PATTERN],
        ]);
        $row = DB::table('workspace_days')->where('id', $data['id']);
        if ($data['remove'] ?? false) {
            $row->delete();
        } else {
            $row->update(['amount' => Money::sen($data['amount'])]);
        }
        return ['saved' => true];
    }

    private function saveSettings(Request $request): array
    {
        $rules = [
            'theme' => ['required', Rule::in(array_keys(config('app.themes')))],
            'lang' => ['required', Rule::in(['en', 'ms'])], 'logo' => $this->imageRules(),
            'payment_qr' => $this->documentImageRules('payment QR image'),
            'receipt_print_logo' => $this->documentImageRules('receipt print logo'),
            'quick_sale_custom' => ['sometimes', 'boolean'],
            'receipt_paper_width' => ['sometimes', Rule::in(['80', '58'])],
            'receipt_queue_enabled' => ['sometimes', 'boolean'],
            'budget' => $this->moneyRules(false), 'co' => ['required', 'array:'.implode(',', self::COMPANY)],
            'tpl' => ['required', 'array:q,i'], 'notify' => ['required', 'array:email,push'],
            'notify.email' => ['required', 'boolean'], 'notify.push' => ['required', 'boolean'],
        ];
        foreach (self::COMPANY as $key) {
            $rules['co.'.$key] = ['nullable', 'string', 'max:400'];
        }
        foreach (['q', 'i'] as $kind) {
            $prefix = 'tpl.'.$kind.'.';
            $rules['tpl.'.$kind] = ['required', 'array:style,accent,logo,bank,disc,myi,comp,days,sst,terms'];
            $rules[$prefix.'style'] = ['required', Rule::in(['band', 'line', 'banner'])];
            $rules[$prefix.'accent'] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'];
            $rules[$prefix.'days'] = ['required', 'integer', 'between:0,3650'];
            $rules[$prefix.'sst'] = ['required', 'numeric', 'decimal:0,2', 'between:0,100'];
            $rules[$prefix.'terms'] = ['nullable', 'string', 'max:1500'];
            foreach (['logo', 'bank', 'disc', 'myi', 'comp'] as $key) {
                $rules[$prefix.$key] = ['required', 'boolean'];
            }
        }
        $data = $request->validate($rules);
        $current = $this->settings();
        foreach (['payment_qr', 'receipt_print_logo'] as $key) {
            if (! array_key_exists($key, $data)) {
                $data[$key] = $current[$key] ?? null;
            }
        }
        $data['quick_sale_custom'] = (bool) ($data['quick_sale_custom'] ?? $current['quick_sale_custom'] ?? false);
        $data['receipt_paper_width'] = (string) ($data['receipt_paper_width'] ?? $current['receipt_paper_width'] ?? '80');
        $data['receipt_queue_enabled'] = (bool) ($data['receipt_queue_enabled'] ?? $current['receipt_queue_enabled'] ?? false);
        DB::table('settings')->upsert([
            ['key' => 'workspace', 'value' => json_encode($data, JSON_THROW_ON_ERROR)],
            ['key' => 'company', 'value' => $data['co']['name'] ?? config('app.name')],
            ['key' => 'theme', 'value' => $data['theme']],
        ], ['key'], ['value']);
        return ['saved' => true];
    }

    private function settings(): array
    {
        $rows = DB::table('settings')->pluck('value', 'key');
        return $this->decode($rows->get('workspace')) + [
            'co' => ['name' => $rows->get('company', config('app.name'))],
            'theme' => $rows->get('theme', 'sakura'),
        ];
    }

    private function order(object $doc, array $items): array
    {
        return ['id' => (int) $doc->id, 'kind' => $doc->kind, 'number' => $doc->kind === 'sale' ? Books::saleNumber($doc->id) : Books::invoiceNumber($doc->id),
            'party' => $doc->party, 'customer_phone' => $doc->customer_phone,
            'day' => $doc->issued_on, 'due' => $doc->due_on, 'amount' => $doc->amount / 100,
            'tax' => $doc->tax_amount / 100, 'discount' => $doc->discount_amount / 100, 'paid' => $doc->paid_on !== null, 'items' => $items];
    }

    private function quoteNumber(int $id): string
    {
        return 'QUO-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    private function quoteDescription(array $line): string
    {
        if (isset($line['line_description'])) {
            return $line['line_description'];
        }
        // Older quotes could store the product name twice.
        $description = $line['description'] ?? '';
        $prefix = $line['name'].' — ';
        if ($description === $line['name']) {
            return '';
        }
        return str_starts_with($description, $prefix) ? substr($description, strlen($prefix)) : $description;
    }

    private function decode(?string $value): array
    {
        return json_decode($value ?? '[]', true, 512, JSON_THROW_ON_ERROR) ?? [];
    }

    private function imageRules(): array
    {
        return ['nullable', 'string', 'max:350000', 'regex:/^data:image\/(?:png|jpeg);base64,[A-Za-z0-9+\/=]+$/D'];
    }

    private function documentImageRules(string $label): array
    {
        return ['bail', ...$this->imageRules(), function (string $attribute, string $value, \Closure $fail) use ($label) {
            $parts = explode(';base64,', $value, 2);
            $bytes = isset($parts[1]) ? base64_decode($parts[1], true) : false;
            $image = $bytes === false || strlen($bytes) > 256 * 1024 ? false : @getimagesizefromstring($bytes);
            if (! $image || 'data:'.$image['mime'] !== $parts[0] || $image[0] > 4096 || $image[1] > 4096) {
                $fail("Upload a valid PNG or JPEG {$label} up to 4096 pixels wide and tall.");
            }
        }];
    }

    private function moneyRules(bool $positive = true): array
    {
        $rules = ['required', 'string', 'regex:'.Money::PATTERN, 'numeric'];
        return $positive ? [...$rules, 'gt:0'] : $rules;
    }

    private function tax(int $subtotal, array $template): int
    {
        $basis = Money::sen((string) ($template['sst'] ?? 0));
        return intdiv($subtotal * $basis + 5000, 10000);
    }

    private function validateTotal(int $total): void
    {
        if ($total <= 0 || $total > 9_999_999_999) {
            throw ValidationException::withMessages(['items' => 'The total must be between RM0.01 and RM99,999,999.99.']);
        }
    }
}
