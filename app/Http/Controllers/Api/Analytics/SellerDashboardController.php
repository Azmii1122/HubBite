<?php

namespace App\Http\Controllers\Api\Analytics;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\StoreResource;
use App\Services\Analytics\SellerAnalyticsService;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerDashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerAnalyticsService $analyticsService,
    ) {}

    /**
     * Return seller dashboard metrics, sales trend, and active kitchen queues.
     */
    public function index(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->analyticsService->getDashboardData(
            $store,
            (string) $request->query('trend_period', '7days'),
        );

        return $this->successResponse([
            'greeting' => $data['greeting'],
            'store' => StoreResource::make($data['store'])->resolve(),
            'summary' => [
                'today_revenue' => (float) $data['todayRevenue'],
                'revenue_change_percent' => $data['revenueChangePercent'],
                'today_orders_count' => $data['todayOrdersCount'],
                'in_progress_count' => $data['inProgressCount'],
                'dine_in_count' => $data['dineInCount'],
                'occupied_tables_count' => $data['occupiedTablesCount'],
                'summary_accepted_today' => $data['summaryAcceptedToday'],
            ],
            'sales_trend' => [
                'period' => $data['salesTrendPeriod'],
                'labels' => $data['trendLabels'],
                'values' => $data['trendValues'],
            ],
            'best_selling' => $data['bestSelling'],
            'queues' => [
                'new' => OrderResource::collection($data['newOrders'])->resolve(),
                'cooking' => OrderResource::collection($data['cookingOrders'])->resolve(),
                'ready' => OrderResource::collection($data['readyOrders'])->resolve(),
                'recent_completed' => OrderResource::collection($data['recentCompleted'])->resolve(),
            ],
        ], 'Dashboard seller berhasil diambil.');
    }
}
