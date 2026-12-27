<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStoreRequest;
use App\Http\Requests\Admin\UpdateStoreRequest;
use App\Models\Store;
use App\Services\Store\AdminStoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function __construct(
        private readonly AdminStoreService $storeService,
    ) {}

    /**
     * Display a listing of all registered stores for moderation.
     */
    public function index(Request $request): View
    {
        $data = $this->storeService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
        );

        return view('admin.stores.index', $data);
    }

    /**
     * Show the form for manually creating a new store.
     */
    public function create(): View
    {
        $owners = $this->storeService->availableOwners();

        return view('admin.stores.create', compact('owners'));
    }

    /**
     * Store a newly created store in the database.
     */
    public function store(StoreStoreRequest $request): RedirectResponse
    {
        $store = $this->storeService->create(
            $request->validated(),
            $request->file('avatar'),
            $request->file('banner_image'),
        );

        return redirect()
            ->route('admin.stores.index')
            ->with('success', "Toko '{$store->store_name}' berhasil ditambahkan ke sistem.");
    }

    /**
     * Display detailed store and owner information.
     */
    public function show(Store $store): View
    {
        $data = $this->storeService->detail($store);

        return view('admin.stores.show', $data);
    }

    /**
     * Show the form for editing the specified store.
     */
    public function edit(Store $store): View
    {
        $store->load('user');
        $owners = $this->storeService->availableOwners($store->user_id);

        return view('admin.stores.edit', compact('store', 'owners'));
    }

    /**
     * Update the specified store in the database.
     */
    public function update(UpdateStoreRequest $request, Store $store): RedirectResponse
    {
        $updated = $this->storeService->update(
            $store,
            $request->validated(),
            $request->file('avatar'),
            $request->file('banner_image'),
        );

        return redirect()
            ->route('admin.stores.show', $updated)
            ->with('success', "Data toko '{$updated->store_name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified store from the database.
     */
    public function destroy(Store $store): RedirectResponse
    {
        $storeName = $this->storeService->delete($store);

        return redirect()
            ->route('admin.stores.index')
            ->with('success', "Toko '{$storeName}' berhasil dihapus dari sistem.");
    }
}
