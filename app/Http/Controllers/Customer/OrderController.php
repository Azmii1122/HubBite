<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Order\CustomerOrderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly CustomerOrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $orders = $this->orderService->listForCustomer($request->user());

        return view('customer.orders.index', compact('orders'));
    }
}
