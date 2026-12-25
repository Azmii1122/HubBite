<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Store\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly StoreService $storeService,
    ) {}

    /**
     * Display the store settings page.
     */
    public function index(Request $request): View
    {
        $store = $this->storeService->requireStoreForUser($request->user());

        return view('seller.settings.index', compact('store'));
    }

    /**
     * Update the store information.
     */
    public function update(Request $request): RedirectResponse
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

        $this->storeService->updateSettings($store, $validated);

        return redirect()
            ->route('seller.settings.index')
            ->with('success', 'Informasi toko berhasil disimpan dan diperbarui.');
    }
}
