<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartBag;
use App\Services\Quoter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(private CartBag $cart, private Quoter $quoter) {}

    public function index(Request $request): View
    {
        $coupon = (string) $request->query('coupon', '');
        $summary = null;
        $error = null;
        if ($this->cart->lines() !== []) {
            try {
                $summary = $this->quoter->price($this->cart->lines(), [
                    'province' => 'Castellon',
                    'shippingCode' => 'pickup',
                    'coupon' => $coupon,
                ]);
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
                $summary = $this->quoter->price($this->cart->lines(), [
                    'province' => 'Castellon',
                    'shippingCode' => 'pickup',
                    'coupon' => '',
                ]);
            }
        }

        return view('cart', [
            'summary' => $summary,
            'coupon' => $coupon,
            'error' => $error,
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:999'],
            'variant_id' => ['nullable', 'string'],
        ]);
        $product = Product::query()->with('variants')->where('slug', $data['slug'])->first();
        if (! $product) {
            return back()->withErrors(['cart' => 'Produit introuvable.']);
        }
        if ($product->variants->isNotEmpty() && empty($data['variant_id'])) {
            return redirect()->route('product', $product)->withErrors(['cart' => 'Choisissez une option.']);
        }

        $this->cart->add($product->slug, $data['variant_id'] ?? null, (int) ($data['qty'] ?? 1));

        return back()->with('status', 'Ajouté au panier.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'qty' => ['required', 'integer', 'min:0', 'max:999'],
            'variant_id' => ['nullable', 'string'],
        ]);
        $this->cart->setQty($data['slug'], $data['variant_id'] ?? null, (int) $data['qty']);

        return redirect()->route('cart');
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'variant_id' => ['nullable', 'string'],
        ]);
        $this->cart->remove($data['slug'], $data['variant_id'] ?? null);

        return redirect()->route('cart');
    }
}
