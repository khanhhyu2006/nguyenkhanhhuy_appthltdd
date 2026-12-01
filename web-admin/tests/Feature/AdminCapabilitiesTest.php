<?php

namespace Tests\Feature;

use App\Jobs\ProcessInvoice;
use App\Models\User;
use App\Services\ExchangeRateSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminCapabilitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_moderator_can_manage_templates_but_not_system_settings(): void
    {
        $moderator = User::factory()->create(['role' => 'admin', 'is_active' => true, 'admin_level' => 'moderator']);
        $this->actingAs($moderator)->get('/templates')->assertOk();
        $this->get('/settings')->assertForbidden();
        $this->post('/settings/retry')->assertForbidden();
    }

    public function test_admin_totp_challenge_is_required_when_enrolled(): void
    {
        $totp = new Google2FA();
        $secret = $totp->generateSecretKey();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'totp_secret' => $secret]);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/login/verify');
        $this->get('/')->assertRedirect('/login');
        $this->post('/login/verify', ['code' => $totp->getCurrentOtp($secret)])->assertRedirect('/');
        $this->get('/settings')->assertOk();
    }

    public function test_customer_invoice_enters_queue_and_regex_processes_it(): void
    {
        Queue::fake();
        $customer = User::factory()->create(['is_active' => true])->refresh();
        $this->actingAs($customer)->post('/customer/invoices', ['text' => "Service: Spotify\nTotal: 59000 VND\nNext billing: 2027-01-10"])->assertRedirect();
        Queue::assertPushed(ProcessInvoice::class, function (ProcessInvoice $job) {
            app()->call([$job, 'handle']);
            $this->assertDatabaseHas('ai_ingestion_logs', ['id' => $job->logId, 'status' => 'processed', 'parser' => 'regex']);
            return true;
        });
    }

    public function test_exchange_rate_sync_inverts_rates_and_preserves_one_record_per_date(): void
    {
        Http::fake(['api.frankfurter.dev/*' => Http::response([['quote' => 'USD', 'date' => '2026-12-01', 'rate' => 0.00004]])]);
        $sync = app(ExchangeRateSync::class);
        $sync->run();
        $sync->run();
        $this->assertDatabaseCount('exchange_rates', 1);
        $this->assertDatabaseHas('exchange_rates', ['currency_code' => 'USD', 'rate_to_vnd' => 25000]);
    }
}
