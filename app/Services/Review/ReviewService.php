<?php

namespace App\Services\Review;

use App\Models\Order;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    /**
     * List all reviews submitted by a customer.
     *
     * @return Collection<int, Review>
     */
    public function listForCustomer(User $user): Collection
    {
        return Review::with(['store', 'order.items'])
            ->where('user_id', $user->user_id)
            ->latest()
            ->get();
    }

    /**
     * Create a review & rating for a completed order owned by the customer.
     *
     * @param  array{rating: int, comment?: ?string}  $validated
     *
     * @throws ValidationException
     */
    public function createForOrder(User $user, Order $order, array $validated): Review
    {
        if ($order->user_id !== $user->user_id) {
            abort(403, 'Anda tidak memiliki izin untuk memberi rating pada pesanan ini.');
        }

        if ($order->order_status !== Order::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'order_id' => ['Rating hanya dapat diberikan untuk pesanan yang sudah selesai (completed).'],
            ]);
        }

        if ($order->review()->exists()) {
            throw ValidationException::withMessages([
                'order_id' => ['Pesanan ini sudah memiliki rating dan ulasan. Silakan edit ulasan yang ada.'],
            ]);
        }

        $comment = isset($validated['comment']) && trim((string) $validated['comment']) !== ''
            ? trim((string) $validated['comment'])
            : null;

        return DB::transaction(function () use ($user, $order, $validated, $comment): Review {
            $review = Review::create([
                'order_id' => $order->id,
                'user_id' => $user->user_id,
                'store_id' => $order->store_id,
                'rating' => (int) $validated['rating'],
                'comment' => $comment,
            ]);

            $this->recalculateStoreRating($order->store);

            return $review->load(['buyer', 'store', 'order.items']);
        });
    }

    /**
     * Update an existing review owned by the customer.
     *
     * @param  array{rating: int, comment?: ?string}  $validated
     */
    public function update(User $user, Review $review, array $validated): Review
    {
        if ($review->user_id !== $user->user_id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah ulasan ini.');
        }

        $comment = isset($validated['comment']) && trim((string) $validated['comment']) !== ''
            ? trim((string) $validated['comment'])
            : null;

        return DB::transaction(function () use ($review, $validated, $comment): Review {
            $review->update([
                'rating' => (int) $validated['rating'],
                'comment' => $comment,
            ]);

            $this->recalculateStoreRating($review->store);

            return $review->fresh(['buyer', 'store', 'order.items']);
        });
    }

    /**
     * Delete an existing review owned by the customer.
     */
    public function delete(User $user, Review $review): void
    {
        if ($review->user_id !== $user->user_id) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus ulasan ini.');
        }

        DB::transaction(function () use ($review): void {
            $store = $review->store;
            $review->delete();
            $this->recalculateStoreRating($store);
        });
    }

    /**
     * List all reviews for a seller's store along with summary metrics and star breakdown.
     *
     * @return array{
     *     reviews: LengthAwarePaginator,
     *     averageRating: float,
     *     totalReviews: int,
     *     starCounts: array<int, int>,
     *     selectedRating: string,
     *     search: string
     * }
     */
    public function listForStore(Store $store, string $ratingFilter = 'all', string $search = '', int $perPage = 10): array
    {
        $search = trim($search);
        $selectedRating = strtolower(trim($ratingFilter));

        $query = Review::with(['buyer', 'order.items'])
            ->where('store_id', $store->id);

        if (in_array($selectedRating, ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $selectedRating);
        } else {
            $selectedRating = 'all';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('buyer', function ($buyerQuery) use ($search): void {
                        $buyerQuery->where('username', 'like', "%{$search}%");
                    })
                    ->orWhereHas('order', function ($orderQuery) use ($search): void {
                        $orderQuery->where('order_code', 'like', "%{$search}%")
                            ->orWhere('order_number', 'like', "%{$search}%");
                    });
            });
        }

        $reviews = $query->latest()->paginate($perPage)->withQueryString();

        $totalReviews = Review::where('store_id', $store->id)->count();
        $averageRating = $totalReviews > 0
            ? round((float) Review::where('store_id', $store->id)->avg('rating'), 1)
            : 0.0;

        $rawCounts = Review::where('store_id', $store->id)
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $starCounts = [];
        for ($star = 5; $star >= 1; $star--) {
            $starCounts[$star] = (int) ($rawCounts[$star] ?? 0);
        }

        return compact(
            'reviews',
            'averageRating',
            'totalReviews',
            'starCounts',
            'selectedRating',
            'search',
        );
    }

    /**
     * Recalculate and persist store average rating & count.
     */
    private function recalculateStoreRating(?Store $store): void
    {
        if (! $store) {
            return;
        }

        $count = Review::where('store_id', $store->id)->count();
        $avg = $count > 0 ? round((float) Review::where('store_id', $store->id)->avg('rating'), 1) : 0.0;

        $store->update([
            'rating' => $avg,
            'rating_count' => $count > 0 ? "{$count} Ulasan" : 'Belum ada ulasan',
        ]);
    }
}
