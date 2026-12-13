<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function create(): View
    {
        return view('tracking', [
            'order' => null,
            'error' => null,
            'number' => '',
            'email' => '',
        ]);
    }

    public function show(Request $request): View
    {
        $data = $request->validate([
            'number' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);
        $order = Order::query()->with('items')->where('number', $data['number'])->first();
        $error = null;
        if (! $order) {
            $error = 'Commande introuvable';
        } elseif (strtolower($order->email) !== strtolower($data['email'])) {
            $order = null;
            $error = 'Indiquez l\'e-mail de la commande.';
        }

        return view('tracking', [
            'order' => $order,
            'error' => $error,
            'number' => $data['number'],
            'email' => $data['email'],
        ]);
    }
}
