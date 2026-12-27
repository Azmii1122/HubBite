<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\AdminOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly AdminOrderService $orderService,
    ) {}

    /**
     * Display admin order management page.
     */
    public function index(Request $request): View
    {
        $data = $this->orderService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
        );

        return view('admin.orders.index', $data);
    }

    /**
     * Store a manually created order from Admin panel.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'store_id' => ['nullable', 'exists:stores,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'order_status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))],
            'delivery_address' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->orderService->create($validated);

        if (! $result['success']) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $result['message']], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $result['order'],
            ], 201);
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', $result['message']);
    }

    /**
     * Update order details or status from Admin panel.
     */
    public function update(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['sometimes', 'string', 'max:150'],
            'total_price' => ['sometimes', 'numeric', 'min:0'],
            'order_status' => ['sometimes', Rule::in(array_keys(Order::statusLabels()))],
            'status' => ['sometimes', Rule::in(array_keys(Order::statusLabels()))],
            'payment_status' => ['sometimes', Rule::in(['pending', 'paid', 'failed'])],
        ]);

        $updatedOrder = $this->orderService->update($order, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $updatedOrder,
            ]);
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', "Pesanan {$updatedOrder->order_code} berhasil diperbarui.");
    }

    /**
     * Delete an order from Admin panel.
     */
    public function destroy(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $orderCode = $this->orderService->delete($order);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dihapus',
            ]);
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', "Pesanan {$orderCode} berhasil dihapus.");
    }
}
