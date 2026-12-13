<?php

namespace App\Http\Controllers;

use App\Domain\ShippingRates;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Payments\PaymentManager;
use App\Services\CartBag;
use App\Services\Quoter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private CartBag $cart,
        private Quoter $quoter,
        private PaymentManager $payments,
    ) {}

    public function create(Request $request): View
    {
        $quote = $this->quote($request);
        $cancelled = $request->query('annule') ? 'Le paiement a été annulé. Vous pouvez réessayer.' : null;

        return view('checkout', [
            'summary' => $quote['summary'],
            'couponError' => $quote['error'],
            'provinces' => ShippingRates::current()['provinces'],
            'cancelled' => $cancelled,
        ]);
    }

    public function store(Request $request): RedirectResponse|View
    {
        if ($request->input('intent') === 'quote') {
            return redirect()->route('checkout')->withInput();
        }
        if ($this->cart->lines() === []) {
            return redirect()->route('cart')->withErrors(['cart' => 'Votre panier est vide.']);
        }

        $provinces = array_column(ShippingRates::current()['provinces'], 'name');
        $data = $request->validate([
            'email' => ['required', 'email'],
            'create_account' => ['nullable', 'boolean'],
            'password' => ['nullable', 'required_if:create_account,1', 'string', 'min:6'],
            'firstname' => ['required', 'string', 'max:120'],
            'lastname' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'street' => ['required', 'string', 'max:180'],
            'street2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:120'],
            'postcode' => ['required', 'string', 'max:20'],
            'province' => ['required', Rule::in($provinces)],
            'phone' => ['required', 'string', 'max:40'],
            'nif' => ['nullable', 'string', 'max:40'],
            'shipping' => ['required', Rule::in(['pickup', 'home'])],
            'payment' => ['required', Rule::in(['banktransfer', 'cashondelivery', 'paypal', 'card', 'bizum'])],
            'comment' => ['nullable', 'string', 'max:2000'],
            'newsletter' => ['nullable', 'boolean'],
            'terms' => ['accepted'],
            'coupon' => ['nullable', 'string', 'max:40'],
        ], [
            'terms.accepted' => 'Veuillez accepter les conditions générales.',
            'password.required_if' => 'Le mot de passe doit contenir au moins 6 caractères.',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
        ]);

        try {
            $summary = $this->quoter->price($this->cart->lines(), [
                'province' => $data['province'],
                'shippingCode' => $data['shipping'],
                'coupon' => $data['coupon'] ?? '',
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['coupon' => $exception->getMessage()]);
        }

        $email = strtolower($data['email']);
        $user = $this->maybeCreateAccount($request, $data, $email);

        $offline = in_array($data['payment'], ['banktransfer', 'cashondelivery'], true);
        $order = Order::query()->create([
            'number' => Order::nextNumber(),
            'user_id' => $user?->id ?? Auth::id(),
            'email' => $email,
            'firstname' => $data['firstname'],
            'lastname' => $data['lastname'],
            'company' => $data['company'] ?? null,
            'street' => $data['street'],
            'street2' => $data['street2'] ?? null,
            'city' => $data['city'],
            'postcode' => $data['postcode'],
            'province' => $data['province'],
            'phone' => $data['phone'],
            'nif' => $data['nif'] ?? null,
            'comment' => $data['comment'] ?? null,
            'newsletter' => $request->boolean('newsletter'),
            'coupon_code' => $summary['coupon'],
            'items_ht' => $summary['itemsHt'],
            'discount_ht' => $summary['discountHt'],
            'shipping_code' => $summary['shipping']['code'],
            'shipping_title' => $summary['shipping']['title'],
            'shipping_carrier' => $summary['shipping']['carrier'],
            'shipping_amount' => $summary['shipping']['amount'],
            'ship_ht' => $summary['shipHt'],
            'tax' => $summary['tax'],
            'total' => $summary['total'],
            'payment_method' => $data['payment'],
            'payment_mode' => $offline ? 'offline' : 'demo',
            'bank_holder' => $data['payment'] === 'banktransfer' ? config('shop.bank.holder') : null,
            'bank_iban' => $data['payment'] === 'banktransfer' ? config('shop.bank.iban') : null,
            'bank_bic' => $data['payment'] === 'banktransfer' ? config('shop.bank.bic') : null,
            'status' => $offline ? 'en attente de paiement' : 'en cours',
        ]);

        $products = Product::query()->whereIn('slug', collect($summary['lines'])->pluck('slug'))->get()->keyBy('slug');
        foreach ($summary['lines'] as $line) {
            $order->items()->create([
                'product_id' => $products->get($line['slug'])?->id,
                'slug' => $line['slug'],
                'sku' => $line['sku'],
                'name' => $line['name'],
                'qty' => $line['qty'],
                'unit_price' => $line['unitPrice'],
                'line_ttc' => $line['lineTtc'],
                'variant_id' => $line['variantId'],
                'variant_label' => $line['variantLabel'],
            ]);
        }

        $this->cart->clear();
        session([
            'checkout_email' => $email,
            'last_order_number' => $order->number,
        ]);

        try {
            $result = $this->payments->start($data['payment'], $order, $request->getSchemeAndHttpHost());
        } catch (Throwable $exception) {
            $order->update(['status' => 'en attente de paiement', 'payment_mode' => 'error']);

            return redirect()->route('checkout.confirmation', ['order' => $order->number])
                ->with('error', $exception->getMessage());
        }

        $status = match ($result->mode) {
            'demo' => 'payée (démonstration)',
            'offline' => 'en attente de paiement',
            default => 'en attente du prestataire',
        };
        $order->update([
            'payment_mode' => $result->mode,
            'payment_reference' => $result->reference,
            'status' => $status,
        ]);

        if ($result->mode === 'redirect' && $result->url) {
            return redirect()->away($result->url);
        }
        if ($result->mode === 'form' && $result->form) {
            session(['payment_form' => $result->form]);

            return redirect()->route('checkout.payment');
        }

        return redirect()->route('checkout.confirmation', ['order' => $order->number]);
    }

    public function confirmation(Request $request): View
    {
        $number = (string) $request->query('order', session('last_order_number', ''));
        $email = (string) (session('checkout_email') ?: $request->query('email', ''));
        $order = $this->visibleOrder($number, $email);

        return view('confirmation', [
            'order' => $order,
            'number' => $number,
            'email' => $email,
            'error' => $order || $number === '' ? null : 'Indiquez l\'e-mail utilisé pour la commande afin d\'afficher le récapitulatif.',
        ]);
    }

    public function lookup(Request $request): View
    {
        $data = $request->validate([
            'order' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);
        $order = $this->visibleOrder($data['order'], $data['email'], strict: true);
        if ($order) {
            session(['checkout_email' => strtolower($data['email']), 'last_order_number' => $order->number]);
        }

        return view('confirmation', [
            'order' => $order,
            'number' => $data['order'],
            'email' => $data['email'],
            'error' => $order ? null : ($this->orderExists($data['order']) ? 'Indiquez l\'e-mail de la commande.' : 'Commande introuvable'),
        ]);
    }

    public function paymentForm(): View|RedirectResponse
    {
        $form = session('payment_form');
        if (! is_array($form) || empty($form['endpoint'])) {
            return redirect()->route('checkout');
        }

        return view('payment-form', ['form' => $form]);
    }

    public function paypalReturn(Request $request): RedirectResponse
    {
        $number = (string) $request->query('order');
        $order = Order::query()->where('number', $number)->first();
        if (! $order) {
            return redirect()->route('checkout')->withErrors(['payment' => 'Commande introuvable']);
        }
        $paypalId = (string) ($request->query('token') ?: $order->payment_reference);
        try {
            if ($paypalId !== '' && config('shop.payment_driver') === 'live') {
                $this->payments->paypal()->capture($paypalId);
            }
            $order->update(['status' => 'payée', 'payment_mode' => 'redirect']);
        } catch (Throwable $exception) {
            return redirect()->route('checkout.confirmation', ['order' => $order->number])
                ->with('error', $exception->getMessage());
        }

        session(['checkout_email' => $order->email, 'last_order_number' => $order->number]);

        return redirect()->route('checkout.confirmation', ['order' => $order->number, 'paid' => 1]);
    }

    public function redsysNotify(Request $request): Response
    {
        return response('OK', 200);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function maybeCreateAccount(Request $request, array $data, string $email): ?User
    {
        if (! $request->boolean('create_account')) {
            return Auth::user();
        }
        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            if (! Auth::attempt(['email' => $email, 'password' => $data['password']])) {
                throw ValidationException::withMessages([
                    'email' => 'Un compte existe déjà avec cet e-mail.',
                ]);
            }
            $this->cart->hydrateWishlist($existing);

            return $existing;
        }

        $user = User::query()->create([
            'name' => trim($data['firstname'].' '.$data['lastname']),
            'email' => $email,
            'password' => $data['password'],
        ]);
        Auth::login($user);
        $this->cart->hydrateWishlist($user);

        return $user;
    }

    private function visibleOrder(string $number, string $email, bool $strict = false): ?Order
    {
        if ($number === '') {
            return null;
        }
        $order = Order::query()->with('items')->where('number', $number)->first();
        if (! $order) {
            return null;
        }
        $email = strtolower(trim($email));
        $owns = $email !== '' && strtolower($order->email) === $email;
        $sessionMatch = session('last_order_number') === $order->number && strtolower((string) session('checkout_email')) === strtolower($order->email);
        $authMatch = Auth::check() && strtolower((string) Auth::user()->email) === strtolower($order->email);
        if ($strict) {
            return $owns ? $order : null;
        }

        return ($owns || $sessionMatch || $authMatch) ? $order : null;
    }

    private function orderExists(string $number): bool
    {
        return Order::query()->where('number', $number)->exists();
    }

    /**
     * @return array{summary: array<string, mixed>|null, error: string|null}
     */
    private function quote(Request $request): array
    {
        if ($this->cart->lines() === []) {
            return ['summary' => null, 'error' => null];
        }
        $province = (string) old('province', 'Castellon');
        $shipping = (string) old('shipping', 'pickup');
        $coupon = (string) old('coupon', $request->query('coupon', ''));
        try {
            return [
                'summary' => $this->quoter->price($this->cart->lines(), [
                    'province' => $province,
                    'shippingCode' => $shipping,
                    'coupon' => $coupon,
                ]),
                'error' => null,
            ];
        } catch (InvalidArgumentException $exception) {
            return [
                'summary' => $this->quoter->price($this->cart->lines(), [
                    'province' => $province,
                    'shippingCode' => $shipping,
                    'coupon' => '',
                ]),
                'error' => $exception->getMessage(),
            ];
        }
    }
}
