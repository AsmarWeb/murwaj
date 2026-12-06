<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalPaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    private function seller(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'phone' => '+971501234567',
            'phone_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function publishedShop(User $user): Shop
    {
        return Shop::create([
            'user_id' => $user->id,
            'name' => 'Test seller shop',
            'name_ar' => 'متجر تجريبي',
            'type' => 'local',
            'currency' => 'AED',
            'is_active' => true,
            'is_completed' => true,
            'published_at' => now(),
        ]);
    }

    private function settingsInput(): array
    {
        return [
            'name' => 'Test seller shop',
            'name_ar' => 'متجر تجريبي',
            'type' => 'local',
            'description' => 'A test seller shop description.',
            'currency' => 'AED',
        ];
    }

    public function test_seller_can_save_and_clear_an_https_payment_link(): void
    {
        $user = $this->seller();
        $shop = $this->publishedShop($user);
        $url = 'https://payments.example.com/checkout/seller-123';

        $this->actingAs($user)
            ->put(route('shop.update'), $this->settingsInput() + [
                'external_payment_url' => $url,
            ])
            ->assertRedirect(route('shop.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame($url, $shop->fresh()->external_payment_url);

        $this->actingAs($user)
            ->put(route('shop.update'), $this->settingsInput() + [
                'external_payment_url' => '',
            ])
            ->assertRedirect(route('shop.edit'))
            ->assertSessionHasNoErrors();

        $this->assertNull($shop->fresh()->external_payment_url);
    }

    public function test_seller_cannot_save_an_http_payment_link(): void
    {
        $user = $this->seller();
        $shop = $this->publishedShop($user);

        $this->actingAs($user)
            ->put(route('shop.update'), $this->settingsInput() + [
                'external_payment_url' => 'http://payments.example.com/checkout',
            ])
            ->assertSessionHasErrors('external_payment_url');

        $this->assertNull($shop->fresh()->external_payment_url);
    }

    public function test_public_shop_page_displays_the_sellers_payment_link(): void
    {
        $shop = $this->publishedShop($this->seller());
        $url = 'https://payments.example.com/checkout/public-shop';

        $shop->update(['external_payment_url' => $url]);

        $this->get(route('shop', ['slug' => $shop->slug]))
            ->assertOk()
            ->assertSee($url)
            ->assertSee('Payment Page')
            ->assertSee('outside Murwaj');
    }

    public function test_public_shop_api_exposes_the_optional_payment_link(): void
    {
        $shop = $this->publishedShop($this->seller());
        $url = 'https://payments.example.com/checkout/api-shop';

        $shop->update(['external_payment_url' => $url]);

        $this->get('/api/v1/shops/'.$shop->slug)
            ->assertOk()
            ->assertJsonPath('data.external_payment_url', $url);
    }
}
