<?php

namespace App\Http\Controllers\Api\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProcessCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\VoucherResource;
use App\Services\Checkout\CheckoutService;
use App\Services\Voucher\VoucherService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly VoucherService $voucherService,
    ) {}

    /**
     * List currently active vouchers available to customers.
     */
    public function availableVouchers(): JsonResponse
    {
        $vouchers = $this->voucherService->listAvailableForCustomer();

        return $this->successResponse(
            VoucherResource::collection($vouchers)->resolve(),
            'Daftar voucher aktif berhasil diambil.',
        );
    }

    /**
     * Validate a voucher code and preview discount for checkout subtotal.
     */
    public function applyVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ], [
            'voucher_code.required' => 'Kode voucher wajib diisi.',
        ]);

        $result = $this->voucherService->validateForCheckout(
            (string) $validated['voucher_code'],
            (float) $validated['subtotal'],
        );

        $subtotal = (float) $validated['subtotal'];
        $discountAmount = $result['discount_amount'];

        return $this->successResponse([
            'voucher' => VoucherResource::make($result['voucher'])->resolve(),
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'final_subtotal' => max(0.0, round($subtotal - $discountAmount, 2)),
        ], $result['message']);
    }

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
     * Cancel a new/pending customer checkout order.
     */
    public function cancel(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->checkoutService->cancelPendingOrder($request->user(), $orderCode);

        return $this->successResponse(
            OrderResource::make($order)->resolve(),
            'Pesanan berhasil dibatalkan.',
        );
    }

    /**
     * Retrieve order receipt for an order code.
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
