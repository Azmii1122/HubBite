<?php

namespace App\Http\Controllers\Api\Voucher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVoucherRequest;
use App\Http\Requests\Admin\UpdateVoucherRequest;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use App\Services\Voucher\VoucherService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminVoucherController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly VoucherService $voucherService,
    ) {}

    /**
     * List vouchers with search, active/inactive filter, pagination, and status counts.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $result = $this->voucherService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
            $perPage,
        );

        return $this->paginatedResponse(
            $result['vouchers'],
            VoucherResource::class,
            'Daftar voucher berhasil diambil.',
            [
                'status_counts' => $result['statusCounts'],
                'discount_types' => $result['discountTypes'],
            ],
        );
    }

    /**
     * Generate a unique voucher code.
     */
    public function generateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prefix' => ['nullable', 'string', 'max:10'],
            'length' => ['nullable', 'integer', 'min:4', 'max:16'],
        ]);

        $code = $this->voucherService->generateUniqueCode(
            (string) ($validated['prefix'] ?? 'HB'),
            (int) ($validated['length'] ?? 8),
        );

        return $this->successResponse(
            ['code' => $code],
            'Kode voucher unik berhasil dibuat.',
        );
    }

    /**
     * Create a new voucher.
     */
    public function store(StoreVoucherRequest $request): JsonResponse
    {
        $voucher = $this->voucherService->create($request->user(), $request->validated());

        return $this->createdResponse(
            VoucherResource::make($voucher)->resolve(),
            "Voucher '{$voucher->code}' berhasil dibuat.",
        );
    }

    /**
     * Show a single voucher detail.
     */
    public function show(Voucher $voucher): JsonResponse
    {
        return $this->successResponse(
            VoucherResource::make($voucher->load('creator'))->resolve(),
            'Detail voucher berhasil diambil.',
        );
    }

    /**
     * Update an existing voucher.
     */
    public function update(UpdateVoucherRequest $request, Voucher $voucher): JsonResponse
    {
        $updated = $this->voucherService->update($voucher, $request->validated());

        return $this->successResponse(
            VoucherResource::make($updated)->resolve(),
            "Voucher '{$updated->code}' berhasil diperbarui.",
        );
    }

    /**
     * Toggle active status of a voucher.
     */
    public function toggle(Voucher $voucher): JsonResponse
    {
        $result = $this->voucherService->toggleActive($voucher);

        return $this->successResponse(
            VoucherResource::make($result['voucher'])->resolve(),
            $result['message'],
        );
    }

    /**
     * Delete a voucher.
     */
    public function destroy(Voucher $voucher): JsonResponse
    {
        $code = $this->voucherService->delete($voucher);

        return $this->successResponse(
            null,
            "Voucher '{$code}' berhasil dihapus dari sistem.",
        );
    }
}
