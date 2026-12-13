<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $orders = $user
            ? Order::query()->where('email', $user->email)->latest()->get()
            : collect();

        return view('account', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }
}
