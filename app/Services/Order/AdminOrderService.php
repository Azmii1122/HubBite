<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminOrderService
{
    /**
     * List orders for admin with search, status filter, pagination, and status counts.
     *
     * @return array{
     *     orders: LengthAwarePaginator,
     *     stores: Collection<int, Store>,
     *     statuses: array<string, string>,
     *     statusCounts: array<string, int>,
     *     search: string,
     *     status: string
     * }
     */
    public function list(string $search = '', string $status = 'semua', int $perPage = 10): array
    {
        $search = trim($search);
        $status = strtolower($status);
        $statuses = Order::statusLabels();

        $query = Order::with(['store', 'items', 'buyer']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'semua' && array_key_exists($status, $statuses)) {
            $query->where('order_status', $status);
        } else {
            $status = 'semua';
        }

        $orders = $query->latest('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::orderBy('store_name')->get();

        $statusCounts = [
            'semua' => Order::count(),
            Order::STATUS_NEW => Order::where('order_status', Order::STATUS_NEW)->count(),
            Order::STATUS_COOKING => Order::where('order_status', Order::STATUS_COOKING)->count(),
            Order::STATUS_READY => Order::where('order_status', Order::STATUS_READY)->count(),
            Order::STATUS_COMPLETED => Order::where('order_status', Order::STATUS_COMPLETED)->count(),
        ];

        return compact('orders', 'stores', 'statuses', 'statusCounts', 'search', 'status');
    }

    /**
     * Create a manual order from Admin panel or API.
     *
     * @param  array<string, mixed>  $validated
     * @return array{success: bool, order: ?Order, message: string}
     */
    public function create(array $validated): array
    {
        $storeId = $validated['store_id'] ?? Store::first()?->id;

        if (! $storeId) {
            return [
                'success' => false,
                'order' => null,
                'message' => 'Belum ada data toko/warung di sistem.',
            ];
        }

        $order = DB::transaction(function () use ($validated, $storeId): Order {
            $code = 'HB-'.date('Ymd').'-'.strtoupper(Str::random(4));
            $total = (float) $validated['total_price'];

            $order = Order::create([
                'order_code' => $code,
                'order_number' => '#ORD-'.strtoupper(Str::random(4)),
                'store_id' => $storeId,
                'customer_name' => $validated['customer_name'],
                'delivery_address' => $validated['delivery_address'] ?? 'Lokasi Kampus HubBite',
                'service_type' => 'delivery',
                'delivery_type' => 'reguler',
                'delivery_fee' => 0,
                'payment_method' => 'tunai',
                'payment_status' => 'pending',
                'order_status' => $validated['order_status'] ?? Order::STATUS_NEW,
                'subtotal' => $total,
                'total' => $total,
                'received_at' => now(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'menu_name' => $validated['item_name'],
                'price' => $total,
                'quantity' => 1,
                'subtotal' => $total,
            ]);

            return $order->load(['store', 'items', 'buyer']);
        });

        return [
            'success' => true,
            'order' => $order,
            'message' => "Pesanan {$order->order_code} berhasil ditambahkan.",
        ];
    }

    /**
     * Update an existing order.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Order $order, array $validated): Order
    {
        $newStatus = $validated['order_status'] ?? $validated['status'] ?? null;

        if ($newStatus !== null) {
            $order->order_status = $newStatus;
            if ($newStatus === Order::STATUS_COOKING && ! $order->cooking_at) {
                $order->cooking_at = now();
            } elseif ($newStatus === Order::STATUS_READY && ! $order->ready_at) {
                $order->ready_at = now();
            } elseif ($newStatus === Order::STATUS_COMPLETED && ! $order->completed_at) {
                $order->completed_at = now();
            }
        }

        if (isset($validated['customer_name'])) {
            $order->customer_name = $validated['customer_name'];
        }

        if (isset($validated['total_price'])) {
            $order->subtotal = $validated['total_price'];
            $order->total = $validated['total_price'];
        }

        if (isset($validated['payment_status'])) {
            $order->payment_status = $validated['payment_status'];
        }

        $order->save();

        return $order->fresh(['store', 'items', 'buyer']);
    }

    /**
     * Delete an order.
     */
    public function delete(Order $order): string
    {
        $orderCode = $order->order_code;
        $order->delete();

        return $orderCode;
    }
}
