<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_submission_becomes_manageable_only_after_admin_approval(): void
    {
        $customer = User::factory()->create()->refresh();
        $admin = User::factory()->create(['role' => 'admin'])->refresh();

        $this->actingAs($customer)->post('/customer/subscriptions', [
            'service_name' => 'Gói kiểm thử', 'amount' => 59000, 'currency' => 'VND',
            'started_on' => today()->toDateString(), 'billing_cycle' => 'weekly', 'reminder_days' => 7,
            'user_id' => $admin->id, 'status' => 'active',
        ])->assertRedirect('/customer/reminders');
        $id = DB::table('subscriptions')->where('user_id', $customer->id)->value('id');
        $this->assertDatabaseHas('subscriptions', ['id' => $id, 'user_id' => $customer->id, 'status' => 'pending']);
        $this->get('/customer/reminders')->assertOk()->assertSee('Chờ duyệt')->assertDontSee('Lưu mốc');
        $this->patch("/customer/subscriptions/{$id}/reminder", ['reminder_days' => 3])->assertNotFound();
        $this->post("/subscriptions/{$id}/approve")->assertForbidden();
        $this->artisan('billtrack:remind-renewals')->assertExitCode(0);
        $this->assertDatabaseMissing('admin_notices', ['subscription_id' => $id]);

        $this->actingAs($admin)->get('/data/subscriptions?filter=pending')->assertOk()->assertSee('Gói kiểm thử');
        $this->post("/subscriptions/{$id}/approve")->assertRedirect("/subscriptions/{$id}");
        $this->post("/subscriptions/{$id}/approve")->assertRedirect("/subscriptions/{$id}");
        $this->assertDatabaseHas('subscriptions', ['id' => $id, 'status' => 'active']);
        $this->assertSame(1, DB::table('admin_audits')->where('action', 'Duyệt gói đăng ký')->count());
        $this->actingAs($customer)->get('/customer/reminders')->assertOk()->assertSee('Lưu mốc');
    }

    public function test_customer_can_choose_a_reminder_and_only_receive_own_notices(): void
    {
        $customer = User::factory()->create(['password' => Hash::make('test-password')])->refresh();
        $other = User::factory()->create()->refresh();
        $category = DB::table('categories')->insertGetId(['name' => 'Video', 'slug' => 'video', 'icon' => 'tv', 'color_hex' => '#8b2e2e']);
        $url = 'https://www.netflix.com/cancelplan';
        $template = DB::table('service_templates')->insertGetId(['name' => 'Netflix', 'slug' => 'netflix', 'category_id' => $category, 'official_cancel_url' => $url, 'logo_url' => 'logos/netflix.svg', 'brand_color' => '#E50914']);
        $plan = ['template_id' => $template, 'amount' => 79000, 'amount_vnd' => 79000,
            'next_billing_date' => today()->addDays(5)->toDateString(), 'reminder_days' => 3];
        $id = DB::table('subscriptions')->insertGetId($plan + ['user_id' => $customer->id, 'service_name' => 'Netflix']);
        $otherId = DB::table('subscriptions')->insertGetId(array_replace($plan, ['reminder_days' => 5, 'user_id' => $other->id, 'service_name' => 'Gói của người khác']));
        $offId = DB::table('subscriptions')->insertGetId(array_replace($plan, ['reminder_days' => null, 'user_id' => $customer->id, 'service_name' => 'Gói đã tắt nhắc']));
        $this->get('/customer/reminders')->assertRedirect('/customer/login');
        $this->post('/customer/login', ['email' => $customer->email, 'password' => 'test-password'])->assertRedirect('/customer/reminders');
        $this->get('/customer/reminders')->assertOk()->assertSee('Netflix')->assertSee('logos/netflix.svg')->assertSee('#E50914')->assertDontSee('Gói của người khác');
        $this->patch('/customer/subscriptions/'.$otherId.'/reminder', ['reminder_days' => 6])->assertNotFound();
        $this->patch('/customer/subscriptions/'.$id.'/reminder', ['reminder_days' => 91])->assertSessionHasErrors('reminder_days');
        $this->artisan('billtrack:remind-renewals')->assertExitCode(0);
        $this->assertDatabaseMissing('admin_notices', ['subscription_id' => $id]);
        $this->patch('/customer/subscriptions/'.$id.'/reminder', ['reminder_days' => 5])->assertRedirect('/customer/reminders');
        $this->artisan('billtrack:remind-renewals')->assertExitCode(0);
        $this->artisan('billtrack:remind-renewals')->assertExitCode(0);
        $this->assertDatabaseCount('admin_notices', 2);
        $this->assertDatabaseHas('admin_notices', ['subscription_id' => $id, 'actor_id' => null, 'action_url' => $url]);
        $this->assertDatabaseMissing('admin_notices', ['subscription_id' => $offId]);
        $this->get('/customer/reminders')->assertOk()->assertSee('Mở trang hủy chính thức')->assertSee($url)->assertDontSee('Gói của người khác');
    }
}
