<?php

namespace App\Http\Controllers\Api\Review;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Services\Review\ReviewService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly ReviewService $reviewService,
    ) {}

    /**
     * List all incoming reviews & ratings for the authenticated seller's store.
     */
    public function index(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $result = $this->reviewService->listForStore(
            $store,
            (string) $request->query('rating', 'all'),
            (string) $request->query('search', ''),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['reviews'],
            ReviewResource::class,
            'Daftar ulasan dan rating toko berhasil diambil.',
            [
                'summary' => [
                    'average_rating' => $result['averageRating'],
                    'total_reviews' => $result['totalReviews'],
                    'star_counts' => $result['starCounts'],
                ],
            ],
        );
    }
}
