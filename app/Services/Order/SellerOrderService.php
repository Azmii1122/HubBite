<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerOrderService
{
    /**
     * List orders for a store with filters and aggregate statistics.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     orders: LengthAwarePaginator,
     *     timeFilter: string,
     *     statusFilter: string,
     *     serviceFilter: string,
     *     paymentFilter: string,
     *     search: string,
     *     dateFrom: ?string,
     *     dateTo: ?string,
     *     totalCompleted: int,
     *     totalRevenue: float|int|string,
     *     avgCookTime: float|int|string|null,
     *     totalCancelled: int,
     *     cancelRatio: float|int,
     *     statusCounts: array<string, int>
     * }
     */
    public function listForStore(Store $store, array $filters, int $perPage = 8): array
    {
        $timeFilter = (string) ($filters['time'] ?? 'all');
        $statusFilter = (string) ($filters['status'] ?? 'all');
        $serviceFilter = (string) ($filters['service'] ?? 'all');
        $paymentFilter = (string) ($filters['payment'] ?? 'all');
        $search = (string) ($filters['search'] ?? '');
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $query = Order::with(['items', 'payment'])
            ->where('store_id', $store->id);

        $now = Carbon::now();
        if ($timeFilter === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($timeFilter === '7days') {
            $query->where('created_at', '>=', $now->copy()->subDays(7));
        } elseif ($timeFilter === '30days') {
            $query->where('created_at', '>=', $now->copy()->subDays(30));
        } elseif ($timeFilter === 'custom' && $dateFrom && $dateTo) {
            $query->whereBetween('created_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('order_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_location', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== 'all') {
            if ($statusFilter === 'cancelled') {
                $query->whereIn('order_status', [Order::STATUS_CANCELLED, Order::STATUS_DECLINED]);
            } else {
                $query->where('order_status', $statusFilter);
            }
        }

        if ($serviceFilter !== 'all') {
            $query->where('service_type', $serviceFilter);
        }

        if ($paymentFilter !== 'all') {
            $query->where('payment_method', $paymentFilter);
        }

        $statsBaseQuery = Order::where('store_id', $store->id);
        if ($timeFilter === 'today') {
            $statsBaseQuery->whereDate('created_at', Carbon::today());
        } elseif ($timeFilter === '7days') {
            $statsBaseQuery->where('created_at', '>=', $now->copy()->subDays(7));
        } elseif ($timeFilter === '30days') {
            $statsBaseQuery->where('created_at', '>=', $now->copy()->subDays(30));
        }

        $totalCompleted = (clone $statsBaseQuery)->where('order_status', Order::STATUS_COMPLETED)->count();
        $totalRevenue = (clone $statsBaseQuery)->where('order_status', Order::STATUS_COMPLETED)->sum('total');
        $avgCookTime = (clone $statsBaseQuery)->where('order_status', Order::STATUS_COMPLETED)->avg('preparation_time_minutes');
        $totalCancelled = (clone $statsBaseQuery)->whereIn('order_status', [Order::STATUS_CANCELLED, Order::STATUS_DECLINED])->count();
        $allOrdersCountInPeriod = (clone $statsBaseQuery)->count();
        $cancelRatio = $allOrdersCountInPeriod > 0 ? round(($totalCancelled / $allOrdersCountInPeriod) * 100, 1) : 0;

        $statusCounts = [
            'all' => (clone $statsBaseQuery)->count(),
            'new' => (clone $statsBaseQuery)->where('order_status', Order::STATUS_NEW)->count(),
            'cooking' => (clone $statsBaseQuery)->where('order_status', Order::STATUS_COOKING)->count(),
            'ready' => (clone $statsBaseQuery)->where('order_status', Order::STATUS_READY)->count(),
            'completed' => (clone $statsBaseQuery)->where('order_status', Order::STATUS_COMPLETED)->count(),
            'cancelled' => (clone $statsBaseQuery)->whereIn('order_status', [Order::STATUS_CANCELLED, Order::STATUS_DECLINED])->count(),
        ];

        $orders = $query->latest('created_at')->paginate($perPage)->withQueryString();

        return compact(
            'orders',
            'timeFilter',
            'statusFilter',
            'serviceFilter',
            'paymentFilter',
            'search',
            'dateFrom',
            'dateTo',
            'totalCompleted',
            'totalRevenue',
            'avgCookTime',
            'totalCancelled',
            'cancelRatio',
            'statusCounts',
        );
    }

    /**
     * Show a single order owned by the store.
     */
    public function showForStore(Store $store, Order $order): Order
    {
        if ($order->store_id !== $store->id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        return $order->load(['items', 'payment']);
    }

    /**
     * Transition an order to a new status.
     *
     * @return array{success: bool, order: Order, message: string}
     */
    public function updateStatus(Store $store, Order $order, string $newStatus, ?string $declineReason = null): array
    {
        if ($order->store_id !== $store->id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $order->canTransitionTo($newStatus)) {
            return [
                'success' => false,
                'order' => $order,
                'message' => "Transisi status dari '{$order->order_status}' ke '{$newStatus}' tidak diizinkan.",
            ];
        }

        $updateData = ['order_status' => $newStatus];

        if ($newStatus === Order::STATUS_COOKING) {
            $updateData['cooking_at'] = now();
        } elseif ($newStatus === Order::STATUS_READY) {
            $updateData['ready_at'] = now();
        } elseif ($newStatus === Order::STATUS_COMPLETED) {
            $updateData['completed_at'] = now();
            if ($order->cooking_at) {
                $updateData['preparation_time_minutes'] = max(1, (int) $order->cooking_at->diffInMinutes(now()));
            }
        } elseif (in_array($newStatus, [Order::STATUS_DECLINED, Order::STATUS_CANCELLED], true)) {
            $updateData['decline_reason'] = $declineReason ?? 'Pesanan ditolak/dibatalkan oleh warung.';
        }

        $order->update($updateData);

        $statusLabels = [
            'cooking' => 'Sedang Dimasak',
            'ready' => 'Siap Disajikan / Diantar',
            'completed' => 'Selesai',
            'declined' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ];

        $order = $order->fresh(['items', 'payment']);

        return [
            'success' => true,
            'order' => $order,
            'message' => "Status pesanan {$order->order_number} berhasil diubah menjadi: ".($statusLabels[$newStatus] ?? $newStatus),
        ];
    }

    /**
     * Decline a new order or cancel an order currently being cooked.
     *
     * @return array{success: bool, order: Order, message: string}
     */
    public function declineOrder(Store $store, Order $order, ?string $declineReason = null): array
    {
        if ($order->store_id !== $store->id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $targetStatus = match ($order->order_status) {
            Order::STATUS_NEW => Order::STATUS_DECLINED,
            Order::STATUS_COOKING => Order::STATUS_CANCELLED,
            default => null,
        };

        if ($targetStatus === null) {
            return [
                'success' => false,
                'order' => $order,
                'message' => "Pesanan dengan status '{$order->order_status}' tidak dapat ditolak atau dibatalkan.",
            ];
        }

        return $this->updateStatus($store, $order, $targetStatus, $declineReason);
    }

    /**
     * Stream a CSV export of store orders.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(Store $store, array $filters): StreamedResponse
    {
        $timeFilter = (string) ($filters['time'] ?? 'all');
        $statusFilter = (string) ($filters['status'] ?? 'all');
        $serviceFilter = (string) ($filters['service'] ?? 'all');
        $paymentFilter = (string) ($filters['payment'] ?? 'all');

        $query = Order::with(['items', 'payment'])
            ->where('store_id', $store->id);

        $now = Carbon::now();
        if ($timeFilter === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($timeFilter === '7days') {
            $query->where('created_at', '>=', $now->copy()->subDays(7));
        } elseif ($timeFilter === '30days') {
            $query->where('created_at', '>=', $now->copy()->subDays(30));
        }

        if ($statusFilter !== 'all') {
            $query->where('order_status', $statusFilter);
        }
        if ($serviceFilter !== 'all') {
            $query->where('service_type', $serviceFilter);
        }
        if ($paymentFilter !== 'all') {
            $query->where('payment_method', $paymentFilter);
        }

        $orders = $query->latest('created_at')->get();
        $fileName = 'HubBite_Laporan_Pesanan_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($orders): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Order ID',
                'Tanggal & Waktu',
                'Nama Pelanggan',
                'Lokasi / Meja',
                'Tipe Layanan',
                'Item Pesanan',
                'Metode Pembayaran',
                'Total (Rp)',
                'Status Pesanan',
                'Waktu Masak (Menit)',
                'Catatan',
            ]);

            foreach ($orders as $order) {
                $itemDescriptions = [];
                foreach ($order->items as $item) {
                    $itemDescriptions[] = "{$item->quantity}x {$item->menu_name}";
                }

                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at ? $order->created_at->format('Y-m-d H:i:s') : '-',
                    $order->customer_name,
                    $order->customer_location ?? $order->delivery_address ?? '-',
                    strtoupper($order->service_type),
                    implode(', ', $itemDescriptions),
                    strtoupper($order->payment_method),
                    (int) $order->total,
                    strtoupper($order->order_status),
                    $order->preparation_time_minutes,
                    $order->special_notes ?? '-',
                ]);
            }

            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }
}
