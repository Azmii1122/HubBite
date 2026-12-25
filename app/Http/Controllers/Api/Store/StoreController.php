<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreResource;
use App\Services\Store\StoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreService $storeService,
    ) {}

    /**
     * Show the authenticated seller's store details & settings.
     */
    public function show(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return $this->successResponse(
            StoreResource::make($store)->resolve(),
            'Data toko berhasil diambil.',
        );
    }

    /**
     * Update store operational status (open/closed).
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'store_status' => ['required', 'in:open,closed'],
        ]);

        $result = $this->storeService->updateStatus($store, $validated['store_status']);

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Update store crowd status (low/medium/high).
     */
    public function updateCrowd(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'crowd_status' => ['required', 'in:low,medium,high'],
        ]);

        $result = $this->storeService->updateCrowd($store, $validated['crowd_status']);

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Toggle Go Live operational state.
     */
    public function goLive(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());
        $result = $this->storeService->toggleGoLive($store);

        if (! $result['success']) {
            return $this->errorResponse(
                $result['message'],
                422,
                ['reasons' => $result['reasons']],
            );
        }

        return $this->successResponse(
            StoreResource::make($result['store'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Update store profile settings.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'contact' => ['required', 'string', 'max:50'],
            'opening_time' => ['required', 'string', 'max:10'],
            'closing_time' => ['required', 'string', 'max:10'],
        ]);

        $updatedStore = $this->storeService->updateSettings($store, $validated);

        return $this->successResponse(
            StoreResource::make($updatedStore)->resolve(),
            'Informasi toko berhasil disimpan dan diperbarui.',
        );
    }
}
