<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\SellerOrderService;
use App\Services\Store\StoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
        private readonly SellerOrderService $orderService,
    ) {}

    /**
     * Display a listing of orders with rich filters and statistics.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $data = $this->orderService->listForStore($store, $request->query());

        return view('seller.orders.index', array_merge(['store' => $store], $data));
    }

    /**
     * Display the specified order details.
     */
    public function show(Request $request, Order $order): View|JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $order = $this->orderService->showForStore($store, $order);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'order' => $order,
            ]);
        }

        return view('seller.orders.show', compact('store', 'order'));
    }

    /**
     * Update order status following valid state transitions.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:cooking,ready,completed,declined,cancelled'],
            'decline_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->orderService->updateStatus(
            $store,
            $order,
            $validated['status'],
            $validated['decline_reason'] ?? null,
        );

        if (! $result['success']) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $result['message']], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'order_id' => $result['order']->id,
                'order_status' => $result['order']->order_status,
                'message' => $result['message'],
            ]);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Export order history to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return $this->orderService->exportCsv($store, $request->query());
    }
}
