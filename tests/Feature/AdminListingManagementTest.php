<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminListingManagementTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        $admin = User::factory()->create();

        $role = Role::firstOrCreate([
            'name' => 'administrator',
            'display_name' => 'Administrator',
            'description' => 'Administrator',
        ]);

        $admin->addRole($role);

        return $admin;
    }

    private function listing(array $values = []): Listing
    {
        $seller = User::factory()->create();

        $shop = Shop::create([
            'name' => 'Admin Test Shop '.Str::random(8),
            'name_ar' => 'متجر اختبار الإدارة',
            'slug' => 'admin-test-shop-'.Str::lower(Str::random(8)),
            'user_id' => $seller->id,
            'is_active' => true,
            'is_completed' => true,
            'currency' => 'AED',
            'published_at' => now()->subDay(),
        ]);

        return Listing::forceCreate($values + [
            'shop_id' => $shop->id,
            'title' => 'Admin Test Product '.Str::random(8),
            'title_ar' => 'منتج اختبار الإدارة',
            'slug' => 'admin-test-product-'.Str::lower(Str::random(10)),
            'price' => '25.00',
            'quantity' => 10,
            'image' => 'admin-test.jpg',
            'price_condition' => 'fixed',
            'condition' => 'new',
            'active' => true,
            'status' => 'published',
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(10),
        ]);
    }

    public function test_administrator_can_open_the_listing_edit_page(): void
    {
        $listing = $this->listing();
        $admin = $this->administrator();

        $response = $this->actingAs($admin)
            ->get(route('listings.edit', $listing));

        $response->assertOk()
            ->assertSee('Edit Product')
            ->assertSee('Product Information')
            ->assertSee($listing->title);
    }

    public function test_administrator_can_extend_an_active_listing_from_its_current_expiry(): void
    {
        $listing = $this->listing([
            'expires_at' => now()->addDays(10),
        ]);

        $originalExpiry = $listing->expires_at->copy();
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->patch(route('listings.update', $listing), [
                'expiry_mode' => 'extend',
                'extend_days' => 14,
            ])
            ->assertRedirect();

        $updated = $listing->fresh();

        $this->assertSame(
            $originalExpiry->timestamp + (14 * 86400),
            $updated->expires_at->timestamp
        );
        $this->assertSame('published', $updated->status);
        $this->assertTrue((bool) $updated->active);
    }

    public function test_administrator_can_renew_an_expired_listing_from_today(): void
    {
        $listing = $this->listing([
            'status' => 'expired',
            'active' => false,
            'expires_at' => now()->subDays(5),
        ]);

        $admin = $this->administrator();

        $this->actingAs($admin)
            ->patch(route('listings.update', $listing), [
                'expiry_mode' => 'extend',
                'extend_days' => 30,
            ])
            ->assertRedirect();

        $updated = $listing->fresh();

        $this->assertGreaterThan(
            now()->addDays(29)->timestamp,
            $updated->expires_at->timestamp
        );
        $this->assertSame('published', $updated->status);
        $this->assertTrue((bool) $updated->active);
        $this->assertNotNull($updated->published_at);
    }

    public function test_administrator_can_set_a_custom_future_expiry(): void
    {
        $listing = $this->listing();
        $admin = $this->administrator();

        $customExpiry = now()->addDays(45)->setTime(23, 59, 0);

        $this->actingAs($admin)
            ->patch(route('listings.update', $listing), [
                'expiry_mode' => 'custom',
                'expires_at' => $customExpiry->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $this->assertSame(
            $customExpiry->timestamp,
            $listing->fresh()->expires_at->timestamp
        );
    }

    public function test_administrator_cannot_set_an_expiry_in_the_past(): void
    {
        $listing = $this->listing();
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->from(route('listings.edit', $listing))
            ->patch(route('listings.update', $listing), [
                'expiry_mode' => 'custom',
                'expires_at' => now()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('expires_at');

        $this->assertTrue($listing->fresh()->expires_at->isFuture());
    }

    public function test_reactivation_requires_a_future_expiry_date(): void
    {
        $listing = $this->listing([
            'status' => 'expired',
            'active' => false,
            'expires_at' => now()->subDay(),
        ]);

        $admin = $this->administrator();

        $this->actingAs($admin)
            ->from(route('listings.edit', $listing))
            ->patch(route('listings.update', $listing), [
                'expiry_mode' => 'keep',
                'reactivate' => '1',
            ])
            ->assertSessionHasErrors('reactivate');

        $this->assertSame('expired', $listing->fresh()->status);
        $this->assertFalse((bool) $listing->fresh()->active);
    }

    public function test_existing_shop_status_update_remains_supported(): void
    {
        $listing = $this->listing();
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->patch(route('listings.update', $listing), [
                'active' => '0',
                'status' => 'draft',
            ])
            ->assertRedirect();

        $updated = $listing->fresh();

        $this->assertFalse((bool) $updated->active);
        $this->assertSame('draft', $updated->status);
    }

    public function test_administrator_can_soft_delete_a_listing(): void
    {
        $listing = $this->listing();
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->delete(route('listings.destroy', $listing))
            ->assertRedirect();

        $this->assertSoftDeleted('listings', [
            'id' => $listing->id,
        ]);
    }
}
