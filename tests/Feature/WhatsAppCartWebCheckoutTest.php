<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Listing;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppCartWebCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function shop(array $values = []): Shop
    {
        return Shop::create($values + [
            'name' => 'Web WhatsApp Shop '.Str::random(8),
            'name_ar' => 'متجر الويب',
            'slug' => 'web-whatsapp-'.Str::lower(Str::random(10)),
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
            'title' => 'Web WhatsApp Product '.Str::random(8),
            'title_ar' => 'منتج الويب',
            'slug' => 'web-product-'.Str::lower(Str::random(12)),
            'price' => '18.50',
            'currency' => 'AED',
            'quantity' => 8,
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

    private function addItem(User $buyer, Listing $listing, int $quantity = 1): void
    {
        $cart = Cart::firstOrCreate(['user_id' => $buyer->id]);

        $cart->items()->create([
            'shop_id' => $listing->shop_id,
            'listing_id' => $listing->id,
            'quantity' => $quantity,
            'price' => '0.01',
        ]);
    }

    private function payload(): array
    {
        return [
            'recipient_name' => 'Web Buyer',
            'recipient_phone' => '0501234567',
            'emirate' => 'ajman',
            'city' => 'Ajman',
            'area' => 'Al Nuaimiya',
            'address_line' => 'Street 10, near the main road',
            'building' => 'Building 12',
            'unit' => 'Apartment 304',
            'delivery_notes' => 'Please call on arrival',
        ];
    }

    public function test_guest_cannot_open_or_submit_website_whatsapp_checkout(): void
    {
        $shop = $this->shop();

        $this->get(route('cart.whatsapp-checkout.create', $shop))
            ->assertRedirect(route('login'));

        $this->post(route('cart.whatsapp-checkout.store', $shop), $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_cart_shows_per_store_whatsapp_request_and_keeps_stripe_checkout_link(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop();
        $product = $this->listing($shop);

        $this->addItem($buyer, $product);

        $this->actingAs($buyer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee(route('cart.whatsapp-checkout.create', $shop))
            ->assertSee(route('checkout'));
    }

    public function test_website_form_shows_shop_items_shipping_and_address_fields(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop();
        $product = $this->listing($shop, ['shipping_method' => 'Express Shipping']);

        $this->addItem($buyer, $product, 2);

        $this->actingAs($buyer)
            ->get(route('cart.whatsapp-checkout.create', $shop))
            ->assertOk()
            ->assertSee($product->title)
            ->assertSee('Express Shipping')
            ->assertSee('AED 37.00')
            ->assertSee('recipient_name')
            ->assertSee('map_url')
            ->assertSee('name="delivery_notes"', false);
    }

    public function test_website_submit_redirects_to_fixed_wa_me_url_and_preserves_cart_and_stock(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop();
        $product = $this->listing($shop);

        $this->addItem($buyer, $product, 2);

        $response = $this->actingAs($buyer)
            ->from(route('cart.whatsapp-checkout.create', $shop))
            ->post(route('cart.whatsapp-checkout.store', $shop), $this->payload());

        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://wa.me/971501234567?text=', $location);
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringContainsString($product->title, $query['text'] ?? '');
        $this->assertStringContainsString('AED 37.00', $query['text'] ?? '');
        $this->assertStringContainsString('inquiry only', $query['text'] ?? '');
        $this->assertStringContainsString('Please call on arrival', $query['text'] ?? '');

        $this->assertSame(8, $product->fresh()->quantity);
        $this->assertSame(
            1,
            Cart::where('user_id', $buyer->id)->firstOrFail()->items()->count()
        );
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pickup_only_website_form_does_not_display_delivery_address_fields(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop();
        $product = $this->listing($shop, ['shipping_method' => 'Pickup']);

        $this->addItem($buyer, $product);

        $this->actingAs($buyer)
            ->get(route('cart.whatsapp-checkout.create', $shop))
            ->assertOk()
            ->assertSee('Store pickup')
            ->assertDontSee('name="emirate"')
            ->assertDontSee('name="address_line"');
    }

    public function test_disabled_whatsapp_store_cannot_open_website_request_form(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop(['allow_whatsapp' => false]);
        $product = $this->listing($shop);

        $this->addItem($buyer, $product);

        $this->actingAs($buyer)
            ->get(route('cart.whatsapp-checkout.create', $shop))
            ->assertNotFound();
    }

    public function test_raslo_listing_is_not_accepted_by_website_whatsapp_checkout(): void
    {
        $buyer = User::factory()->create();
        $shop = $this->shop();
        $product = $this->listing($shop, ['shipping_method' => 'Raslo']);

        $this->addItem($buyer, $product);

        $this->actingAs($buyer)
            ->from(route('cart.whatsapp-checkout.create', $shop))
            ->post(route('cart.whatsapp-checkout.store', $shop), $this->payload())
            ->assertRedirect(route('cart.whatsapp-checkout.create', $shop))
            ->assertSessionHasErrors('cart');

        $this->assertSame(8, $product->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
    }
}
