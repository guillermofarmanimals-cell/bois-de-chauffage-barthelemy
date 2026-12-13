<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'products' => Product::query()->count(),
            'orders' => Order::query()->count(),
            'messages' => ContactMessage::query()->count(),
            'recentOrders' => Order::query()->latest()->limit(8)->get(),
        ]);
    }
}
