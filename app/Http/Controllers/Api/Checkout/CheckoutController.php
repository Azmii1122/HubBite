<?php

namespace App\Http\Controllers\Api\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProcessCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\Checkout\CheckoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CheckoutService $checkoutService,
    ) {}

    /**
     * Process a customer checkout order.
     */
    public function process(ProcessCheckoutRequest $request): JsonResponse
    {
        $order = $this->checkoutService->process($request->user(), $request->validated());

        return $this->createdResponse(
            OrderResource::make($order)->resolve(),
            'Pesanan berhasil dibuat.',
        );
    }

    /**
     * Confirm payment for an existing order.
     */
    public function confirmPayment(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->checkoutService->confirmPayment($request->user(), $orderCode);

        return $this->successResponse(
            OrderResource::make($order)->resolve(),
            'Pembayaran berhasil dikonfirmasi.',
        );
    }

    /**
     * Retrieve checkout success/receipt details for an order code.
     */
    public function success(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->checkoutService->findByOrderCode($orderCode, $request->user(), enforceOwnership: true);

        return $this->successResponse(
            OrderResource::make($order)->resolve(),
            'Detail pesanan berhasil diambil.',
        );
    }
}
