<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Analytics\SellerAnalyticsService;
use App\Services\Store\StoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerAnalyticsService $analyticsService,
    ) {}

    /**
     * Display the seller dashboard.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getDashboardData(
            $store,
            (string) $request->query('trend_period', '7days'),
        );

        return view('seller.dashboard.index', $data);
    }
}
