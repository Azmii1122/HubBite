<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStoreRequest;
use App\Http\Requests\Admin\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use App\Services\Store\AdminStoreService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminStoreController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminStoreService $storeService,
    ) {}

    /**
     * List all registered stores with search, filter, pagination, and summary counts.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $result = $this->storeService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['stores'],
            StoreResource::class,
            'Daftar toko seller berhasil diambil.',
            [
                'status_counts' => $result['statusCounts'],
            ],
        );
    }

    /**
     * Manually create a new store.
     */
    public function store(StoreStoreRequest $request): JsonResponse
    {
        $store = $this->storeService->create(
            $request->validated(),
            $request->file('avatar'),
            $request->file('banner_image'),
        );

        return $this->createdResponse(
            StoreResource::make($store)->resolve(),
            "Toko '{$store->store_name}' berhasil ditambahkan.",
        );
    }

    /**
     * Show detailed store information including owner and summary counts.
     */
    public function show(Store $store): JsonResponse
    {
        $detail = $this->storeService->detail($store);

        return $this->successResponse(
            array_merge(StoreResource::make($detail['store'])->resolve(), [
                'active_menus_count' => $detail['activeMenusCount'],
                'completed_orders_count' => $detail['completedOrdersCount'],
            ]),
            'Detail informasi toko berhasil diambil.',
        );
    }

    /**
     * Update an existing store.
     */
    public function update(UpdateStoreRequest $request, Store $store): JsonResponse
    {
        $updated = $this->storeService->update(
            $store,
            $request->validated(),
            $request->file('avatar'),
            $request->file('banner_image'),
        );

        return $this->successResponse(
            StoreResource::make($updated)->resolve(),
            "Data toko '{$updated->store_name}' berhasil diperbarui.",
        );
    }

    /**
     * Delete a store.
     */
    public function destroy(Store $store): JsonResponse
    {
        $storeName = $this->storeService->delete($store);

        return $this->successResponse(
            null,
            "Toko '{$storeName}' berhasil dihapus dari sistem.",
        );
    }
}
