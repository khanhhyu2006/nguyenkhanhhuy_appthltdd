<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantCommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenants_can_coordinate_with_residents_in_the_same_building(): void
    {
        $owner = $this->newUser('owner@example.test', 'admin');
        $author = $this->newUser('author@example.test');
        $neighbor = $this->newUser('neighbor@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day A', 'code' => 'P101', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $authorLease = $this->lease($roomId, $author);
        $neighborLease = $this->lease($roomId, $neighbor);
        $authorToken = $author->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $neighborToken = $neighbor->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->assertNotSame($authorToken, $neighborToken);

        $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/community-posts', [
            'lease_id' => $authorLease, 'kind' => 'sublease', 'title' => 'Xin sang nhượng phòng', 'body' => 'Dự kiến chuyển vào cuối tháng.',
        ])->assertCreated()->assertJsonPath('status', 'pending');
        $this->assertDatabaseHas('rental_community_posts', ['author_id' => $author->id, 'status' => 'pending', 'kind' => 'sublease']);

        $groupBuy = $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/community-posts', [
            'lease_id' => $authorLease, 'kind' => 'group_buy', 'title' => 'Gom đơn nước', 'body' => 'Đặt chung tối nay.',
        ])->assertCreated()->assertJsonPath('status', 'active')->json('id');
        $this->assertDatabaseHas('rental_community_posts', ['id' => $groupBuy, 'author_id' => $author->id, 'status' => 'active']);
        $joinResponse = $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/community-posts/{$groupBuy}/join");
        $joinResponse->assertOk()->assertJsonPath('message', 'Đã ghi nhận bạn quan tâm. Không đăng thông tin liên hệ riêng lên bài viết.');
        $this->assertDatabaseHas('rental_community_post_members', ['post_id' => $groupBuy, 'user_id' => $neighbor->id]);
        $this->withTenantToken($neighborToken)->getJson('/api/v1/tenant/overview')->assertOk()
            ->assertJsonPath('community_posts.0.participants_count', 1);

        $parcelId = $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/parcels', [
            'lease_id' => $authorLease, 'description' => 'Nhờ nhận hộ bưu phẩm nhỏ',
        ])->assertCreated()->json('id');
        $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/parcels/{$parcelId}/claim")->assertOk();
        $this->withTenantToken($authorToken)->postJson("/api/v1/tenant/parcels/{$parcelId}/complete")->assertOk();
        $this->assertDatabaseHas('rental_parcel_requests', ['id' => $parcelId, 'status' => 'completed', 'helper_id' => $neighbor->id]);

        $otherOwner = $this->newUser('other-owner@example.test', 'admin');
        $otherRoom = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $otherOwner->id, 'building' => 'Day A', 'code' => 'P101', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $outsider = $this->newUser('outsider@example.test');
        $this->lease($otherRoom, $outsider);
        $outsiderToken = $outsider->createToken('test', ['tenant:read'])->plainTextToken;
        $this->withTenantToken($outsiderToken)->postJson("/api/v1/tenant/community-posts/{$groupBuy}/join")->assertForbidden();
        $this->assertDatabaseCount('rental_community_post_members', 1);
        $this->assertDatabaseCount('rental_leases', 3);
    }

    private function newUser(string $email, string $role = 'user'): User
    {
        $user = new User;
        $user->full_name = ucfirst(strstr($email, '@', true));
        $user->email = $email;
        $user->password = Hash::make('secret');
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function withTenantToken(string $token): static
    {
        app('auth')->forgetGuards();

        return $this->withToken($token);
    }

    private function lease(int $roomId, User $tenant): int
    {
        return DB::table('rental_leases')->insertGetId([
            'room_id' => $roomId, 'tenant' => $tenant->full_name, 'tenant_user_id' => $tenant->id,
            'starts_on' => today()->subDays(10)->toDateString(), 'ends_on' => today()->addDays(180)->toDateString(),
            'deposit' => 2500000, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
