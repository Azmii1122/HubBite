<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Merchant\MerchantCatalogService;
use Illuminate\View\View;

class MerchantController extends Controller
{
    public function __construct(
        private readonly MerchantCatalogService $catalogService,
    ) {}

    public function show(string $slug): View
    {
        $detail = $this->catalogService->getMerchantDetail($slug, strict: false);

        return view('customer.warung.show', $detail);
    }
}
