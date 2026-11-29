<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'currency' => $this->currency,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'seller_name' => $item->seller_name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'digital_keys' => $this->status === 'paid' ? $item->digitalKeys->pluck('key_value')->values()->all() : [],
            ])->values()->all(),
        ];
    }
}
