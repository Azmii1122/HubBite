<?php

namespace App\Http\Controllers\Api\Analytics;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Http\Resources\StoreResource;
use App\Services\Analytics\SellerAnalyticsService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerAnalyticsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerAnalyticsService $analyticsService,
    ) {}

    /**
     * Return seller analytics overview.
     */
    public function index(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getOverview(
            $store,
            (string) $request->query('period', '30days'),
        );

        return $this->successResponse([
            'store' => StoreResource::make($data['store'])->resolve(),
            'period' => $data['period'],
            'metrics' => [
                'total_sales' => (float) $data['totalSales'],
                'sales_growth' => $data['salesGrowth'],
                'unique_visitors' => $data['uniqueVisitors'],
                'visitor_growth' => $data['visitorGrowth'],
                'conversion_rate' => $data['conversionRate'],
                'conversion_growth' => $data['conversionGrowth'],
                'mini_sales_30' => $data['miniSales30'],
                'mini_sales_7' => $data['miniSales7'],
                'mini_sales_today' => $data['miniSalesToday'],
            ],
            'chart' => [
                'labels' => $data['chartLabels'],
                'revenue_data' => $data['revenueData'],
                'completed_orders_data' => $data['completedOrdersData'],
            ],
        ], 'Analitik penjualan berhasil diambil.');
    }

    /**
     * Return kitchen efficiency metrics.
     */
    public function kitchen(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getKitchenEfficiency($store);

        return $this->successResponse([
            'store' => StoreResource::make($data['store'])->resolve(),
            'avg_prep_time' => $data['avgPrepTime'],
            'slow_orders_count' => $data['slowOrdersCount'],
            'menu_efficiency' => $data['menuEfficiency'],
        ], 'Analitik efisiensi dapur berhasil diambil.');
    }

    /**
     * Return store optimization recommendations.
     */
    public function optimization(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getOptimization($store);

        return $this->successResponse([
            'store' => StoreResource::make($data['store'])->resolve(),
            'inactive_menus' => MenuResource::collection($data['inactiveMenus'])->resolve(),
            'slow_moving_menus' => MenuResource::collection($data['slowMovingMenus'])->resolve(),
        ], 'Rekomendasi optimasi toko berhasil diambil.');
    }

    /**
     * Export analytics report to CSV.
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
