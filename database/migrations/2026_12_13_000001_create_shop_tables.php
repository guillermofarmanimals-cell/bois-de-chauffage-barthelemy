<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->longText('value');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('source_slug')->nullable();
            $table->string('name');
            $table->string('menu')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('banner')->nullable();
            $table->longText('description_html')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('source_slug')->nullable();
            $table->string('source_url')->nullable();
            $table->string('sku')->nullable()->index();
            $table->string('name');
            $table->string('name_es')->nullable();
            $table->decimal('price', 12, 4)->default(0);
            $table->boolean('in_stock')->default(true);
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->longText('short_html')->nullable();
            $table->longText('description_html')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->decimal('ship_qty1', 8, 2)->nullable();
            $table->boolean('force_pallet')->default(false);
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('src');
            $table->string('alt')->nullable();
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('product_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->decimal('unit_price', 12, 4);
            $table->unsignedInteger('savings_percent')->default(0);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('external_id');
            $table->string('sku')->nullable();
            $table->string('attribute')->nullable();
            $table->string('label');
            $table->decimal('price', 12, 4);
            $table->json('images')->nullable();
            $table->decimal('ship_qty1', 8, 2)->nullable();
            $table->boolean('force_pallet')->default(false);
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->text('value')->nullable();
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('product_related', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->primary(['product_id', 'related_product_id']);
        });

        Schema::create('home_products', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->primary('product_id');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('author');
            $table->text('text');
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('source_slug')->nullable();
            $table->string('title');
            $table->longText('html')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('source_slug')->nullable();
            $table->string('title');
            $table->string('date_label')->nullable();
            $table->string('image')->nullable();
            $table->json('tags')->nullable();
            $table->longText('html')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->default('percent');
            $table->decimal('amount', 8, 2);
            $table->boolean('active')->default(true);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->char('zone', 1);
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('shipping_weight_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('max_kg', 8, 2)->nullable();
            $table->decimal('amount', 8, 2);
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('shipping_surcharges', function (Blueprint $table) {
            $table->id();
            $table->string('rate_table');
            $table->decimal('base_amount', 8, 2);
            $table->decimal('extra', 8, 2);
            $table->unsignedInteger('position')->default(0);
        });

        Schema::create('shipping_zone_scales', function (Blueprint $table) {
            $table->char('zone', 1)->primary();
            $table->decimal('multiplier', 8, 2);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->index();
            $table->string('firstname');
            $table->string('lastname');
            $table->string('company')->nullable();
            $table->string('street');
            $table->string('street2')->nullable();
            $table->string('city');
            $table->string('postcode');
            $table->string('province');
            $table->string('country')->default('ES');
            $table->string('phone');
            $table->string('nif')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('newsletter')->default(false);
            $table->string('coupon_code')->nullable();
            $table->decimal('items_ht', 12, 2)->default(0);
            $table->decimal('discount_ht', 12, 2)->default(0);
            $table->string('shipping_code');
            $table->string('shipping_title');
            $table->string('shipping_carrier')->nullable();
            $table->decimal('shipping_amount', 12, 2)->default(0);
            $table->decimal('ship_ht', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('payment_method');
            $table->string('payment_mode')->default('demo');
            $table->string('payment_reference')->nullable();
            $table->string('bank_holder')->nullable();
            $table->string('bank_iban')->nullable();
            $table->string('bank_bic')->nullable();
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->nullable();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->unsignedInteger('qty');
            $table->decimal('unit_price', 12, 4);
            $table->decimal('line_ttc', 12, 2);
            $table->string('variant_id')->nullable();
            $table->string('variant_label')->nullable();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');
            $table->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('shipping_zone_scales');
        Schema::dropIfExists('shipping_surcharges');
        Schema::dropIfExists('shipping_weight_rates');
        Schema::dropIfExists('provinces');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('home_products');
        Schema::dropIfExists('product_related');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_tiers');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
