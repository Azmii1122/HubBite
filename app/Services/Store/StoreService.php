<?php

namespace App\Services\Store;

use App\Models\Store;
use App\Models\User;

class StoreService
{
    /**
     * Resolve the store belonging to a merchant user or abort with 404.
     */
    public function requireStoreForUser(User $user): Store
    {
        $store = $user->store;

        if (! $store) {
            abort(404, 'Store tidak ditemukan untuk akun merchant ini.');
        }

        return $store;
    }

    /**
     * Update operational status (open/closed).
     *
     * @return array{store: Store, message: string}
     */
    public function updateStatus(Store $store, string $status): array
    {
        $store->update(['store_status' => $status]);

        $statusText = $status === 'open' ? 'Buka (Open)' : 'Tutup (Closed)';

        return [
            'store' => $store->fresh(),
            'message' => "Status toko berhasil diubah menjadi {$statusText}.",
        ];
    }

    /**
     * Update store crowd status (low/medium/high).
     *
     * @return array{store: Store, message: string}
     */
    public function updateCrowd(Store $store, string $crowdStatus): array
    {
        $store->update(['crowd_status' => $crowdStatus]);

        $crowdLabel = match ($crowdStatus) {
            'low' => 'Low (Sepi)',
            'medium' => 'Medium (Sedang)',
            'high' => 'High (Ramai)',
            default => $crowdStatus,
        };

        return [
            'store' => $store->fresh(),
            'message' => "Status keramaian toko berhasil diperbarui ke {$crowdLabel}.",
        ];
    }

    /**
     * Toggle Go Live operational state with requirement checks.
     *
     * @return array{success: bool, is_live: bool, store: Store, message: string, reasons: array<int, string>}
     */
    public function toggleGoLive(Store $store): array
    {
        if ($store->is_live) {
            $store->update(['is_live' => false]);

            return [
                'success' => true,
                'is_live' => false,
                'store' => $store->fresh(),
                'message' => 'Toko sekarang dalam mode Offline (Dijeda). Pesanan baru sementara tidak diterima.',
                'reasons' => [],
            ];
        }

        $check = $store->validateGoLiveRequirements();
        if (! $check['can_go_live']) {
            $reasonList = implode(' ', $check['reasons']);

            return [
                'success' => false,
                'is_live' => false,
                'store' => $store,
                'message' => "Tidak dapat Go Live: {$reasonList}",
                'reasons' => $check['reasons'],
            ];
        }

        $store->update(['is_live' => true]);

        return [
            'success' => true,
            'is_live' => true,
            'store' => $store->fresh(),
            'message' => 'Toko Anda sekarang AKTIF (Go Live)! Pelanggan dapat memesan menu Anda.',
            'reasons' => [],
        ];
    }

    /**
     * Update store profile settings.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateSettings(Store $store, array $validated): Store
    {
        $store->update($validated);

        return $store->fresh();
    }
}
