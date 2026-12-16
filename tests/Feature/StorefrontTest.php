<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_catalog_is_seeded(): void
    {
        $this->assertSame(71, Product::query()->count());
        $this->assertSame(12, Category::query()->count());
        $this->assertSame(15, Post::query()->count());
        $this->assertSame(23, Page::query()->count());
        $this->assertDatabaseHas('coupons', ['code' => 'BIENVENUE10']);
        $this->assertDatabaseHas('orders', ['number' => '10001']);
    }

    public function test_home_category_and_product_pages_show_the_catalogue(): void
    {
        $product = Product::query()->with('images')->where('slug', 'bois-de-hetre-en-sac-de-12-kg')->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Tienda Biomasa')->assertSee('Bois de chauffage');
        $this->get('/c/bois-de-chauffage')->assertOk()->assertSee('Bois de chauffage')->assertSee($product->name);
        $this->get('/p/'.$product->slug)
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($product->images->first()->src, false);
    }

    public function test_cart_checkout_charges_14_92_to_deliver_one_sack_to_madrid(): void
    {
        $this->post('/panier/ajouter', ['slug' => 'bois-de-hetre-en-sac-de-12-kg', 'qty' => 1])
            ->assertRedirect();
        $this->get('/panier')->assertOk()->assertSee('Bois de hêtre');

        $this->post('/commande', $this->checkout([
            'province' => 'France',
            'city' => 'Paris',
            'postcode' => '75001',
            'shipping' => 'home',
            'payment' => 'banktransfer',
        ]))->assertRedirect();

        $order = Order::query()->where('email', 'acheteur@example.fr')->first();
        $this->assertNotNull($order);
        $this->assertEquals(0, (float) $order->shipping_amount);
        $this->assertSame('Livraison gratuite en France, en 3 à 5 jours ouvrés', $order->shipping_title);
        $this->assertSame('en attente de paiement', $order->status);
        $this->get('/commande/confirmation?order='.$order->number)
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('3 à 5 jours ouvrés');
    }

    public function test_welcome_coupon_discounts_the_order(): void
    {
        $this->post('/panier/ajouter', ['slug' => 'bois-de-hetre-en-sac-de-12-kg', 'qty' => 1]);
        $this->post('/commande', $this->checkout([
            'email' => 'promo@example.fr',
            'coupon' => 'BIENVENUE10',
            'shipping' => 'pickup',
        ]))->assertRedirect();

        $order = Order::query()->where('email', 'promo@example.fr')->firstOrFail();
        $this->assertEquals(0.83, (float) $order->discount_ht);
        $this->assertSame('BIENVENUE10', $order->coupon_code);
    }

    public function test_unknown_coupon_is_rejected(): void
    {
        $this->post('/panier/ajouter', ['slug' => 'bois-de-hetre-en-sac-de-12-kg', 'qty' => 1]);
        $this->from('/commande')->post('/commande', $this->checkout(['coupon' => 'INCONNU']))
            ->assertRedirect('/commande')
            ->assertSessionHasErrors('coupon');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_customer_can_register_and_log_in(): void
    {
        $this->post('/compte/inscription', [
            'name' => 'Marie Dupont',
            'email' => 'marie@example.fr',
            'password' => 'secret6',
        ])->assertRedirect('/compte');

        $this->get('/compte')->assertOk()->assertSee('Marie Dupont');
        $this->post('/compte/deconnexion')->assertRedirect('/');

        $this->post('/compte/connexion', [
            'email' => 'demo@boutique-biomasse.fr',
            'password' => 'demo1234',
        ])->assertRedirect('/compte');
        $this->get('/compte')->assertOk()->assertSee('10001');
    }

    public function test_order_tracking_requires_the_email(): void
    {
        $this->post('/commande/suivi', [
            'number' => '10001',
            'email' => 'demo@boutique-biomasse.fr',
        ])->assertOk()->assertSee('10001')->assertSee('payée (démonstration)');

        $this->post('/commande/suivi', [
            'number' => '10001',
            'email' => 'autre@example.fr',
        ])->assertOk()->assertSee("Indiquez l'e-mail de la commande.");
    }

    public function test_search_wishlist_compare_and_contact(): void
    {
        $this->get('/recherche?q=hêtre')->assertOk()->assertSee('Bois de hêtre');

        $this->post('/favoris', ['slug' => 'bois-de-hetre-en-sac-de-12-kg']);
        $this->get('/favoris')->assertOk()->assertSee('Bois de hêtre');

        $this->post('/comparer', ['slug' => 'bois-de-hetre-en-sac-de-12-kg']);
        $this->get('/comparer')->assertOk()->assertSee('Bois de hêtre');

        $this->post('/contact', [
            'name' => 'Paul',
            'email' => 'paul@example.fr',
            'message' => 'Question sur une palette.',
        ])->assertRedirect();
        $this->assertDatabaseHas('contact_messages', ['email' => 'paul@example.fr']);
    }

    public function test_admin_is_protected_and_can_update_an_order(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');

        $this->post('/compte/connexion', [
            'email' => 'demo@boutique-biomasse.fr',
            'password' => 'demo1234',
        ]);
        $this->get('/admin')->assertForbidden();
        $this->post('/compte/deconnexion');

        $this->post('/admin/connexion', [
            'email' => 'admin@boutique-biomasse.fr',
            'password' => 'admin1234',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertOk()->assertSee('Tableau de bord');
        $this->get('/admin/produits')->assertOk()->assertSee('Bois de hêtre');
        $this->patch('/admin/commandes/10001', ['status' => 'expédiée'])->assertRedirect();
        $this->assertSame('expédiée', Order::query()->where('number', '10001')->value('status'));
    }

    public function test_blog_and_legal_page_render(): void
    {
        $this->get('/blog')->assertOk()->assertSee('Actualités');
        $this->get('/info/conditions-generales')->assertOk()->assertSee('Conditions');
    }

    private function checkout(array $overrides = []): array
    {
        return array_merge([
            'email' => 'acheteur@example.fr',
            'firstname' => 'Anne',
            'lastname' => 'Martin',
            'street' => '1 place du Bourg',
            'city' => 'Saint-Juéry',
            'postcode' => '12550',
            'province' => 'France',
            'phone' => '600000000',
            'shipping' => 'pickup',
            'payment' => 'card',
            'terms' => '1',
            'intent' => 'place',
        ], $overrides);
    }
}
