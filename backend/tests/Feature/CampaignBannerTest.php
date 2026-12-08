<?php

namespace Tests\Feature;

use App\Models\MediaImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignBannerTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        Storage::fake('public');
    }

    public function test_multipart_upload_replacement_and_visibility(): void
    {
        $this->administrator();
        $this->get('/admin/campaign-banner')->assertOk()->assertSee('multipart/form-data')->assertSee('name="banner_image"', false);
        $this->post('/admin/campaign-banner/save', [
            'banner_image' => UploadedFile::fake()->image('navidad.jpg', 1920, 480), 'alt' => 'Navidad', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/campaign-banner')->assertSessionHas('banner_saved');
        $banner = MediaImage::where('section', 'banner')->sole();
        $original = $banner->path;
        Storage::disk('public')->assertExists($original);
        $this->get('/admin/campaign-banner')->assertSee('Banner guardado correctamente.')->assertSee(Storage::disk('public')->url($original), false);
        $this->assertSame('Navidad', $this->getJson('/api/content')->json('images')['banner.1']['alt']);
        $this->post('/admin/campaign-banner/save', [
            'banner_image' => UploadedFile::fake()->image('cyber.png'), 'alt' => 'Cyber', 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, MediaImage::where('section', 'banner')->count());
        $this->assertNotSame($original, $banner->fresh()->path);
        $this->post('/admin/campaign-banner/save', ['alt' => 'Cyber', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('banner.1', $this->getJson('/api/content')->json('images'));
        Storage::disk('public')->assertExists($banner->fresh()->path);
        $this->post('/admin/campaign-banner/save', ['alt' => 'Cyber', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Cyber', $this->getJson('/api/content')->json('images')['banner.1']['alt']);
    }

    public function test_upload_requires_admin_and_valid_image(): void
    {
        $this->post('/admin/campaign-banner/save')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/campaign-banner/save')->assertForbidden();
        $this->administrator();
        $this->post('/admin/campaign-banner/save', ['is_active' => '1'])->assertSessionHasErrors('banner_image');
        $this->post('/admin/campaign-banner/save', [
            'banner_image' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'), 'is_active' => '1',
        ])->assertSessionHasErrors('banner_image');
        $this->post('/admin/campaign-banner/save', [
            'banner_image' => UploadedFile::fake()->image('large.jpg')->size(6000), 'is_active' => '1',
        ])->assertSessionHasErrors('banner_image');
        $this->assertSame(0, MediaImage::count());
    }

    public function test_banner_link_and_mobile_image_can_be_saved_preserved_and_removed(): void
    {
        $this->administrator();
        $this->post('/admin/campaign-banner/save', [
            'banner_image' => UploadedFile::fake()->image('desktop.jpg', 1920, 480),
            'mobile_image' => UploadedFile::fake()->image('mobile.jpg', 800, 600),
            'link_url' => 'https://example.com/catalogo?campaign=navidad', 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $banner = MediaImage::where('section', 'banner')->sole();
        Storage::disk('public')->assertExists($banner->mobile_path);
        $api = $this->getJson('/api/content')->json('images')['banner.1'];
        $this->assertSame($banner->link_url, $api['link_url']);
        $this->assertSame(Storage::disk('public')->url($banner->mobile_path), $api['mobile_src']);
        $this->post('/admin/campaign-banner/save', ['alt' => 'Nuevo texto', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame($banner->mobile_path, $banner->fresh()->mobile_path);
        $this->assertSame($banner->link_url, $banner->fresh()->link_url);
        foreach (['javascript:alert(1)', 'data:text/html,test', 'ftp://example.com'] as $url) {
            $this->post('/admin/campaign-banner/save', ['link_url' => $url, 'is_active' => '1'])->assertSessionHasErrors('link_url');
            $this->assertSame($banner->link_url, $banner->fresh()->link_url);
        }
        $this->post('/admin/campaign-banner/save', [
            'mobile_image' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'), 'is_active' => '1',
        ])->assertSessionHasErrors('mobile_image');
        $this->post('/admin/campaign-banner/save', ['link_url' => '', 'remove_mobile_image' => '1', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($banner->fresh()->link_url);
        $this->assertNull($banner->fresh()->mobile_path);
    }
}
