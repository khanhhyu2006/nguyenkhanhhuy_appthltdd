<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_login_returns_read_and_write_access_for_the_app(): void
    {
        $tenant = $this->tenant();

        $response = $this->postJson('/api/v1/tenant/login', [
            'email' => 'tenant@example.test',
            'password' => 'tenant-password',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->withToken($response->json('token'))->getJson('/api/v1/tenant/overview')->assertOk();
        $this->assertContains('tenant:read', $tenant->tokens()->first()->abilities);
        $this->assertContains('tenant:write', $tenant->tokens()->first()->abilities);
    }

    public function test_read_only_tenant_token_cannot_write_and_forbidden_actions_do_not_revoke_it(): void
    {
        $tenant = $this->tenant();
        $token = $tenant->createToken('read-only-app', ['tenant:read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/tenant/overview')->assertOk();
        $this->withToken($token)->postJson('/api/v1/tenant/logout')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')->assertOk();
    }

    public function test_tenant_api_requires_a_valid_token(): void
    {
        $this->getJson('/api/v1/tenant/overview')->assertUnauthorized();
    }

    public function test_expo_web_development_origin_can_call_the_api(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:8081',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/tenant/login')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8081');
    }

    public function test_admin_created_rental_data_is_visible_in_the_tenant_app_api(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy API', 'code' => 'P101', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(30)->toDateString(),
            'ends_on' => today()->addMonths(3)->toDateString(), 'deposit' => 2500000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();
        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId, 'period' => today()->format('Y-m'), 'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 100, 'water' => 4, 'service_cost' => 80000,
        ])->assertSessionHasNoErrors();

        $login = $this->postJson('/api/v1/tenant/login', [
            'email' => $tenant->email, 'password' => 'tenant-password',
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($login->json('token'))->getJson('/api/v1/tenant/overview')
            ->assertOk()->assertJsonPath('leases.0.code', 'P101')
            ->assertJsonPath('latest_invoice.rent', 2500000)
            ->assertJsonPath('latest_invoice.electricity_cost', 350000)
            ->assertJsonPath('latest_invoice.total', 2990000);
    }

    private function tenant(): User
    {
        $tenant = new User;
        $tenant->full_name = 'Tenant Test';
        $tenant->email = 'tenant@example.test';
        $tenant->password = Hash::make('tenant-password');
        $tenant->role = 'user';
        $tenant->is_active = true;
        $tenant->save();

        return $tenant;
    }
}
