<?php

namespace App\Http\Controllers\Api\Review;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use App\Services\Review\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    /**
     * List all reviews submitted by the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        $reviews = $this->reviewService->listForCustomer($request->user());

        return $this->successResponse(
            ReviewResource::collection($reviews)->resolve(),
            'Daftar ulasan pembeli berhasil diambil.',
        );
    }

    /**
     * Store a new rating & review for a completed customer order.
     */
    public function store(StoreReviewRequest $request, Order $order): JsonResponse
    {
        $review = $this->reviewService->createForOrder(
            $request->user(),
            $order,
            $request->validated(),
        );

        return $this->createdResponse(
            ReviewResource::make($review)->resolve(),
            'Rating dan ulasan berhasil dikirim.',
        );
    }

    /**
     * Update an existing review owned by the authenticated customer.
     */
    public function update(UpdateReviewRequest $request, Review $review): JsonResponse
    {
        $updatedReview = $this->reviewService->update(
            $request->user(),
            $review,
            $request->validated(),
        );

        return $this->successResponse(
            ReviewResource::make($updatedReview)->resolve(),
            'Rating dan ulasan berhasil diperbarui.',
        );
    }

    /**
     * Delete an existing review owned by the authenticated customer.
     */
    public function destroy(Request $request, Review $review): JsonResponse
    {
        $this->reviewService->delete($request->user(), $review);

        return $this->successResponse(null, 'Rating dan ulasan berhasil dihapus.');
    }
}
