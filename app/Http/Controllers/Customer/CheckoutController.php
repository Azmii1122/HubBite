<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ProcessCheckoutRequest;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
    ) {}

    public function index(): View
    {
        return view('customer.checkout.index');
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
