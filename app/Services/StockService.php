<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function transact(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            $item = DB::table('inventory_items')->lockForUpdate()->find($data['item_id']);

            if (! $item) {
                throw ValidationException::withMessages(['item_id' => 'Selected inventory item was not found.']);
            }

            $quantity = (float) $data['quantity'];
            $out = in_array($data['transaction_type'], ['issue', 'adjust_out'], true);

            if ($out && (float) $item->quantity < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock.']);
            }

            DB::table('stock_transactions')->insert([
                'reference_no' => 'STK-'.now()->format('YmdHis').'-'.random_int(100, 999),
                'item_id' => $data['item_id'],
                'transaction_type' => $data['transaction_type'],
                'quantity' => $quantity,
                'unit_cost' => $data['unit_cost'] ?? 0,
                'remarks' => $data['remarks'] ?? null,
                'performed_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $itemQuery = DB::table('inventory_items')->where('id', $item->id);
            $extra = ['updated_at' => now()];

            if ($out) {
                $itemQuery->decrement('quantity', $quantity, $extra);
            } else {
                $itemQuery->increment('quantity', $quantity, $extra);
            }

            app(LowStockNotifications::class)->send(
                $itemQuery->first(), (float) $item->quantity, $userId
            );
        });
    }
}
