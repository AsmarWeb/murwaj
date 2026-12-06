<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Report;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportingModerationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_customer_can_report_a_public_product(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);
        $listing = $this->listing($shop);
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->post(
            route('reports.listings.store', $listing),
            [
                'reason' => 'scam',
                'details' => 'This product description appears fraudulent.',
            ]
        );

        $response->assertStatus(302);

        $this->assertDatabaseHas('reports', [
            'reportable_type' => $listing->getMorphClass(),
            'reportable_id' => $listing->id,
            'reporter_id' => $customer->id,
            'reason' => 'scam',
            'status' => 'pending',
        ]);
    }

    public function test_customer_cannot_submit_duplicate_open_reports(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);
        $listing = $this->listing($shop);
        $customer = User::factory()->create();

        $payload = [
            'reason' => 'misleading',
            'details' => 'The product information is materially misleading.',
        ];

        $this->actingAs($customer)->post(
            route('reports.listings.store', $listing),
            $payload
        )->assertStatus(302);

        $this->actingAs($customer)->post(
            route('reports.listings.store', $listing),
            $payload
        )->assertSessionHasErrors();

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_seller_cannot_report_its_own_store(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);

        $this->actingAs($seller)->post(
            route('reports.shops.store', $shop),
            [
                'reason' => 'other',
                'details' => 'This is an attempted self-report.',
            ]
        )->assertSessionHasErrors();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_administrator_can_resolve_a_report_and_hide_the_product(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);
        $listing = $this->listing($shop);
        $reporter = User::factory()->create();

        $report = Report::create([
            'reportable_type' => $listing->getMorphClass(),
            'reportable_id' => $listing->id,
            'reporter_id' => $reporter->id,
            'reason' => 'prohibited',
            'details' => 'This product appears to violate marketplace rules.',
            'status' => 'pending',
        ]);

        $admin = User::factory()->create();

        // Exercise the moderation controller without assuming an external role package.
        $adminRole = Role::firstOrCreate([
            'name' => 'administrator',
            'display_name' => 'Administrator',
            'description' => 'Administrator',
        ]);
        $admin->addRole($adminRole);

        $this->actingAs($admin)
            ->from(route('reports.index'))
            ->patch(route('reports.update', $report), [
                'status' => 'resolved',
                'admin_notes' => 'Reviewed and removed from the public catalog.',
                'take_action' => '1',
            ])
            ->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'resolved',
            'reviewed_by' => $admin->id,
        ]);

        $this->assertFalse((bool) $listing->fresh()->active);
    }

    public function test_dismissing_a_report_does_not_hide_the_product(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);
        $listing = $this->listing($shop);
        $reporter = User::factory()->create();

        $report = Report::create([
            'reportable_type' => $listing->getMorphClass(),
            'reportable_id' => $listing->id,
            'reporter_id' => $reporter->id,
            'reason' => 'other',
            'details' => 'This report requires review.',
            'status' => 'pending',
        ]);

        $admin = User::factory()->create();

        // Exercise the moderation controller without assuming an external role package.
        $adminRole = Role::firstOrCreate([
            'name' => 'administrator',
            'display_name' => 'Administrator',
            'description' => 'Administrator',
        ]);
        $admin->addRole($adminRole);

        $this->actingAs($admin)
            ->from(route('reports.index'))
            ->patch(route('reports.update', $report), [
                'status' => 'dismissed',
                'admin_notes' => 'No policy violation found.',
                'take_action' => '0',
            ])
            ->assertRedirect(route('reports.index'));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'dismissed',
        ]);

        $this->assertTrue((bool) $listing->fresh()->active);
    }

    public function test_mobile_api_can_report_a_product_and_a_store(): void
    {
        $seller = User::factory()->create();
        $shop = $this->shop(['user_id' => $seller->id]);
        $listing = $this->listing($shop);

        $customer = User::factory()->create();
        $token = $customer->createToken(
            'mobile:ReportingTest',
            ['mobile:account'],
            now()->addDay()
        )->plainTextToken;

        $headers = [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];

        $this->withHeaders($headers)
            ->postJson(route('api.v1.customer.reports.listings.store', $listing), [
                'reason' => 'misleading',
                'details' => 'The product information appears to be misleading.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->withHeaders($headers)
            ->postJson(route('api.v1.customer.reports.shops.store', $shop), [
                'reason' => 'other',
                'details' => 'Please review this store for a possible policy issue.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('reports', [
            'reportable_type' => $listing->getMorphClass(),
            'reportable_id' => $listing->id,
            'reporter_id' => $customer->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('reports', [
            'reportable_type' => $shop->getMorphClass(),
            'reportable_id' => $shop->id,
            'reporter_id' => $customer->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseCount('reports', 2);
    }

}
