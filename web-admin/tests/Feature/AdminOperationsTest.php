<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_operations_save_real_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $owner = User::factory()->create();
        $category = DB::table('categories')->insertGetId(['name' => 'Video', 'slug' => 'video', 'icon' => 'tv', 'color_hex' => '#8b2e2e']);
        $template = DB::table('service_templates')->insertGetId(['name' => 'Video Plus', 'slug' => 'video-plus', 'category_id' => $category, 'logo_url' => 'logos/spotify.svg']);
        $subscription = DB::table('subscriptions')->insertGetId([
            'user_id' => $owner->id, 'category_id' => $category, 'template_id' => $template, 'service_name' => 'Video Plus',
            'amount' => 120001, 'amount_vnd' => 120001, 'next_billing_date' => today()->addDays(3)->toDateString(),
        ]);
        $log = DB::table('ai_ingestion_logs')->insertGetId(['user_id' => $owner->id, 'status' => 'processed', 'input_type' => 'email_text']);

        $this->actingAs($admin);
        $this->get('/operations')->assertOk()->assertSee('Video Plus');
        $this->get('/templates')->assertOk()->assertSee('logos/spotify.svg');
        $this->get('/data/subscriptions')->assertOk()->assertSee('logos/spotify.svg');
        $this->get('/users/'.$owner->id)->assertOk()->assertSee('Video Plus');
        $this->get('/subscriptions/'.$subscription)->assertOk()->assertSee('Còn 3 ngày')->assertSee($owner->email)->assertSee('Chia hóa đơn')->assertSee('logos/spotify.svg');
        $this->get('/ingestion-logs/'.$log)->assertOk()->assertSee('Lưu kiểm định');
        $this->get('/demo.html')->assertNotFound();
        $this->post('/subscriptions/'.$subscription.'/remind')->assertRedirect();
        $this->post('/subscriptions/'.$subscription.'/remind')->assertRedirect();
        $this->assertDatabaseCount('admin_notices', 1);
        $this->get('/subscriptions/'.$subscription)->assertOk()->assertSee('Đã tạo ·')->assertDontSee('Tạo nhắc hạn cho khách này');
        $this->post('/operations/alerts', ['template_id' => $template, 'title' => 'Tăng giá', 'body' => 'Kiểm tra kỳ tiếp theo'])->assertRedirect();
        $this->assertDatabaseHas('admin_notices', ['user_id' => $owner->id, 'kind' => 'price']);
        DB::table('subscriptions')->where('id', $subscription)->update(['plan_name' => 'Family']);
        $other = User::factory()->create();
        DB::table('subscriptions')->insert([
            'user_id' => $other->id, 'template_id' => $template, 'service_name' => 'Video Plus',
            'plan_name' => 'Individual', 'amount' => 59000, 'amount_vnd' => 59000,
        ]);
        $this->post('/operations/alerts', ['template_id' => $template, 'plan_name' => 'family', 'title' => 'Family tăng giá'])->assertRedirect();
        $this->assertDatabaseHas('admin_notices', ['user_id' => $owner->id, 'title' => 'Family tăng giá']);
        $this->assertDatabaseMissing('admin_notices', ['user_id' => $other->id, 'title' => 'Family tăng giá']);
        $this->post('/subscriptions/'.$subscription.'/split', ['name' => 'Nhóm Video', 'members' => "Anh\nBình"])->assertRedirect('/data/group-splits');
        $this->assertDatabaseHas('group_splits', ['member_name' => 'Anh', 'amount_due' => 60001]);
        $split = DB::table('group_splits')->value('id');
        $this->post('/group-splits/'.$split.'/paid')->assertRedirect();
        $this->assertDatabaseHas('group_splits', ['id' => $split, 'payment_status' => 'paid']);
        $this->post('/users/'.$owner->id.'/support', ['subject' => 'Kiểm tra khoản đóng', 'body' => 'Đối chiếu hóa đơn'])->assertRedirect();
        $case = DB::table('support_cases')->value('id');
        $this->post('/support/'.$case.'/close', ['resolution' => 'Đã đối chiếu'])->assertRedirect();
        $this->post('/ingestion-logs/'.$log.'/review', ['decision' => 'rejected', 'note' => 'Ảnh mờ'])->assertRedirect();
        $this->post('/operations/messages', ['renewal' => 'Nhắc {service_name}', 'trial' => 'Còn {days_left} ngày'])->assertRedirect();
        $this->post('/operations/tips', ['title' => 'Tiết kiệm', 'body' => 'So sánh các gói', 'placement' => 'both'])->assertRedirect();
        $this->get('/operations/backup')->assertOk()->assertJsonPath('tables.service_templates.0.name', 'Video Plus');
        $this->post('/subscriptions/'.$subscription.'/cancel')->assertRedirect();
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription, 'status' => 'cancelled']);
        $this->assertDatabaseHas('admin_audits', ['actor_id' => $admin->id, 'action' => 'Hủy theo dõi gói']);
    }

    public function test_admin_registers_a_plan_and_calculates_its_due_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create();
        $this->actingAs($admin)->get('/users/'.$customer->id.'/subscriptions/create')->assertOk();
        $this->post('/users/'.$customer->id.'/subscriptions', [
            'service_name' => 'Spotify', 'amount' => 59000, 'currency' => 'VND',
            'started_on' => '2027-01-31', 'billing_cycle' => 'monthly', 'reminder_days' => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $customer->id, 'service_name' => 'Spotify', 'started_on' => '2027-01-31',
            'next_billing_date' => '2027-02-28', 'reminder_days' => 5, 'amount_vnd' => 59000,
            'payment_method_id' => null,
        ]);
        $this->get('/data/subscriptions')->assertOk()->assertSee('31/01/2027')->assertSee('28/02/2027')->assertDontSee('Nguồn tiền');
        $this->get('/data/payment-methods')->assertNotFound();
    }
}
