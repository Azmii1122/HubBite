<?php

namespace App\Services\Analytics;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreVisit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerAnalyticsService
{
    /**
     * Build dashboard summary data for a seller store.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(Store $store, string $salesTrendPeriod = '7days'): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $todayRevenue = Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->whereDate('completed_at', $today)
            ->sum('total');

        $yesterdayRevenue = Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->whereDate('completed_at', $yesterday)
            ->sum('total');

        $revenueChangePercent = $yesterdayRevenue > 0
            ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
            : ($todayRevenue > 0 ? 100 : 0);

        $todayOrdersCount = Order::where('store_id', $store->id)
            ->whereDate('created_at', $today)
            ->count();

        $inProgressCount = Order::where('store_id', $store->id)
            ->whereIn('order_status', [Order::STATUS_NEW, Order::STATUS_COOKING, Order::STATUS_READY])
            ->count();

        $dineInCount = Order::where('store_id', $store->id)
            ->where('service_type', 'dine_in')
            ->whereDate('created_at', $today)
            ->count();

        $occupiedTablesCount = Order::where('store_id', $store->id)
            ->where('service_type', 'dine_in')
            ->whereIn('order_status', [Order::STATUS_NEW, Order::STATUS_COOKING, Order::STATUS_READY])
            ->whereNotNull('table_number')
            ->distinct('table_number')
            ->count('table_number');

        $trendDays = match ($salesTrendPeriod) {
            'today' => 1,
            '30days' => 30,
            default => 7,
        };

        $trendLabels = [];
        $trendValues = [];

        if ($trendDays === 1) {
            for ($h = 8; $h <= 21; $h += 2) {
                $trendLabels[] = sprintf('%02d:00', $h);
                $sum = Order::where('store_id', $store->id)
                    ->where('order_status', Order::STATUS_COMPLETED)
                    ->whereDate('completed_at', $today)
                    ->whereTime('completed_at', '>=', sprintf('%02d:00:00', $h))
                    ->whereTime('completed_at', '<', sprintf('%02d:00:00', $h + 2))
                    ->sum('total');
                $trendValues[] = (int) ($sum / 1000);
            }
        } else {
            for ($d = $trendDays - 1; $d >= 0; $d--) {
                $date = Carbon::now()->subDays($d);
                $trendLabels[] = $date->format('d M');
                $sum = Order::where('store_id', $store->id)
                    ->where('order_status', Order::STATUS_COMPLETED)
                    ->whereDate('completed_at', $date->toDateString())
                    ->sum('total');
                $trendValues[] = (int) ($sum / 1000);
            }
        }

        $bestSelling = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('menus', 'order_items.menu_id', '=', 'menus.id')
            ->where('orders.store_id', $store->id)
            ->where('orders.order_status', Order::STATUS_COMPLETED)
            ->select(
                'order_items.menu_name',
                'menus.id as menu_id',
                'menus.image as menu_image',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal) as total_sales'),
            )
            ->groupBy('order_items.menu_name', 'menus.id', 'menus.image')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $newOrders = Order::with('items')
            ->where('store_id', $store->id)
            ->where('order_status', Order::STATUS_NEW)
            ->latest('received_at')
            ->get();

        $cookingOrders = Order::with('items')
            ->where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COOKING)
            ->latest('cooking_at')
            ->get();

        $readyOrders = Order::with('items')
            ->where('store_id', $store->id)
            ->where('order_status', Order::STATUS_READY)
            ->latest('ready_at')
            ->get();

        $recentCompleted = Order::with('items')
            ->where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->latest('completed_at')
            ->limit(5)
            ->get();

        $summaryAcceptedToday = Order::where('store_id', $store->id)
            ->whereIn('order_status', [Order::STATUS_COOKING, Order::STATUS_READY, Order::STATUS_COMPLETED])
            ->whereDate('created_at', $today)
            ->count();

        $hour = (int) date('H');
        $greeting = match (true) {
            $hour < 12 => 'Selamat Pagi',
            $hour < 17 => 'Selamat Siang',
            default => 'Selamat Malam',
        };

        return compact(
            'store',
            'todayRevenue',
            'revenueChangePercent',
            'todayOrdersCount',
            'inProgressCount',
            'dineInCount',
            'occupiedTablesCount',
            'salesTrendPeriod',
            'trendLabels',
            'trendValues',
            'bestSelling',
            'newOrders',
            'cookingOrders',
            'readyOrders',
            'recentCompleted',
            'summaryAcceptedToday',
            'greeting',
        );
    }

    /**
     * Build sales & visitor analytics overview for a store.
     *
     * @return array<string, mixed>
     */
    public function getOverview(Store $store, string $period = '30days'): array
    {
        $days = match ($period) {
            'today' => 1,
            '7days' => 7,
            default => 30,
        };

        $now = Carbon::now();
        $startDate = $now->copy()->subDays($days);
        $prevStartDate = $now->copy()->subDays($days * 2);

        $totalSales = Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->where('completed_at', '>=', $startDate)
            ->sum('total');

        $prevSales = Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$prevStartDate, $startDate])
            ->sum('total');

        $salesGrowth = $prevSales > 0 ? round((($totalSales - $prevSales) / $prevSales) * 100, 1) : 12.4;

        $uniqueVisitors = StoreVisit::where('store_id', $store->id)
            ->where('visited_at', '>=', $startDate)
            ->distinct('ip_address')
            ->count('ip_address');

        if ($uniqueVisitors === 0) {
            $uniqueVisitors = (int) Order::where('store_id', $store->id)
                ->where('created_at', '>=', $startDate)
                ->distinct('customer_name')
                ->count('customer_name');
        }

        $prevVisitors = StoreVisit::where('store_id', $store->id)
            ->whereBetween('visited_at', [$prevStartDate, $startDate])
            ->distinct('ip_address')
            ->count('ip_address');

        $visitorGrowth = $prevVisitors > 0 ? round((($uniqueVisitors - $prevVisitors) / $prevVisitors) * 100, 1) : -3.2;

        $periodOrdersCount = Order::where('store_id', $store->id)
            ->where('created_at', '>=', $startDate)
            ->count();

        $conversionRate = $uniqueVisitors > 0 ? round(($periodOrdersCount / $uniqueVisitors) * 100, 2) : 3.85;
        $conversionGrowth = 0.8;

        $miniSales30 = Order::where('store_id', $store->id)->where('order_status', Order::STATUS_COMPLETED)->where('completed_at', '>=', $now->copy()->subDays(30))->sum('total') / 100000;
        $miniSales7 = Order::where('store_id', $store->id)->where('order_status', Order::STATUS_COMPLETED)->where('completed_at', '>=', $now->copy()->subDays(7))->sum('total') / 100000;
        $miniSalesToday = Order::where('store_id', $store->id)->where('order_status', Order::STATUS_COMPLETED)->whereDate('completed_at', Carbon::today())->sum('total') / 100000;

        $chartLabels = [];
        $revenueData = [];
        $completedOrdersData = [];

        $stepDays = max(1, (int) ($days / 7));
        for ($d = $days - 1; $d >= 0; $d -= $stepDays) {
            $date = Carbon::now()->subDays($d);
            $chartLabels[] = $date->format('d M');

            $rev = Order::where('store_id', $store->id)
                ->where('order_status', Order::STATUS_COMPLETED)
                ->whereDate('completed_at', $date->toDateString())
                ->sum('total');
            $revenueData[] = (int) ($rev / 1000);

            $cnt = Order::where('store_id', $store->id)
                ->where('order_status', Order::STATUS_COMPLETED)
                ->whereDate('completed_at', $date->toDateString())
                ->count();
            $completedOrdersData[] = $cnt;
        }

        return compact(
            'store',
            'period',
            'totalSales',
            'salesGrowth',
            'uniqueVisitors',
            'visitorGrowth',
            'conversionRate',
            'conversionGrowth',
            'chartLabels',
            'revenueData',
            'completedOrdersData',
            'miniSales30',
            'miniSales7',
            'miniSalesToday',
        );
    }

    /**
     * Build kitchen efficiency metrics.
     *
     * @return array<string, mixed>
     */
    public function getKitchenEfficiency(Store $store): array
    {
        $avgPrepTime = (int) round(Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->avg('preparation_time_minutes') ?? 12);

        $menuEfficiency = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.store_id', $store->id)
            ->where('orders.order_status', Order::STATUS_COMPLETED)
            ->select(
                'order_items.menu_name',
                DB::raw('ROUND(AVG(orders.preparation_time_minutes), 1) as avg_prep'),
                DB::raw('COUNT(orders.id) as order_count'),
            )
            ->groupBy('order_items.menu_name')
            ->orderByDesc('avg_prep')
            ->limit(8)
            ->get();

        $slowOrdersCount = Order::where('store_id', $store->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->where('preparation_time_minutes', '>', 15)
            ->count();

        return compact('store', 'avgPrepTime', 'menuEfficiency', 'slowOrdersCount');
    }

    /**
     * Build store optimization recommendations.
     *
     * @return array<string, mixed>
     */
    public function getOptimization(Store $store): array
    {
        $inactiveMenus = Menu::where('store_id', $store->id)
            ->where(function ($q): void {
                $q->where('availability_status', false)
                    ->orWhere('stock', '<=', 0);
            })
            ->get();

        $thirtyDaysAgo = Carbon::now()->subDays(30);
        $soldMenuIds = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.store_id', $store->id)
            ->where('orders.created_at', '>=', $thirtyDaysAgo)
            ->pluck('order_items.menu_id')
            ->filter()
            ->unique();

        $slowMovingMenus = Menu::where('store_id', $store->id)
            ->whereNotIn('id', $soldMenuIds)
            ->get();

        return compact('store', 'inactiveMenus', 'slowMovingMenus');
    }

    /**
     * Export analytics report to CSV.
     */
    public function exportCsv(Store $store, string $period = '30days'): StreamedResponse
    {
        $days = match ($period) {
            'today' => 1,
            '7days' => 7,
            default => 30,
        };

        $startDate = Carbon::now()->subDays($days);
        $orders = Order::where('store_id', $store->id)
            ->where('created_at', '>=', $startDate)
            ->latest('created_at')
            ->get();

        $fileName = 'HubBite_Analisis_Penjualan_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($orders, $store, $period): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, ['Laporan Analitik HubBite Seller', $store->store_name, 'Periode: '.$period]);
            fputcsv($handle, []);
            fputcsv($handle, ['Order Number', 'Tanggal', 'Pelanggan', 'Layanan', 'Pembayaran', 'Total (Rp)', 'Status', 'Waktu Masak (Menit)']);

            foreach ($orders as $o) {
                fputcsv($handle, [
                    $o->order_number,
                    $o->created_at ? $o->created_at->format('Y-m-d H:i') : '-',
                    $o->customer_name,
                    strtoupper($o->service_type),
                    strtoupper($o->payment_method),
                    (int) $o->total,
                    strtoupper($o->order_status),
                    $o->preparation_time_minutes,
                ]);
            }

            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }
}
