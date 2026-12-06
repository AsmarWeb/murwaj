<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Listing;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppCartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create();
        $this->token = $this->buyer
            ->createToken('mobile:Buyer', ['mobile:account'], now()->addDay())
            ->plainTextToken;
    }

    private function api(array $data, ?string $token = null, string $locale = 'en')
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json('POST', '/api/v1/cart/whatsapp-checkout', $data, [
            'Authorization' => 'Bearer '.($token ?? $this->token),
            'Accept-Language' => $locale,
        ]);
    }

    private function shop(array $values = []): Shop
    {
        return Shop::create($values + [
            'name' => 'WhatsApp Store '.Str::random(8),
            'name_ar' => 'متجر واتساب',
            'slug' => 'whatsapp-store-'.Str::lower(Str::random(10)),
            'user_id' => User::factory()->create()->id,
            'is_active' => true,
            'is_completed' => true,
            'currency' => 'AED',
            'published_at' => now()->subDay(),
            'allow_whatsapp' => true,
            'whatsapp' => '+971501234567',
        ]);
    }

    private function listing(Shop $shop, array $values = []): Listing
    {
        return Listing::forceCreate($values + [
            'shop_id' => $shop->id,
            'title' => 'WhatsApp Product '.Str::random(8),
            'title_ar' => 'منتج واتساب',
            'slug' => 'whatsapp-product-'.Str::lower(Str::random(12)),
            'price' => '12.35',
            'currency' => 'AED',
            'quantity' => 10,
            'image' => 'test.jpg',
            'price_condition' => 'fixed',
            'condition' => 'new',
            'shipping_method' => 'Standard Shipping',
            'delivery_days' => 3,
            'active' => true,
            'status' => 'published',
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
        ]);
    }

    private function addItem(Listing $listing, int $quantity = 2): void
    {
        $cart = Cart::firstOrCreate(['user_id' => $this->buyer->id]);

        $cart->items()->create([
            'shop_id' => $listing->shop_id,
            'listing_id' => $listing->id,
            'quantity' => $quantity,
            'price' => '0.01',
        ]);
    }

    private function deliveryPayload(Shop $shop, array $overrides = []): array
    {
        return array_merge([
            'shop_id' => $shop->id,
            'recipient_name' => 'Test Recipient',
            'recipient_phone' => '0501234567',
            'emirate' => 'ajman',
            'city' => 'Ajman',
            'area' => 'Al Nuaimiya',
            'address_line' => 'Street 10, near the main road',
            'building' => 'Building 12',
            'unit' => 'Apartment 304',
            'landmark' => 'Near the park',
            'map_url' => 'https://maps.app.goo.gl/example',
            'delivery_notes' => 'Please call on arrival',
        ], $overrides);
    }

    public function test_whatsapp_request_uses_live_prices_and_preserves_cart_stock_and_orders(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop);
        $this->addItem($product, 2);

        // A cart snapshot is not authoritative; use the current listing price.
        $product->update(['price' => '19.90']);

        $response = $this->api($this->deliveryPayload($shop))
            ->assertOk()
            ->assertJsonPath('data.whatsapp_number', '971501234567')
            ->assertJsonPath('data.currency', 'AED')
            ->assertJsonPath('data.subtotal', '39.80')
            ->assertJsonPath('data.lines_count', 1)
            ->assertJsonPath('data.total_quantity', 2)
            ->assertJsonPath('data.items.0.unit_price', '19.90')
            ->assertJsonPath('data.items.0.line_total', '39.80')
            ->assertJsonPath('data.items.0.shipping_method', 'Standard Shipping')
            ->assertJsonPath('data.items.0.delivery_days', 3)
            ->assertJsonPath('data.items.0.product_url', $product->url);

        $this->assertStringContainsString(
            $product->url,
            (string) $response->json('data.message')
        );

        $response->assertJsonPath('data.request_type', 'inquiry_only')
            ->assertSee('WhatsApp Product')
            ->assertSee('AED 39.80')
            ->assertSee('Standard Shipping')
            ->assertSee('shipping fee must be confirmed directly with the store')
            ->assertDontSee('Raslo');

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertSame(1, Cart::where('user_id', $this->buyer->id)->firstOrFail()->items()->count());
        $this->assertDatabaseCount('orders', 0);

        if (Schema::hasTable('payments')) {
            $this->assertDatabaseCount('payments', 0);
        }
    }

    public function test_product_page_renders_open_graph_metadata_for_whatsapp_preview(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop);

        $this->get($product->url)
            ->assertOk()
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="og:title" content="'.$product->title.'">', false)
            ->assertSee('<meta property="og:image" content="'.url('storage/products/'.$product->image).'">', false)
            ->assertSee('<meta property="og:url" content="'.$product->url.'">', false);
    }

    public function test_pickup_only_request_does_not_require_a_delivery_address(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop, [
            'shipping_method' => 'Pickup',
            'delivery_days' => null,
        ]);

        $this->addItem($product, 1);

        $payload = [
            'shop_id' => $shop->id,
            'recipient_name' => 'Pickup Customer',
            'recipient_phone' => '0501234567',
        ];

        $response = $this->api($payload)
            ->assertOk()
            ->assertJsonPath('data.items.0.shipping_method', 'Pickup');

        $response->assertSee('Pickup from the store')
            ->assertSee('confirm the pickup location and time')
            ->assertDontSee('Address:');
    }

    public function test_raslo_shipping_is_rejected_without_invoking_or_changing_raslo(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop, ['shipping_method' => 'Raslo']);
        $this->addItem($product, 2);

        $this->api($this->deliveryPayload($shop))->assertUnprocessable();

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertSame(1, Cart::where('user_id', $this->buyer->id)->firstOrFail()->items()->count());
        $this->assertDatabaseCount('orders', 0);

        if (Schema::hasTable('raslo_shipments')) {
            $this->assertDatabaseCount('raslo_shipments', 0);
        }
    }

    public function test_store_must_enable_whatsapp_and_have_a_valid_number(): void
    {
        $shop = $this->shop(['allow_whatsapp' => false]);
        $product = $this->listing($shop);
        $this->addItem($product);

        $this->api($this->deliveryPayload($shop))->assertUnprocessable();

        $shop->update(['allow_whatsapp' => true, 'whatsapp' => 'not-a-phone']);

        $this->api($this->deliveryPayload($shop))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_untrusted_map_urls_are_rejected(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop);
        $this->addItem($product);

        $this->api($this->deliveryPayload($shop, [
            'map_url' => 'https://example.test/redirect?to=google.com/maps',
        ]))->assertUnprocessable();

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_insufficient_stock_prevents_request_without_mutating_cart(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop, ['quantity' => 1]);
        $this->addItem($product, 2);

        $this->api($this->deliveryPayload($shop))->assertUnprocessable();

        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertSame(2, Cart::where('user_id', $this->buyer->id)->firstOrFail()->items()->firstOrFail()->quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_request_includes_only_the_selected_store_items_and_keeps_other_store_items(): void
    {
        $firstShop = $this->shop();
        $secondShop = $this->shop();

        $firstProduct = $this->listing($firstShop);
        $secondProduct = $this->listing($secondShop);

        $this->addItem($firstProduct, 1);
        $this->addItem($secondProduct, 1);

        $response = $this->api($this->deliveryPayload($firstShop))
            ->assertOk()
            ->assertJsonPath('data.lines_count', 1);

        $response->assertSee($firstProduct->title)
            ->assertDontSee($secondProduct->title);

        $this->assertSame(
            2,
            Cart::where('user_id', $this->buyer->id)->firstOrFail()->items()->count()
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_express_and_free_shipping_keep_the_sellers_selected_methods(): void
    {
        $shop = $this->shop();

        $express = $this->listing($shop, [
            'shipping_method' => 'Express Shipping',
            'delivery_days' => 1,
        ]);

        $free = $this->listing($shop, [
            'shipping_method' => 'Free Shipping',
            'delivery_days' => 4,
        ]);

        $this->addItem($express, 1);
        $this->addItem($free, 2);

        $response = $this->api($this->deliveryPayload($shop))
            ->assertOk()
            ->assertJsonPath('data.items.0.shipping_method', 'Express Shipping')
            ->assertJsonPath('data.items.0.delivery_days', 1)
            ->assertJsonPath('data.items.1.shipping_method', 'Free Shipping')
            ->assertJsonPath('data.items.1.delivery_days', 4);

        $response->assertSee('Express Shipping')
            ->assertSee('Free Shipping')
            ->assertSee('Any Standard or Express shipping fee must be confirmed directly with the store');

        $this->assertSame(10, $express->fresh()->quantity);
        $this->assertSame(10, $free->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_arabic_request_message_localizes_shipping_and_normalizes_arabic_phone_digits(): void
    {
        $shop = $this->shop(['whatsapp' => '0501234567']);
        $product = $this->listing($shop, [
            'shipping_method' => 'Standard Shipping',
            'delivery_days' => 3,
        ]);

        $this->addItem($product, 1);

        $payload = $this->deliveryPayload($shop, [
            'recipient_phone' => '٠٥٠١٢٣٤٥٦٧',
        ]);

        $response = $this->api($payload, locale: 'ar')
            ->assertOk()
            ->assertJsonPath('data.whatsapp_number', '971501234567')
            ->assertJsonPath('data.items.0.shipping_method', 'Standard Shipping');

        $message = (string) $response->json('data.message');

        $this->assertStringContainsString('طلب شراء لدى', $message);
        $this->assertStringContainsString('الشحن العادي', $message);
        $this->assertStringContainsString('3 أيام', $message);
        $this->assertStringContainsString('+971501234567', $message);
        $this->assertStringContainsString('هذا طلب استفسار فقط', $message);

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_delivery_address_is_required_when_any_item_needs_shipping(): void
    {
        $shop = $this->shop();
        $product = $this->listing($shop, [
            'shipping_method' => 'Express Shipping',
        ]);

        $this->addItem($product, 1);

        $payload = [
            'shop_id' => $shop->id,
            'recipient_name' => 'Test Recipient',
            'recipient_phone' => '0501234567',
        ];

        $this->api($payload)->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertSame(
            1,
            Cart::where('user_id', $this->buyer->id)->firstOrFail()->items()->count()
        );
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_whatsapp_checkout_route_requires_a_real_mobile_token(): void
    {
        $shop = $this->shop();

        $this->api($this->deliveryPayload($shop), 'invalid')->assertUnauthorized();
    }
}
