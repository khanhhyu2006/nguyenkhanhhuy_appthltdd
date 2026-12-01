<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;
    public function test_inactive_admins_and_regular_users_cannot_access_admin_routes(): void
    {
        foreach ([['user', true], ['admin', false]] as [$role, $active]) {
            $user = new User();
            $user->forceFill(['id' => 10, 'role' => $role, 'is_active' => $active]);
            $this->actingAs($user)->get('/')->assertForbidden();
            $this->post('/templates')->assertForbidden();
            $this->get('/data/users')->assertForbidden();
        }
    }

    public function test_admin_can_sign_in_browse_and_manage_catalog_with_a_database(): void
    {
        DB::table('users')->insert([
            'full_name' => 'Quản trị kiểm thử',
            'email' => 'admin@example.test',
            'password' => Hash::make('test-password'),
            'role' => 'admin',
            'is_active' => 1,
        ]);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'test-password'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Dữ liệu hệ thống');
        $this->get('/data/users?filter=admin')->assertOk()->assertSee('admin@example.test');

        $category = ['name' => 'Giải trí', 'slug' => 'giai-tri', 'icon' => 'tv', 'color_hex' => '#8B2E2E', 'sort_order' => 1];
        $this->post('/categories', $category)->assertRedirect('/categories');
        $id = (int) DB::table('categories')->value('id');
        $this->get('/categories?edit='.$id)->assertRedirect('/categories/'.$id.'/edit');
        $this->get('/categories/'.$id.'/edit')->assertOk()->assertSee('Giải trí');
        $this->get('/categories/create')->assertOk()->assertSee('Tạo bản ghi');
        $this->patch('/categories/'.$id, ['id' => 9999, 'name' => 'Video'] + $category)->assertRedirect('/categories');
        $this->assertDatabaseHas('categories', ['id' => $id, 'name' => 'Video']);

        $template = ['name' => 'Video Plus', 'slug' => 'video-plus', 'category_id' => $id, 'is_active' => 1];
        $this->post('/templates', $template + ['plans_json' => '{}'])->assertSessionHasErrors('plans_json');
        $this->post('/templates', $template + ['plans_json' => '[{"name":"Gói tháng","amount":1000,"cycle":"monthly","currency":"VND"}]'])
            ->assertRedirect('/templates');
        $templateId = (int) DB::table('service_templates')->value('id');
        $this->get('/templates/'.$templateId)->assertOk()->assertSee('Gói tháng')->assertSee('Hằng tháng');
        $this->get('/categories/'.$id)->assertOk()->assertSee('Mẫu dịch vụ trong danh mục')->assertSee('Video Plus');
        $this->get('/templates/999999')->assertNotFound();
        $this->delete('/templates/'.$templateId)->assertRedirect('/templates');
        $this->assertDatabaseMissing('service_templates', ['id' => $templateId]);
    }
}
