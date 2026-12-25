<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Store\StoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
    ) {}

    /**
     * Update store operational status (open/closed).
     */
    public function updateStatus(Request $request): JsonResponse|RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'store_status' => ['required', 'in:open,closed'],
        ]);

        $result = $this->storeService->updateStatus($store, $validated['store_status']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'store_status' => $result['store']->store_status,
            ]);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Update store crowd status (low/medium/high).
     */
    public function updateCrowd(Request $request): JsonResponse|RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'crowd_status' => ['required', 'in:low,medium,high'],
        ]);

        $result = $this->storeService->updateCrowd($store, $validated['crowd_status']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'crowd_status' => $result['store']->crowd_status,
            ]);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Toggle Go Live operational state.
     */
    public function goLive(Request $request): JsonResponse|RedirectResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $result = $this->storeService->toggleGoLive($store);

        if (! $result['success']) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'is_live' => false,
                    'message' => $result['message'],
                    'reasons' => $result['reasons'],
                ], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_live' => $result['is_live'],
                'message' => $result['message'],
            ]);
        }

        return back()->with($result['is_live'] ? 'success' : 'warning', $result['message']);
    }
}
