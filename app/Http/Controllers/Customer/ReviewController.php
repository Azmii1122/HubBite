<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Models\Order;
use App\Models\Review;
use App\Services\Review\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    /**
     * Store a rating & optional review for a completed order.
     */
    public function store(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        $this->reviewService->createForOrder(
            $request->user(),
            $order,
            $request->validated(),
        );

        return redirect()
            ->route('customer.orders.index')
            ->with('success', 'Terima kasih! Rating dan ulasan kamu berhasil dikirim.');
    }

    /**
     * Update an existing review owned by the customer.
     */
    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->reviewService->update(
            $request->user(),
            $review,
            $request->validated(),
        );

        return redirect()
            ->route('customer.orders.index')
            ->with('success', 'Rating dan ulasan kamu berhasil diperbarui.');
    }

    /**
     * Delete an existing review owned by the customer.
     */
    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->reviewService->delete($request->user(), $review);

        return redirect()
            ->route('customer.orders.index')
            ->with('success', 'Rating dan ulasan berhasil dihapus.');
    }
}
