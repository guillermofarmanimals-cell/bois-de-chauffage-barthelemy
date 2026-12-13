<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CartBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private CartBag $cart) {}

    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password']])) {
            return back()->withErrors(['email' => 'E-mail ou mot de passe incorrect.'])->onlyInput('email');
        }

        if (! $request->user()->is_admin) {
            Auth::logout();

            return back()->withErrors(['email' => 'Ce compte n\'a pas accès à l\'administration.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $this->cart->hydrateWishlist($request->user());

        return redirect()->route('admin.dashboard');
    }
}
