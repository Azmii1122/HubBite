<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Review\ReviewService;
use App\Services\Store\StoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly ReviewService $reviewService,
    ) {}

    /**
     * Display the Seller Reviews & Ratings page.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->reviewService->listForStore(
            $store,
            (string) $request->query('rating', 'all'),
            (string) $request->query('search', ''),
        );

        return view('seller.reviews.index', array_merge(['store' => $store], $data));
    }
}
