<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'name.required' => 'Le nom, l\'e-mail et le message sont obligatoires.',
            'email.required' => 'Le nom, l\'e-mail et le message sont obligatoires.',
            'message.required' => 'Le nom, l\'e-mail et le message sont obligatoires.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
        ]);

        ContactMessage::query()->create($data);
        $sent = config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host'));

        return back()->with('status', $sent
            ? 'Message envoyé. Nous vous répondrons rapidement.'
            : 'Message enregistré. L\'envoi d\'e-mail n\'est pas configuré (MAIL_MAILER) : le service client le retrouvera dans l\'administration.');
    }
}
