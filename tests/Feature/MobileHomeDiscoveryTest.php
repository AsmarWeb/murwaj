<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobileHomeDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_all_active_main_categories_without_listings(): void
    {
        $categoryIds = [];

        foreach (range(1, 18) as $number) {
            $categoryIds[] = DB::table('categories')->insertGetId([
                'code' => sprintf('MHC%05d', $number),
                'category_name' => "Home test category {$number}",
                'category_name_ar' => "فئة اختبار {$number}",
                'section_name' => 'General',
                'slug' => "home-test-category-{$number}",
                'parent_id' => 0,
                'section_id' => null,
                'image' => null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('categories')->insert([
            [
                'code' => 'MHC99999',
                'category_name' => 'Inactive category',
                'category_name_ar' => 'فئة غير نشطة',
                'section_name' => 'General',
                'slug' => 'inactive-home-test-category',
                'parent_id' => 0,
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'MHC99998',
                'category_name' => 'Child category',
                'category_name_ar' => 'فئة فرعية',
                'section_name' => 'General',
                'slug' => 'child-home-test-category',
                'parent_id' => $categoryIds[0],
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson('/api/v1/mobile/home');

        $response->assertOk();

        $sections = collect($response->json('data.sections'));
        $categorySection = $sections->firstWhere('type', 'categories');

        $this->assertNotNull($categorySection, 'The homepage categories section should exist.');
        $this->assertCount(18, $categorySection['items']);
        $this->assertSame(
            $categoryIds,
            array_column($categorySection['items'], 'id'),
            'All active main categories should be returned in ID order.'
        );
    }
}
