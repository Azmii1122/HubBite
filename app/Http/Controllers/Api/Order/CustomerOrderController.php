<?php

namespace App\Http\Controllers\Api\Order;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Order\CustomerOrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CustomerOrderService $orderService,
    ) {}

    /**
     * List order history for the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->listForCustomer($request->user());

        return $this->successResponse(
            OrderResource::collection($orders)->resolve(),
            'Riwayat pesanan berhasil diambil.',
        );
    }

    /**
     * Show a single customer order detail.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderService->showForCustomer($request->user(), $order);

        return $this->successResponse(
            OrderResource::make($order)->resolve(),
            'Detail pesanan berhasil diambil.',
        );
    }
}
