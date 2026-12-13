<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private CartBag $cart) {}

    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'E-mail ou mot de passe incorrect.',
            ]);
        }
        $request->session()->regenerate();
        $this->cart->hydrateWishlist($request->user());

        return redirect()->intended(route('account'));
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Indiquez un nom, un e-mail et un mot de passe d\'au moins 6 caractères.',
            'email.required' => 'Indiquez un nom, un e-mail et un mot de passe d\'au moins 6 caractères.',
            'password.required' => 'Indiquez un nom, un e-mail et un mot de passe d\'au moins 6 caractères.',
            'password.min' => 'Indiquez un nom, un e-mail et un mot de passe d\'au moins 6 caractères.',
            'email.unique' => 'Un compte existe déjà avec cet e-mail.',
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        $this->cart->hydrateWishlist($user);

        return redirect()->route('account');
    }

    public function forgotForm(): View
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        if (config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host'))) {
            Password::sendResetLink(['email' => strtolower($data['email'])]);

            return back()->with('status', 'Si un compte existe pour cet e-mail, un lien de réinitialisation a été envoyé.');
        }

        return back()->with('status', 'En mode démonstration, aucun e-mail n\'est envoyé. Le compte de démonstration est demo@boutique-biomasse.fr / demo1234. Branchez MAIL_MAILER=smtp pour activer la réinitialisation.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
