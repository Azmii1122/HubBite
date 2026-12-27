<?php

namespace App\Http\Controllers\Api\Order;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Order\SellerOrderService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerOrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerOrderService $orderService,
    ) {}

    /**
     * List seller orders with filters, pagination, and statistics.
     */
    public function index(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $perPage = min(max((int) $request->query('per_page', 8), 1), 50);

        $result = $this->orderService->listForStore($store, $request->query(), $perPage);

        return $this->paginatedResponse(
            $result['orders'],
            OrderResource::class,
            'Daftar pesanan warung berhasil diambil.',
            [
                'stats' => [
                    'total_completed' => $result['totalCompleted'],
                    'total_revenue' => (float) $result['totalRevenue'],
                    'avg_cook_time' => $result['avgCookTime'] !== null ? round((float) $result['avgCookTime'], 1) : null,
                    'total_cancelled' => $result['totalCancelled'],
                    'cancel_ratio' => $result['cancelRatio'],
                    'status_counts' => $result['statusCounts'],
                ],
            ],
        );
    }

    /**
     * Show a single order owned by the seller's store.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $order = $this->orderService->showForStore($store, $order);

        return $this->successResponse(
            OrderResource::make($order)->resolve(),
            'Detail pesanan berhasil diambil.',
        );
    }

    /**
     * Update order status following valid kitchen workflow transitions.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:cooking,ready,completed,declined,cancelled'],
            'decline_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->orderService->updateStatus(
            $store,
            $order,
            $validated['status'],
            $validated['decline_reason'] ?? null,
        );

        if (! $result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        return $this->successResponse(
            OrderResource::make($result['order'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Decline or cancel an incoming/active order owned by the seller's store.
     */
    public function destroy(Request $request, Order $order): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'decline_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->orderService->declineOrder(
            $store,
            $order,
            $validated['decline_reason'] ?? null,
        );

        if (! $result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        return $this->successResponse(
            OrderResource::make($result['order'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Export seller orders to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return $this->orderService->exportCsv($store, $request->query());
    }
}
