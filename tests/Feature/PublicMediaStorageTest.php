<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use App\Services\MobileHomeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicMediaStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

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

    public function test_category_image_upload_and_replacement_use_public_storage(): void
    {
        $admin = $this->administrator();

        $section = Section::create([
            'name' => 'Electronics',
            'name_ar' => 'الإلكترونيات',
            'slug' => 'electronics',
        ]);

        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'category_name' => 'Media Test Category',
                'category_name_ar' => 'فئة اختبار الصور',
                'section_id' => $section->id,
                'parent_id' => 0,
                'bg_color' => '#FF5517',
                'image' => UploadedFile::fake()->image('category-old.png'),
            ])
            ->assertRedirect(route('categories.index'));

        $category = Category::query()
            ->where('category_name', 'Media Test Category')
            ->firstOrFail();

        $oldImage = $category->image;

        $this->assertNotSame('category-old.png', $oldImage);
        Storage::disk('public')->assertExists('category-suggest/'.$oldImage);

        $this->actingAs($admin)
            ->put(route('categories.update', $category->id), [
                'category_name' => 'Media Test Category Updated',
                'category_name_ar' => 'فئة اختبار الصور بعد التحديث',
                'section_id' => $section->id,
                'parent_id' => 0,
                'bg_color' => '#FF5517',
                'image' => UploadedFile::fake()->image('category-new.png'),
            ])
            ->assertRedirect(route('categories.index'));

        $category->refresh();

        $this->assertSame(
            'Media Test Category Updated',
            $category->category_name
        );

        $this->assertNotSame($oldImage, $category->image);

        Storage::disk('public')->assertExists(
            'category-suggest/'.$category->image
        );

        Storage::disk('public')->assertMissing(
            'category-suggest/'.$oldImage
        );
    }

    public function test_section_image_upload_and_replacement_use_public_storage(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->post(route('sections.store'), [
                'name' => 'Media Test Section',
                'name_ar' => 'قسم اختبار الصور',
                'image' => UploadedFile::fake()->image('section-old.png'),
            ])
            ->assertRedirect(route('sections.index'));

        $section = Section::query()
            ->where('name', 'Media Test Section')
            ->firstOrFail();

        $oldImage = $section->image;

        $this->assertNotSame('section-old.png', $oldImage);

        Storage::disk('public')->assertExists(
            'section-suggest/'.$oldImage
        );

        $this->actingAs($admin)
            ->put(route('sections.update', $section->id), [
                'name' => 'Media Test Section Updated',
                'name_ar' => 'قسم اختبار الصور بعد التحديث',
                'image' => UploadedFile::fake()->image('section-new.png'),
            ])
            ->assertRedirect(route('sections.index'));

        $section->refresh();

        $this->assertSame(
            'Media Test Section Updated',
            $section->name
        );

        $this->assertNotSame($oldImage, $section->image);

        Storage::disk('public')->assertExists(
            'section-suggest/'.$section->image
        );

        Storage::disk('public')->assertMissing(
            'section-suggest/'.$oldImage
        );
    }

    public function test_setting_logo_and_favicon_can_be_replaced_without_losing_other_settings(): void
    {
        $admin = $this->administrator();

        $setting = Setting::create([
            'description' => 'Original description',
            'description_ar' => 'الوصف الأصلي',
            'short_des' => 'Original short description',
            'short_des_ar' => 'وصف مختصر أصلي',
            'logo' => 'old-logo.png',
            'favicon' => 'old-favicon.png',
            'email' => 'old@example.test',
            'phone' => '0500000000',
            'phone2' => '0500000001',
            'address' => 'Original address',
            'map' => 'Original map',
            'facebook' => 'https://facebook.com/old',
            'telegram' => 'https://t.me/old',
            'instagram' => 'https://instagram.com/old',
            'tiktok' => 'https://tiktok.com/@old',
            'copyright' => 'Original copyright',
            'copyright_ar' => 'حقوق النشر الأصلية',
            'maintenance_mode' => true,
        ]);

        Storage::disk('public')->put(
            'setting-suggest/old-logo.png',
            'old logo'
        );

        Storage::disk('public')->put(
            'setting-suggest/old-favicon.png',
            'old favicon'
        );

        $this->actingAs($admin)
            ->put(route('settings.update', $setting->id), [
                'description' => 'Updated description',
                'description_ar' => 'الوصف المحدّث',
                'short_des' => 'Updated short description',
                'short_des_ar' => 'وصف مختصر محدّث',
                'email' => 'updated@example.test',
                'phone' => '0501111111',
                'phone2' => '0502222222',
                'address' => 'Updated address',
                'map' => 'Updated map',
                'facebook' => 'https://facebook.com/updated',
                'telegram' => 'https://t.me/updated',
                'instagram' => 'https://instagram.com/updated',
                'tiktok' => 'https://tiktok.com/@updated',
                'copyright' => 'Updated copyright',
                'copyright_ar' => 'حقوق النشر المحدّثة',
                'maintenance_mode' => '0',
                'promo_enabled' => '1',
                'promo_text_en' => 'Summer offers',
                'promo_text_ar' => 'عروض الصيف',
                'promo_url' => 'https://murwaj.com',
                'promo_bg_color' => '#FF5517',
                'promo_text_color' => '#FFFFFF',
                'promo_animation' => 'static',
                'promo_duration' => '30',
                'promo_dismissible' => '1',
                'promo_starts_at' => null,
                'promo_ends_at' => null,
                'logo' => UploadedFile::fake()->image('new-logo.png'),
                'favicon' => UploadedFile::fake()->image('new-favicon.png'),
            ])
            ->assertRedirect(route('settings.index'));

        $setting->refresh();

        $this->assertNotSame('old-logo.png', $setting->logo);
        $this->assertNotSame('old-favicon.png', $setting->favicon);

        Storage::disk('public')->assertExists(
            'setting-suggest/'.$setting->logo
        );

        Storage::disk('public')->assertExists(
            'setting-suggest/'.$setting->favicon
        );

        Storage::disk('public')->assertMissing(
            'setting-suggest/old-logo.png'
        );

        Storage::disk('public')->assertMissing(
            'setting-suggest/old-favicon.png'
        );

        $this->assertSame('updated@example.test', $setting->email);
        $this->assertSame('0501111111', $setting->phone);
        $this->assertSame('0502222222', $setting->phone2);
        $this->assertSame('Updated address', $setting->address);
        $this->assertSame('Updated map', $setting->map);
        $this->assertSame('Updated description', $setting->description);
        $this->assertSame('الوصف المحدّث', $setting->description_ar);
        $this->assertSame('Updated copyright', $setting->copyright);
        $this->assertFalse($setting->maintenance_mode);
        $this->assertTrue($setting->promo_enabled);
        $this->assertSame('Summer offers', $setting->promo_text_en);
        $this->assertSame('عروض الصيف', $setting->promo_text_ar);
        $this->assertSame('#FF5517', $setting->promo_bg_color);
        $this->assertSame('#FFFFFF', $setting->promo_text_color);
        $this->assertSame('static', $setting->promo_animation);
        $this->assertSame(30, $setting->promo_duration);
        $this->assertTrue($setting->promo_dismissible);
    }

    public function test_mobile_home_catalog_section_image_uses_section_public_directory(): void
    {
        Storage::disk('public')->put(
            'section-suggest/home-section.png',
            'fake image'
        );

        Section::create([
            'name' => 'Home Test Section',
            'name_ar' => 'قسم الصفحة الرئيسية',
            'slug' => 'home-test-section',
            'image' => 'home-section.png',
            'status' => 'active',
        ]);

        $result = app(MobileHomeService::class)->render([
            'sections' => [
                [
                    'id' => 'catalog-test',
                    'type' => 'catalog_sections',
                    'enabled' => true,
                    'position' => 0,
                ],
            ],
        ]);

        $image = $result['sections'][0]['items'][0]['image'] ?? null;

        $this->assertIsString($image);
        $this->assertStringContainsString(
            '/storage/section-suggest/home-section.png',
            $image
        );
    }
}
