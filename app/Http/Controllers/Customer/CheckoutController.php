<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProcessCheckoutRequest;
use App\Http\Resources\VoucherResource;
use App\Services\Checkout\CheckoutService;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly VoucherService $voucherService,
    ) {}

    public function index(): View
    {
        $availableVouchers = $this->voucherService->listAvailableForCustomer();

        return view('customer.checkout.index', compact('availableVouchers'));
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ], [
            'voucher_code.required' => 'Masukkan kode voucher terlebih dahulu.',
        ]);

        try {
            $result = $this->voucherService->validateForCheckout(
                (string) $validated['voucher_code'],
                (float) $validated['subtotal'],
            );
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Kode voucher tidak valid.';

            return response()->json([
                'success' => false,
                'message' => $firstMessage,
            ], 422);
        }

        $subtotal = (float) $validated['subtotal'];
        $discountAmount = $result['discount_amount'];

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'voucher' => VoucherResource::make($result['voucher'])->resolve(),
                'discount_amount' => $discountAmount,
                'final_subtotal' => max(0.0, round($subtotal - $discountAmount, 2)),
            ],
        ]);
    }

    public function process(ProcessCheckoutRequest $request): JsonResponse
    {
        try {
            $order = $this->checkoutService->process($request->user(), $request->validated());
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Checkout gagal diproses.';

            return response()->json([
                'status' => 'error',
                'message' => $firstMessage,
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'order_code' => $order->order_code,
            'order_id' => $order->id,
            'voucher_code' => $order->voucher_code,
            'discount_amount' => (float) $order->discount_amount,
            'total' => (float) $order->total,
            'message' => 'Pesanan berhasil dibuat.',
        ]);
    }

    public function confirmPayment(string $order_code): JsonResponse
    {
        $order = $this->checkoutService->confirmPayment(request()->user(), $order_code);

        return response()->json([
            'status' => 'success',
            'order_code' => $order->order_code,
            'payment_status' => $order->payment_status,
        ]);
    }

    public function success(string $order_code): View
    {
        $order = $this->checkoutService->findByOrderCode($order_code);

        return view('customer.checkout.success', compact('order'));
    }
}
