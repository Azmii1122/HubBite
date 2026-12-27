<?php

namespace App\Services\Checkout;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use App\Services\Voucher\VoucherService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly VoucherService $voucherService,
    ) {}

    /**
     * Process a customer checkout and create order, items, and payment atomically.
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws ValidationException
     */
    public function process(User $user, array $validated): Order
    {
        $firstItem = $validated['items'][0];
        $firstMenuId = $firstItem['menu_id'] ?? $firstItem['product_id'] ?? $firstItem['id'] ?? null;
        $firstMenu = $firstMenuId ? Menu::find($firstMenuId) : null;

        $storeId = $firstMenu?->store_id
            ?? ($firstItem['store_id'] ?? $firstItem['merchant_id'] ?? Store::first()?->id);

        if (! $storeId) {
            throw ValidationException::withMessages([
                'store_id' => ['Toko atau warung tujuan tidak ditemukan.'],
            ]);
        }

        return DB::transaction(function () use ($user, $validated, $storeId): Order {
            $orderCode = 'HB-'.date('Ymd').'-'.strtoupper(Str::random(4));
            $orderNumber = '#ORD-'.strtoupper(Str::random(4));

            $computedSubtotal = 0.0;
            $preparedItems = [];

            foreach ($validated['items'] as $itemInput) {
                $menuId = $itemInput['menu_id'] ?? $itemInput['product_id'] ?? $itemInput['id'] ?? null;
                $menu = $menuId ? Menu::find($menuId) : null;

                $unitPrice = $menu ? (float) $menu->price : (float) ($itemInput['price'] ?? 0);
                $quantity = (int) $itemInput['quantity'];
                $lineSubtotal = $unitPrice * $quantity;
                $computedSubtotal += $lineSubtotal;

                $preparedItems[] = [
                    'menu_id' => $menu?->id,
                    'menu_name' => $menu?->name ?? ($itemInput['name'] ?? 'Menu HubBite'),
                    'price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                    'notes' => $itemInput['notes'] ?? null,
                ];
            }

            $appliedVoucher = null;
            $discountAmount = 0.0;

            if (! empty($validated['voucher_code'])) {
                $voucherResult = $this->voucherService->validateForCheckout(
                    (string) $validated['voucher_code'],
                    $computedSubtotal,
                    lockForUpdate: true,
                );

                $appliedVoucher = $voucherResult['voucher'];
                $discountAmount = $voucherResult['discount_amount'];
            }

            $deliveryFee = (float) $validated['delivery_fee'];
            $grandTotal = max(0.0, round($computedSubtotal - $discountAmount + $deliveryFee, 2));
            $isPaidImmediately = in_array($validated['payment_method'], ['qris', 'transfer', 'hubpay'], true);

            $order = Order::create([
                'order_code' => $orderCode,
                'order_number' => $orderNumber,
                'user_id' => $user->user_id,
                'store_id' => $storeId,
                'voucher_id' => $appliedVoucher?->id,
                'voucher_code' => $appliedVoucher?->code,
                'customer_name' => $validated['customer_name'],
                'delivery_address' => $validated['delivery_address'],
                'customer_location' => $validated['delivery_address'],
                'service_type' => $validated['delivery_type'] === 'pickup' ? 'takeaway' : 'delivery',
                'delivery_type' => $validated['delivery_type'],
                'delivery_fee' => $deliveryFee,
                'special_notes' => $validated['notes'] ?? null,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $isPaidImmediately ? 'paid' : 'pending',
                'order_status' => Order::STATUS_NEW,
                'subtotal' => $computedSubtotal,
                'discount_amount' => $discountAmount,
                'total' => $grandTotal,
                'qris_code' => $validated['payment_method'] === 'qris' ? 'HUBBITE-QRIS-'.$orderCode : null,
                'received_at' => now(),
            ]);

            foreach ($preparedItems as $itemData) {
                OrderItem::create(array_merge($itemData, [
                    'order_id' => $order->id,
                ]));
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $isPaidImmediately ? 'paid' : 'pending',
                'amount' => $grandTotal,
                'paid_at' => $isPaidImmediately ? now() : null,
            ]);

            if ($appliedVoucher !== null) {
                $appliedVoucher->increment('used_count');
            }

            return $order->load(['store', 'items.menu', 'payment', 'voucher']);
        });
    }

    /**
     * Confirm payment for an order owned by the user.
     */
    public function confirmPayment(User $user, string $orderCode): Order
    {
        $order = Order::with('payment')->where('order_code', $orderCode)->firstOrFail();

        if ($order->user_id !== null && $user->user_id !== $order->user_id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $order->update(['payment_status' => 'paid']);
        $order->payment?->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        return $order->fresh(['store', 'items.menu', 'payment']);
    }

    /**
     * Cancel a pending/new order owned by the user.
     */
    public function cancelPendingOrder(User $user, string $orderCode): Order
    {
        $order = Order::with('payment')->where('order_code', $orderCode)->firstOrFail();

        if ($order->user_id !== null && $user->user_id !== $order->user_id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($order->order_status !== Order::STATUS_NEW) {
            throw ValidationException::withMessages([
                'order_status' => ["Pesanan dengan status '{$order->order_status}' tidak dapat dibatalkan."],
            ]);
        }

        $order->update([
            'order_status' => Order::STATUS_CANCELLED,
            'decline_reason' => 'Dibatalkan oleh pembeli.',
        ]);

        return $order->fresh(['store', 'items.menu', 'payment']);
    }

    /**
     * Retrieve order receipt by order code.
     */
    public function findByOrderCode(string $orderCode, ?User $user = null, bool $enforceOwnership = false): Order
    {
        $order = Order::with(['store', 'items.menu', 'payment'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if ($enforceOwnership && $user !== null && $order->user_id !== null && $order->user_id !== $user->user_id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        return $order;
    }
}
