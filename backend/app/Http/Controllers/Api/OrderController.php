<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderReceiptResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:2147483647']]);
        $orders = $request->user()->orders()
            ->withSum('items as item_count', 'quantity')
            ->orderByRaw('coalesce(placed_at, created_at) desc')
            ->orderByDesc('id')
            ->paginate(10, page: (int) ($validated['page'] ?? 1));

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $order): array => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'currency' => $order->currency,
                'total_amount' => $order->total_amount,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'item_count' => (int) $order->item_count,
            ]),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $order = $request->user()->orders()->where('order_number', $orderNumber)->firstOrFail();
        $order->load($order->status === 'paid' ? 'items.digitalKeys' : 'items');

        return response()->json([
            'data' => new OrderReceiptResource($order),
        ])->header('Cache-Control', 'private, no-store');
    }
}
