<?php

namespace App\Http\Controllers\Api\Order;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Order\AdminOrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminOrderService $orderService,
    ) {}

    /**
     * List all orders with search, status filter, pagination, and status counts.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $result = $this->orderService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['orders'],
            OrderResource::class,
            'Daftar pesanan berhasil diambil.',
            [
                'statuses' => $result['statuses'],
                'status_counts' => $result['statusCounts'],
            ],
        );
    }

    /**
     * Create a manual order from Admin API.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'store_id' => ['nullable', 'exists:stores,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'order_status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))],
            'delivery_address' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->orderService->create($validated);

        if (! $result['success']) {
            return $this->errorResponse($result['message'], 422);
        }

        return $this->createdResponse(
            OrderResource::make($result['order'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Show a single order detail.
     */
    public function show(Order $order): JsonResponse
    {
        return $this->successResponse(
            OrderResource::make($order->load(['store', 'items.menu', 'buyer', 'payment']))->resolve(),
            'Detail pesanan berhasil diambil.',
        );
    }

    /**
     * Update an existing order.
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['sometimes', 'string', 'max:150'],
            'total_price' => ['sometimes', 'numeric', 'min:0'],
            'order_status' => ['sometimes', Rule::in(array_keys(Order::statusLabels()))],
            'status' => ['sometimes', Rule::in(array_keys(Order::statusLabels()))],
            'payment_status' => ['sometimes', Rule::in(['pending', 'paid', 'failed'])],
        ]);

        $updatedOrder = $this->orderService->update($order, $validated);

        return $this->successResponse(
            OrderResource::make($updatedOrder)->resolve(),
            "Pesanan {$updatedOrder->order_code} berhasil diperbarui.",
        );
    }

    /**
     * Delete an order.
     */
    public function destroy(Order $order): JsonResponse
    {
        $orderCode = $this->orderService->delete($order);

        return $this->successResponse(
            null,
            "Pesanan {$orderCode} berhasil dihapus.",
        );
    }
}
