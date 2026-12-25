<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Merchant\MerchantCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MerchantCatalogService $catalogService,
    ) {}

    public function index(Request $request): View
    {
        $catalog = $this->catalogService->getDashboardCatalog(
            (string) $request->query('q', ''),
        );

        return view('customer.dashboard', $catalog);
    }
}
