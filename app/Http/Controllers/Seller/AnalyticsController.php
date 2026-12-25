<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Analytics\SellerAnalyticsService;
use App\Services\Store\StoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerAnalyticsService $analyticsService,
    ) {}

    /**
     * Display seller analytics overview.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getOverview(
            $store,
            (string) $request->query('period', '30days'),
        );

        return view('seller.analytics.index', $data);
    }

    /**
     * Kitchen Efficiency Analytics.
     */
    public function kitchen(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getKitchenEfficiency($store);

        return view('seller.analytics.kitchen', $data);
    }

    /**
     * Store Optimization Recommendations.
     */
    public function optimization(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getOptimization($store);

        return view('seller.analytics.optimization', $data);
    }

    /**
     * Export Analytics Report to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return $this->analyticsService->exportCsv(
            $store,
            (string) $request->query('period', '30days'),
        );
    }
}
