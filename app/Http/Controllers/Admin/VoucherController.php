<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVoucherRequest;
use App\Http\Requests\Admin\UpdateVoucherRequest;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        private readonly VoucherService $voucherService,
    ) {}

    /**
     * Display a listing of vouchers with search and active/inactive filter.
     */
    public function index(Request $request): View
    {
        $data = $this->voucherService->list(
            (string) $request->query('search', ''),
            (string) $request->query('status', 'semua'),
        );

        return view('admin.vouchers.index', $data);
    }

    /**
     * Show the form for creating/generating a new voucher.
     */
    public function create(): View
    {
        $discountTypes = Voucher::discountTypes();
        $suggestedCode = $this->voucherService->generateUniqueCode();

        return view('admin.vouchers.create', compact('discountTypes', 'suggestedCode'));
    }

    /**
     * Store a newly created voucher in storage.
     */
    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $voucher = $this->voucherService->create($request->user(), $request->validated());

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Voucher '{$voucher->code}' ({$voucher->name}) berhasil dibuat.");
    }

    /**
     * Show the form for editing the specified voucher.
     */
    public function edit(Voucher $voucher): View
    {
        $discountTypes = Voucher::discountTypes();

        return view('admin.vouchers.edit', compact('voucher', 'discountTypes'));
    }

    /**
     * Update the specified voucher in storage.
     */
    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $updated = $this->voucherService->update($voucher, $request->validated());

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Voucher '{$updated->code}' berhasil diperbarui.");
    }

    /**
     * Toggle voucher active status.
     */
    public function toggle(Request $request, Voucher $voucher): JsonResponse|RedirectResponse
    {
        $result = $this->voucherService->toggleActive($voucher);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'is_active' => $result['is_active'],
                'voucher' => VoucherResource::make($result['voucher'])->resolve(),
            ]);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Generate a unique voucher code for admin forms.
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

        return response()->json([
            'success' => true,
            'code' => $code,
        ]);
    }

    /**
     * Remove the specified voucher from storage.
     */
    public function destroy(Voucher $voucher): RedirectResponse
    {
        $code = $this->voucherService->delete($voucher);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Voucher '{$code}' berhasil dihapus dari sistem.");
    }
}
