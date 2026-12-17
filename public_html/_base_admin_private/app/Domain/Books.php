<?php

namespace App\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Books
{
    public function __construct(private readonly Journal $journal) {}

    public const CASH = '1000';
    public const BANK = '1100';
    public const RECEIVABLE = '1200';
    public const PAYABLE = '2000';
    public const SALES = '4000';
    public const PURCHASES = '5000';
    public const TREASURY_KINDS = ['receipt', 'voucher', 'expense'];
    public const TYPES = ['asset', 'liability', 'equity', 'income', 'expense'];

    public static function invoiceNumber(int $id): string
    {
        return 'INV-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public const PAYMENT_METHODS = ['cash' => 'Cash', 'bank' => 'Bank', 'qr' => 'QR Code'];
    public const EXPENSE_PAYMENT_METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];
    public const PAYMENT_LABELS = ['cash' => 'Tunai', 'bank' => 'Pindahan bank', 'qr' => 'Kod QR', 'cheque' => 'Cek'];

    public static function saleNumber(int $id): string
    {
        return 'SAL-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public static function receiptNumber(int $id): string
    {
        return 'RCT-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public static function voucherNumber(int $id): string
    {
        return 'VCR-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function paidExpenses(): \Illuminate\Database\Query\Builder
    {
        return DB::table('documents')->whereNotNull('paid_on')->whereIn('kind', ['voucher', 'supplier', 'expense']);
    }

    public function fridayCollectionAccount(): ?string
    {
        return DB::table('settings')->where('key', 'friday_collection_account')->value('value');
    }

    public static function bankAccounts(): Builder
    {
        return DB::table('accounts')->where('is_bank', true);
    }

    public static function cashAccounts(): Builder
    {
        return DB::table('accounts')->where(fn (Builder $query) => $query->where('code', self::CASH)->orWhere('is_bank', true));
    }

    public static function paymentRules(): array
    {
        return [
            'method' => ['required_without:account', 'nullable', Rule::in(array_keys(self::PAYMENT_METHODS))],
            'account' => ['required_without:method', 'nullable', Rule::in(self::cashAccounts()->pluck('code')->all())],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    public static function discountRules(): array
    {
        return [
            'discount_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'discount_value' => ['required_with:discount_type', 'nullable', 'string', 'regex:'.Money::PATTERN],
        ];
    }

    public function invoice(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $lines = $this->documentLines($data['items']);
            $subtotal = $this->subtotal($lines);
            $this->validateDocumentTotal($subtotal);
            $discount = $this->discount($subtotal, $data);
            $net = $subtotal - $discount;
            $tax = isset($data['tax_basis']) ? intdiv($net * $data['tax_basis'] + 5000, 10000) : ($data['tax_amount'] ?? 0);
            $amount = $net + $tax;
            $this->validateDocumentTotal($amount);
            $id = DB::table('documents')->insertGetId([
                'request_id' => $data['request_id'],
                'kind' => 'invoice',
                'party' => $data['customer'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'issued_on' => $data['issued_on'],
                'due_on' => $data['due_on'] ?? null,
                'amount' => $amount,
                'tax_amount' => $tax,
                'discount_amount' => $discount,
            ]);
            $this->deductStock($data['items']);
            $this->saveDocumentLines($id, $lines);
            $posting = $this->pair(self::RECEIVABLE, self::SALES, $net);
            if ($tax > 0) {
                $posting[0]['debit'] += $tax;
                $posting[] = ['account_code' => DB::table('settings')->where('key', 'workspace_sst_account')->value('value'), 'debit' => 0, 'credit' => $tax];
            }
            $this->journal->post($data['issued_on'], self::invoiceNumber($id).' · '.$data['customer'], $posting, 'issue', $id);
            return $id;
        });
    }

    public function quickSale(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $day = today()->toDateString();
            $lines = $this->documentLines($data['items']);
            $amount = $this->subtotal($lines);
            $this->validateDocumentTotal($amount);
            if (isset($data['expected_total']) && (int) $data['expected_total'] !== $amount) {
                throw ValidationException::withMessages(['expected_total' => 'Harga telah berubah. Semak jumlah baharu.']);
            }
            if (($data['method'] ?? null) === 'cash' && isset($data['cash_received']) && (int) $data['cash_received'] < $amount) {
                throw ValidationException::withMessages(['cash_received' => 'Tunai diterima kurang daripada jumlah jualan.']);
            }
            $payment = $this->paymentDetails($data);
            $id = DB::table('documents')->insertGetId([
                'request_id' => $data['request_id'], 'kind' => 'sale',
                'pos_user_id' => $data['pos_user_id'] ?? null,
                'party' => $data['customer'] ?? 'Walk-in sale', 'issued_on' => $day, 'amount' => $amount,
                'paid_on' => $day, ...$payment,
            ]);
            $this->deductStock($data['items']);
            $this->saveDocumentLines($id, $lines);
            $this->journal->post($day, self::saleNumber($id).' · Sale received',
                $this->pair($payment['paid_account'], self::SALES, $amount), 'sale', $id);
            $this->createReceipt($id, $day, $amount, $payment, ! empty($data['use_queue']));
            return $id;
        });
    }

    private function discount(int $subtotal, array $data): int
    {
        $type = $data['discount_type'] ?? null;
        if ($type === null) {
            return 0;
        }
        $value = Money::sen($data['discount_value']);
        if ($type === 'percent' && $value > 10_000) {
            throw ValidationException::withMessages(['discount_value' => 'The discount percentage cannot exceed 100%.']);
        }
        $discount = $type === 'percent' ? intdiv($subtotal * $value + 5000, 10000) : $value;
        if ($discount >= $subtotal) {
            throw ValidationException::withMessages(['discount_value' => 'The discount must be less than the invoice subtotal.']);
        }
        return $discount;
    }

    private function documentLines(array $items): array
    {
        $catalogIds = array_column(array_filter($items, fn ($item) => ! isset($item['name'])), 'product_id');
        $names = $catalogIds ? DB::table('workspace_products')->whereIn('id', $catalogIds)->pluck('name', 'id') : collect();
        return array_map(function (array $item) use ($names) {
            $name = $item['name'] ?? $names->get($item['product_id'] ?? null);
            return [
                'product_name' => $name,
                'description' => $item['description'] ?? '',
                'quantity' => (int) $item['quantity'],
                'unit_price' => Money::sen($item['price']),
            ];
        }, $items);
    }

    private function subtotal(array $lines): int
    {
        return array_sum(array_map(fn (array $line) => $line['quantity'] * $line['unit_price'], $lines));
    }

    private function validateDocumentTotal(int $amount): void
    {
        if ($amount <= 0 || $amount > 9_999_999_999) {
            throw ValidationException::withMessages(['amount' => 'The total must be between RM0.01 and RM99,999,999.99.']);
        }
    }

    private function saveDocumentLines(int $id, array $lines): void
    {
        if ($lines) {
            DB::table('invoice_lines')->insert(array_map(fn (array $line) => ['document_id' => $id] + $line, $lines));
        }
    }

    private function deductStock(array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $qty = (int) $item['quantity'];
            $product = DB::table('workspace_products')->where('id', $item['product_id']);
            $changed = (clone $product)->where('track_stock', true)
                ->where('stock', '>=', $qty)->decrement('stock', $qty);
            if (! $changed && ! $product->where('track_stock', false)->exists()) {
                throw ValidationException::withMessages(['items' => 'Insufficient stock for the selected product.']);
            }
        }
    }

    private function paymentDetails(array $data): array
    {
        $account = isset($data['account']) ? (string) $data['account'] : null;
        $method = $data['method'] ?? ($account === self::CASH ? 'cash' : 'bank');
        $account ??= $method === 'cash' ? self::CASH : self::BANK;
        if (($account === self::CASH) !== ($method === 'cash')) {
            throw ValidationException::withMessages(['account' => 'Pilih akaun yang sepadan dengan kaedah bayaran.']);
        }
        return [
            'paid_account' => $account,
            'payment_method' => $method,
            'payment_reference' => $data['payment_reference'] ?? null,
        ];
    }

    private function createReceipt(int $id, string $day, int $amount, array $payment, bool $useQueue = false): void
    {
        DB::table('customer_receipts')->insert([
            'document_id' => $id, 'received_on' => $day, 'amount' => $amount,
            'method' => $payment['payment_method'], 'reference' => $payment['payment_reference'],
            ...($useQueue ? ['queue_number' => ReceiptQueue::next($day)] : []),
        ]);
    }

    public function supplier(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $day = $data['issued_on'] ?? today()->toDateString();
            $amount = Money::sen($data['amount']);
            $id = DB::table('documents')->insertGetId([
                'request_id' => $data['request_id'],
                'kind' => 'supplier',
                'party' => $data['supplier'],
                'reference' => $data['reference'] ?? null,
                'issued_on' => $day,
                'amount' => $amount,
            ]);
            DB::table('workspace_suppliers')->insertOrIgnore([
                'name' => $data['supplier'], 'lookup' => Str::lower($data['supplier']),
            ]);
            $this->journal->post($day, 'Supplier balance #'.$id.' · '.$data['supplier'],
                $this->pair(self::PURCHASES, self::PAYABLE, $amount), 'issue', $id);
            return $id;
        });
    }

    public function settle(int $id, array $data): bool
    {
        return DB::transaction(function () use ($id, $data) {
            $payment = $this->paymentDetails($data);
            $changed = DB::table('documents')->where('id', $id)
                ->whereNull('paid_on')->where('issued_on', '<=', $data['paid_on'])
                ->update(['paid_on' => $data['paid_on'], ...$payment]);
            $doc = DB::table('documents')->where('id', $id)->first();
            abort_unless($doc, 404);
            if (! $changed) {
                if ($doc->paid_on !== null) {
                    return false;
                }
                throw ValidationException::withMessages(['paid_on' => 'Payment date cannot be before the recorded date.']);
            }
            $invoice = $doc->kind === 'invoice';
            $memo = $invoice ? self::invoiceNumber($id).' · Payment received' : 'Supplier balance #'.$id.' · Payment sent';
            $lines = $invoice
                ? $this->pair($payment['paid_account'], self::RECEIVABLE, (int) $doc->amount)
                : $this->pair(self::PAYABLE, $payment['paid_account'], (int) $doc->amount);
            $this->journal->post($data['paid_on'], $memo, $lines, 'payment', $id);
            if ($invoice) {
                $this->createReceipt($id, $data['paid_on'], (int) $doc->amount, $payment);
            }
            return true;
        });
    }

    public function movement(array $data): void
    {
        $amount = Money::sen($data['amount']);
        $in = $data['direction'] === 'in';
        $lines = $in
            ? $this->pair($data['account'], $data['category'], $amount)
            : $this->pair($data['category'], $data['account'], $amount);
        $this->journal->post(
            $data['posted_on'], $data['memo'], $lines, 'movement', requestId: $data['request_id']
        );
    }

    public function treasuryDocument(string $kind, array $data): array
    {
        return DB::transaction(function () use ($kind, $data) {
            if (DB::table('treasury_history')->where('request_id', $data['request_id'])->where('action', 'delete')->exists()) {
                throw ValidationException::withMessages(['request_id' => 'Transaksi ini sudah dipadam. Buka borang baharu.']);
            }

            $posting = $this->treasuryPosting($kind, $data);
            $created = DB::table('documents')->insertOrIgnore([
                'request_id' => $data['request_id'], 'kind' => $kind, ...$posting['document'],
            ]);
            $id = DB::table('documents')->where('request_id', $data['request_id'])->where('kind', $kind)->value('id');
            if ($id === null) {
                throw ValidationException::withMessages(['request_id' => 'That form was already used. Open a new form.']);
            }

            if ($created) {
                $document = $posting['document'];
                if ($kind === 'receipt') {
                    $this->createReceipt($id, $document['paid_on'], $document['amount'], $document);
                }
                $this->postTreasuryEntry($id, $kind, $posting);
            }

            return ['id' => $kind === 'receipt' ? $this->receiptId($id) : $id];
        }, 3);
    }

    public function treasuryRecord(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $snapshot = $this->treasurySnapshot($id);
            $document = $snapshot['document'];
            $receipt = $snapshot['receipt'];
            $account = collect($snapshot['ledgerLines'])->first(
                fn ($line) => $line->account_code !== $document->paid_account
            );

            return [
                'id' => $id, 'income' => $document->kind === 'receipt',
                'number' => $receipt ? self::receiptNumber($receipt->id) : self::voucherNumber($id),
                'party' => $document->party, 'day' => $document->paid_on,
                'amount' => Money::decimal($document->amount), 'purpose' => $snapshot['items'][0]->description,
                'category_id' => $snapshot['categoryId'], 'category' => $account?->account_code,
                'method' => $document->payment_method ?? ($document->paid_account === self::CASH ? 'cash' : 'bank'),
                'account' => $document->paid_account, 'payment_reference' => $document->payment_reference,
                'notes' => $document->notes, 'version' => $this->treasuryVersion($snapshot),
            ];
        });
    }

    public function updateTreasuryDocument(int $id, string $version, int $userId, array $data): void
    {
        DB::transaction(function () use ($id, $version, $userId, $data) {
            $snapshot = $this->treasurySnapshot($id);
            $this->archiveTreasuryChange($snapshot, $version, $userId, 'edit');

            $kind = $snapshot['document']->kind;
            $posting = $this->treasuryPosting($kind, $data);
            $document = $posting['document'];
            DB::table('documents')->where('id', $id)->update($document);
            if ($snapshot['receipt'] !== null) {
                DB::table('customer_receipts')->where('document_id', $id)->update([
                    'received_on' => $document['paid_on'], 'amount' => $document['amount'],
                    'method' => $document['payment_method'], 'reference' => $document['payment_reference'],
                ]);
            }

            $this->clearTreasuryDetails($id);
            $this->postTreasuryEntry($id, $kind, $posting, $snapshot['journal']->id);
        }, 3);
    }

    public function deleteTreasuryDocument(int $id, string $version, int $userId): void
    {
        DB::transaction(function () use ($id, $version, $userId) {
            if (DB::table('treasury_history')->where('document_id', $id)->where('action', 'delete')->exists()) {
                return;
            }

            $snapshot = $this->treasurySnapshot($id);
            $this->archiveTreasuryChange($snapshot, $version, $userId, 'delete');
            $this->clearTreasuryDetails($id);
            $journalId = $snapshot['journal']->id;
            DB::table('journal_lines')->where('journal_id', $journalId)->delete();
            DB::table('journals')->where('id', $journalId)->delete();
            DB::table('customer_receipts')->where('document_id', $id)->delete();
            DB::table('documents')->where('id', $id)->delete();
        }, 3);
    }

    private function treasurySnapshot(int $id): array
    {
        $document = DB::table('documents')->where('id', $id)->whereIn('kind', self::TREASURY_KINDS)
            ->whereNotNull('paid_on')->lockForUpdate()->first();
        abort_unless($document, 404);

        $journals = DB::table('journals')->where('document_id', $id)->orderBy('id')->get();
        $journal = $journals->first();
        $items = DB::table('invoice_lines')->where('document_id', $id)->orderBy('id')->get()->all();
        $receipt = DB::table('customer_receipts')->where('document_id', $id)->first();
        abort_unless($journals->count() === 1 && $journal->event === $document->kind
            && count($items) === 1 && (($receipt !== null) === ($document->kind === 'receipt')), 404);

        $ledgerLines = DB::table('journal_lines')->where('journal_id', $journal->id)->orderBy('id')->get()->all();
        $categoryId = DB::table('document_treasury_categories')->where('document_id', $id)->value('category_id');

        return compact('document', 'journal', 'items', 'receipt', 'ledgerLines', 'categoryId');
    }

    private function treasuryVersion(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    private function archiveTreasuryChange(array $snapshot, string $version, int $userId, string $action): void
    {
        if (! hash_equals($this->treasuryVersion($snapshot), $version)) {
            throw ValidationException::withMessages(['version' => 'Transaksi telah berubah. Tutup borang dan buka semula.']);
        }

        DB::table('treasury_history')->insert([
            'document_id' => $snapshot['document']->id, 'request_id' => $snapshot['document']->request_id,
            'user_id' => $userId, 'action' => $action,
            'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    private function treasuryPosting(string $kind, array $data): array
    {
        $income = $kind === 'receipt';
        $categoryId = $data['category_id'] ?? null;
        $category = null;
        if ($categoryId !== null) {
            $category = TreasuryCategories::query()->where('treasury_categories.id', $categoryId)
                ->where('accounts.type', $income ? 'income' : 'expense')
                ->first(['treasury_categories.name', 'treasury_categories.account_code']);
            if ($category === null) {
                throw ValidationException::withMessages(['category_id' => 'Pilih kategori yang sepadan dengan jenis transaksi.']);
            }
        }

        $ledgerAccount = $category->account_code ?? $data['category'];
        $purpose = $data['purpose'] ?? $category->name;
        $day = $data['day'];
        $amount = Money::sen($data['amount']);
        $payment = $this->paymentDetails($data);
        $document = ['party' => $data['party'], 'issued_on' => $day, 'paid_on' => $day,
            'amount' => $amount, 'notes' => $data['notes'] ?? null, ...$payment];
        $lines = $income
            ? $this->pair($payment['paid_account'], $ledgerAccount, $amount)
            : $this->pair($ledgerAccount, $payment['paid_account'], $amount);

        return compact('document', 'purpose', 'categoryId', 'lines');
    }

    private function postTreasuryEntry(int $id, string $kind, array $posting, ?int $journalId = null): void
    {
        if ($posting['categoryId'] !== null) {
            DB::table('document_treasury_categories')->insert(['document_id' => $id, 'category_id' => $posting['categoryId']]);
        }
        $this->saveDocumentLines($id, [[
            'description' => $posting['purpose'], 'quantity' => 1, 'unit_price' => $posting['document']['amount'],
        ]]);
        $number = $kind === 'receipt' ? self::receiptNumber($this->receiptId($id)) : self::voucherNumber($id);
        $memo = Str::substr($number.' · '.$posting['purpose'], 0, 255);
        $day = $posting['document']['paid_on'];
        if ($journalId === null) {
            $this->journal->post($day, $memo, $posting['lines'], $kind, $id);
        } else {
            $this->journal->replace($journalId, $day, $memo, $posting['lines']);
        }
    }

    private function clearTreasuryDetails(int $id): void
    {
        DB::table('document_treasury_categories')->where('document_id', $id)->delete();
        DB::table('invoice_lines')->where('document_id', $id)->delete();
    }

    private function receiptId(int $documentId): int
    {
        return DB::table('customer_receipts')->where('document_id', $documentId)->value('id');
    }

    public function manual(array $data): void
    {
        $lines = array_map(fn (array $line) => [
            'account_code' => $line['code'],
            'debit' => Money::sen($line['debit'] ?? '0'),
            'credit' => Money::sen($line['credit'] ?? '0'),
        ], $data['lines']);
        foreach ($lines as $line) {
            if (($line['debit'] > 0) === ($line['credit'] > 0)) {
                throw ValidationException::withMessages(['lines' => 'Enter a debit or a credit on each journal line.']);
            }
        }
        if (array_sum(array_column($lines, 'debit')) !== array_sum(array_column($lines, 'credit'))) {
            throw ValidationException::withMessages(['lines' => 'Total debits and credits must match.']);
        }
        $this->journal->post(
            $data['posted_on'], $data['memo'], $lines, 'manual', requestId: $data['request_id']
        );
    }

    private function pair(string $debit, string $credit, int $amount): array
    {
        return [
            ['account_code' => $debit, 'debit' => $amount, 'credit' => 0],
            ['account_code' => $credit, 'debit' => 0, 'credit' => $amount],
        ];
    }

    public function reports(?string $from, string $to): Collection
    {
        return DB::table('journal_lines as line')
            ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
            ->join('accounts as account', 'account.code', '=', 'line.account_code')
            ->where('entry.posted_on', '<=', $to)
            ->groupBy('account.code', 'account.name', 'account.type')
            ->orderBy('account.code')
            ->select('account.code', 'account.name', 'account.type')
            ->selectRaw('SUM(line.debit - line.credit) as balance')
            ->selectRaw('SUM(CASE WHEN entry.posted_on >= ? THEN line.debit - line.credit ELSE 0 END) as activity', [$from ?? '0001-01-01'])
            ->get();
    }

    public function monthlyStatement(string $from, string $to): array
    {
        return DB::transaction(function () use ($from, $to) {
            $cashCodes = self::cashAccounts()->pluck('code');
            $opening = (int) DB::table('journal_lines as line')
                ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
                ->whereIn('line.account_code', $cashCodes)->where('entry.posted_on', '<', $from)
                ->sum(DB::raw('line.debit - line.credit'));

            $closing = $opening;
            $entries = collect();
            $journals = $this->activityRows($from, $to)->orderBy('entry.posted_on')->orderBy('entry.id')->orderBy('line.account_code')
                ->get()->groupBy('id');
            foreach ($journals as $lines) {
                $cashLines = $lines->whereIn('account_code', $cashCodes);
                if ($cashLines->isEmpty()) {
                    continue;
                }

                $entry = clone $cashLines->first();
                $internalTransfer = $lines->count() === $cashLines->count();
                $entry->accounts = $cashLines->values();
                $entry->ledger_categories = $lines->whereNotIn('account_code', $cashCodes)->pluck('account_name')->unique()->implode(', ');
                $entry->categories = $entry->category_name ?? $entry->ledger_categories;
                $entry->received = $internalTransfer ? 0 : (int) $cashLines->sum('received');
                $entry->paid = $internalTransfer ? 0 : (int) $cashLines->sum('paid');
                $entry->method = $internalTransfer ? 'Pindahan dalaman' : self::activityMethod($entry);
                $closing += $entry->received - $entry->paid;
                $entry->balance = $closing;
                $entries->push($entry);
            }

            return compact('opening', 'entries', 'closing');
        });
    }

    public static function activityMethod(object $entry): string
    {
        return self::PAYMENT_LABELS[$entry->payment_method] ?? ($entry->account_code === self::CASH ? 'Tunai' : '—');
    }

    public function cashTransactions(string $from, string $to): Builder
    {
        return $this->activityRows($from, $to)->whereIn('line.account_code', self::cashAccounts()->select('code'))
            ->orderByDesc('entry.posted_on')->orderByDesc('entry.id')->orderBy('line.account_code');
    }

    private function activityRows(string $from, string $to): Builder
    {
        $fields = ['entry.id', 'entry.posted_on', 'entry.memo', 'doc.party', 'doc.payment_method', 'doc.payment_reference',
            'line.account_code', 'account.name', 'treasury_category.name', 'doc.id', 'doc.kind'];
        $lines = DB::table('journal_lines as line')
            ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
            ->join('accounts as account', 'account.code', '=', 'line.account_code')
            ->leftJoin('documents as doc', 'doc.id', '=', 'entry.document_id');

        return TreasuryCategories::withDocument($lines, 'doc')
            ->whereBetween('entry.posted_on', [$from, $to])
            ->groupBy(...$fields)
            ->select('entry.id', 'entry.posted_on', 'entry.memo', 'doc.party', 'doc.payment_method', 'doc.payment_reference', 'line.account_code', 'account.name as account_name', 'treasury_category.name as category_name',
                'doc.id as document_id', 'doc.kind as document_kind')
            ->selectRaw('SUM(line.debit) as received, SUM(line.credit) as paid');
    }

    public static function fridayWeeks(CarbonImmutable $month, Collection $daily): array
    {
        $lastDay = $month->endOfMonth()->startOfDay();
        $weeks = [];
        for ($start = $month->startOfMonth(); $start->lte($lastDay); $start = $end->addDay()) {
            $end = $start->endOfWeek(CarbonInterface::SUNDAY)->startOfDay()->min($lastDay);
            $from = $start->toDateString();
            $to = $end->toDateString();
            $amount = (int) $daily->whereBetween('posted_on', [$from, $to])->sum('amount');
            $weeks[] = compact('from', 'to', 'amount');
        }

        return $weeks;
    }

    public function fridayCollections(string $from, string $to): Collection
    {
        $account = $this->fridayCollectionAccount();
        if ($account === null) {
            return collect();
        }

        return DB::table('journal_lines as line')
            ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
            ->where('line.account_code', $account)
            ->whereBetween('entry.posted_on', [$from, $to])
            ->groupBy('entry.posted_on')
            ->select('entry.posted_on')->selectRaw('SUM(line.credit - line.debit) as amount')
            ->get();
    }

    public function journalRows()
    {
        return DB::table('journal_lines as line')
            ->join('journals as entry', 'entry.id', '=', 'line.journal_id')
            ->join('accounts as account', 'account.code', '=', 'line.account_code')
            ->orderByDesc('entry.posted_on')->orderByDesc('entry.id')->orderBy('line.id')
            ->select('entry.id', 'entry.posted_on', 'entry.memo', 'account.code', 'account.name', 'line.debit', 'line.credit');
    }
}
