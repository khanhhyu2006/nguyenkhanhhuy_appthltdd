<?php

namespace Tests\Feature;

use App\Models\BrandSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BrandSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_upload_replace_and_remove_branding(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $moderator = User::factory()->create(['role' => 'admin', 'is_active' => true, 'admin_level' => 'moderator']);
        $this->actingAs($moderator)->get('/settings/branding')->assertForbidden();
        $this->patch('/settings/branding', ['name' => 'Không được sửa'])->assertForbidden();
        $this->actingAs($admin)->get('/settings/branding')->assertOk();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=');
        $data = ['name' => 'Nova Bills', 'accent' => '#2244aa', 'tagline' => 'Nhắc hạn mỗi ngày', 'support_email' => 'help@example.test'];
        $path = null;
        try {
            $this->patch('/settings/branding', $data + ['logo' => UploadedFile::fake()->createWithContent('brand.png', $png)])
                ->assertRedirect('/settings/branding');
            $path = BrandSetting::findOrFail(1)->logo_path;
            $this->assertFileExists(public_path($path));
            $this->get('/settings/branding')->assertOk()->assertSee('Nova Bills')->assertSee($path);
            $customer = User::factory()->create(['role' => 'user', 'is_active' => true]);
            $this->actingAs($customer)->get('/customer/reminders')->assertOk()->assertSee('Nova Bills')
                ->assertSee('Nhắc hạn mỗi ngày')->assertSee('help@example.test')->assertSee($path);
            $this->actingAs($admin)->patch('/settings/branding', $data + ['remove_logo' => 1])->assertRedirect();
            $this->assertFileDoesNotExist(public_path($path));
            $this->assertDatabaseHas('brand_settings', ['id' => 1, 'logo_path' => null, 'name' => 'Nova Bills']);
        } finally {
            if ($path) File::delete(public_path($path));
        }
    }
}
