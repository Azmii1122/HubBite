<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CustomerOrderService
{
    /**
     * List all orders belonging to a customer.
     *
     * @return Collection<int, Order>
     */
    public function listForCustomer(User $user): Collection
    {
        return Order::with(['store', 'items.menu', 'buyer', 'payment', 'review'])
            ->where('user_id', $user->user_id)
            ->latest('created_at')
            ->get();
    }

    /**
     * Retrieve a single order belonging to a customer.
     */
    public function showForCustomer(User $user, Order $order): Order
    {
        if ($order->user_id !== $user->user_id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        return $order->load(['store', 'items.menu', 'payment', 'review']);
    }
}
