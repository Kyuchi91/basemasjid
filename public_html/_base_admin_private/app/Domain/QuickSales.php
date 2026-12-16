<?php

namespace App\Domain;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class QuickSales
{
    public function __construct(private readonly Books $books) {}

    /** @return array{document_id: int, receipt_id: int} */
    public function record(array $data, bool $allowCustom = false): array
    {
        $cashier = $data['pos_user_id'] ?? null;
        $existing = DB::table('documents')->where('kind', 'sale')->where('request_id', $data['request_id'])->value('id');
        if ($existing) {
            return $this->result($existing, $cashier);
        }

        if (! empty($data['use_queue'])) {
            $settings = json_decode(DB::table('settings')->where('key', 'workspace')->value('value') ?? '{}', true);
            if (! ($settings['receipt_queue_enabled'] ?? false)) {
                throw ValidationException::withMessages(['use_queue' => 'Queue numbers are disabled. Reload checkout and try again.']);
            }
        }

        $items = $data['items'];
        $catalog = DB::table('workspace_products')->whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
        $data['items'] = array_map(function ($item) use ($catalog, $allowCustom) {
            if (! isset($item['product_id'])) {
                if (! $allowCustom) {
                    throw ValidationException::withMessages(['items' => 'Custom items are disabled in Quick Sale.']);
                }
                if (! isset($item['name'], $item['price'])) {
                    throw ValidationException::withMessages(['items' => 'Enter an item name and price for each custom item.']);
                }
                return ['name' => $item['name'], 'price' => $item['price'], 'quantity' => $item['quantity']];
            }

            $product = $catalog->get($item['product_id']);
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'A selected product is no longer available.']);
            }
            $override = $item['unit_price'] ?? null;
            if ($override !== null && ! $product->pos_variable_price) {
                throw ValidationException::withMessages(['items' => 'Harga produk ini tidak boleh diubah semasa jualan.']);
            }

            return [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'name' => $product->name,
                'price' => Money::decimal((int) ($override ?? $product->price)),
            ];
        }, $items);
        try {
            $id = $this->books->quickSale($data);
        } catch (UniqueConstraintViolationException $error) {
            $id = DB::table('documents')->where('kind', 'sale')->where('request_id', $data['request_id'])->value('id');
            if (! $id) {
                throw $error;
            }
        }
        return $this->result($id, $cashier);
    }

    private function result(int $id, ?int $cashier): array
    {
        $owner = DB::table('documents')->where('id', $id)->value('pos_user_id');
        if (($owner === null ? null : (int) $owner) !== $cashier) {
            throw ValidationException::withMessages(['request_id' => 'This sale reference is already in use.']);
        }
        $receiptId = DB::table('customer_receipts')->where('document_id', $id)->value('id');
        return ['document_id' => (int) $id, 'receipt_id' => (int) $receiptId];
    }
}
