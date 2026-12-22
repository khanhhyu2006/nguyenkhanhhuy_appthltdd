<?php

namespace Tests\Feature;

use App\Models\CommunityPostImage;
use App\Models\User;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function test_pass_item_post_saves_product_images_to_database_and_serves_them(): void
    {
        Storage::fake('public');

        $owner = $this->newUser('market-owner@example.test', 'admin');
        $seller = $this->newUser('seller@example.test');
        $buyer = $this->newUser('buyer@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day B', 'code' => 'P201', 'rent' => 2800000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sellerLease = $this->lease($roomId, $seller);
        $this->lease($roomId, $buyer);

        $sellerToken = $seller->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $buyerToken = $buyer->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        $firstPhoto = $this->fakePngUpload('quat-dung-1.png');
        $secondPhoto = $this->fakePngUpload('quat-dung-2.png');

        $response = $this->withTenantToken($sellerToken)->post('/api/v1/tenant/community-posts', [
            'lease_id' => $sellerLease,
            'kind' => 'market',
            'title' => 'Pass quạt đứng Senko',
            'body' => 'Quạt chạy êm, còn bảo hành 6 tháng.',
            'price' => 220000,
            'item_condition' => 'like_new',
            'images' => [$firstPhoto, $secondPhoto],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'active')
            ->assertJsonCount(2, 'images');

        $postId = $response->json('id');
        $this->assertDatabaseHas('rental_community_posts', [
            'id' => $postId,
            'kind' => 'market',
            'price' => 220000,
            'item_condition' => 'like_new',
        ]);

        $images = CommunityPostImage::query()->where('post_id', $postId)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $overview = $this->withTenantToken($buyerToken)->getJson('/api/v1/tenant/overview');
        $overview->assertOk()
            ->assertJsonPath('community_posts.0.id', $postId)
            ->assertJsonPath('community_posts.0.item_condition', 'like_new')
            ->assertJsonCount(2, 'community_posts.0.images');

        $imageUrl = $overview->json('community_posts.0.images.0.url');
        $this->assertStringStartsWith('/api/v1/community-images/', $imageUrl);
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', $images[0]->mime_type);
    }

    public function test_pass_item_rejects_more_than_four_images_or_non_image_files(): void
    {
        Storage::fake('public');

        $owner = $this->newUser('val-owner@example.test', 'admin');
        $seller = $this->newUser('val-seller@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day C', 'code' => 'P301', 'rent' => 2800000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sellerLease = $this->lease($roomId, $seller);
        $sellerToken = $seller->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        $fiveImages = array_map(fn (int $i) => $this->fakePngUpload("item-{$i}.png"), range(1, 5));
        $this->withTenantToken($sellerToken)->post('/api/v1/tenant/community-posts', [
            'lease_id' => $sellerLease,
            'kind' => 'market',
            'title' => 'Pass quá nhiều ảnh',
            'body' => 'Kiểm tra giới hạn ảnh.',
            'images' => $fiveImages,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['images']);

        $this->withTenantToken($sellerToken)->post('/api/v1/tenant/community-posts', [
            'lease_id' => $sellerLease,
            'kind' => 'market',
            'title' => 'Pass file không hợp lệ',
            'body' => 'Kiểm tra định dạng file.',
            'images' => [UploadedFile::fake()->create('note.txt', 10, 'text/plain')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['images.0']);
    }

    public function test_community_post_includes_cors_headers_on_success_validation_and_payload_too_large(): void
    {
        Storage::fake('public');

        $owner = $this->newUser('cors-owner@example.test', 'admin');
        $seller = $this->newUser('cors-seller@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day D', 'code' => 'P401', 'rent' => 2800000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $sellerLease = $this->lease($roomId, $seller);
        $sellerToken = $seller->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $origin = 'http://localhost:8081';

        $created = $this->withTenantToken($sellerToken)
            ->withHeaders(['Origin' => $origin, 'Accept' => 'application/json'])
            ->post('/api/v1/tenant/community-posts', [
                'lease_id' => $sellerLease,
                'kind' => 'market',
                'title' => 'Pass bàn học gọn nhẹ',
                'body' => 'Kiểm tra header CORS khi tải ảnh lên.',
                'images' => [$this->fakePngUpload('ban-hoc.png')],
            ]);

        $created->assertCreated()->assertHeader('Access-Control-Allow-Origin', $origin);

        $invalid = $this->withTenantToken($sellerToken)
            ->withHeaders(['Origin' => $origin, 'Accept' => 'application/json'])
            ->postJson('/api/v1/tenant/community-posts', [
                'lease_id' => $sellerLease,
                'kind' => 'invalid',
                'title' => 'Tin lỗi',
                'body' => 'Kiểm tra CORS khi 422.',
            ]);

        $invalid->assertUnprocessable()->assertHeader('Access-Control-Allow-Origin', $origin);

        $tooLarge = $this->withTenantToken($sellerToken)
            ->withHeaders(['Origin' => $origin, 'Accept' => 'application/json'])
            ->withServerVariables(['CONTENT_LENGTH' => '999999999'])
            ->post('/api/v1/tenant/community-posts', []);

        $tooLarge->assertStatus(413)
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertJsonPath('message', 'Dung lượng tệp tải lên quá lớn. Vui lòng chọn ảnh nhỏ hơn hoặc giảm số lượng ảnh.');

        $this->assertContains('TEMP', ServeCommand::$passthroughVariables);
        $this->assertContains('TMP', ServeCommand::$passthroughVariables);
    }

    public function test_tenants_can_comment_on_community_posts(): void
    {
        Cache::flush();
        $owner = $this->newUser('cmt-owner@example.test', 'admin');
        $author = $this->newUser('cmt-author@example.test');
        $neighbor = $this->newUser('cmt-neighbor@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day E', 'code' => 'P501', 'rent' => 2700000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $authorLease = $this->lease($roomId, $author);
        $this->lease($roomId, $neighbor);

        $authorToken = $author->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $neighborToken = $neighbor->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        $postId = $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/community-posts', [
            'lease_id' => $authorLease,
            'kind' => 'market',
            'title' => 'Pass nồi cơm điện mini',
            'body' => 'Còn mới 90%, dùng bình thường.',
            'price' => 150000,
        ])->assertCreated()->json('id');

        $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/community-posts/{$postId}/comments", [
            'body' => 'Tối nay 19h mình qua xem được không bạn?',
        ])->assertCreated()
            ->assertJsonPath('author_name', $neighbor->full_name)
            ->assertJsonPath('body', 'Tối nay 19h mình qua xem được không bạn?');

        $this->withTenantToken($authorToken)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('community_posts.0.comments.0.body', 'Tối nay 19h mình qua xem được không bạn?')
            ->assertJsonPath('community_posts.0.comments.0.author_name', $neighbor->full_name);

        // Người ngoài dãy không thể bình luận bài đăng.
        $otherOwner = $this->newUser('cmt-other-owner@example.test', 'admin');
        $otherRoomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $otherOwner->id, 'building' => 'Day E', 'code' => 'P501', 'rent' => 2700000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $outsider = $this->newUser('cmt-outsider@example.test');
        $this->lease($otherRoomId, $outsider);
        $outsiderToken = $outsider->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        $this->withTenantToken($outsiderToken)->postJson("/api/v1/tenant/community-posts/{$postId}/comments", [
            'body' => 'Xin hỏi còn không?',
        ])->assertForbidden();
    }

    public function test_author_can_cancel_open_parcel_request_only(): void
    {
        Cache::flush();
        $owner = $this->newUser('pcl-owner@example.test', 'admin');
        $author = $this->newUser('pcl-author@example.test');
        $neighbor = $this->newUser('pcl-neighbor@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day F', 'code' => 'P502', 'rent' => 2700000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $authorLease = $this->lease($roomId, $author);
        $this->lease($roomId, $neighbor);

        $authorToken = $author->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $neighborToken = $neighbor->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        // Tác giả hủy lời nhờ nhận hộ khi còn open; hàng xóm không hủy hộ được; đơn đã claimed không hủy được.
        $openParcelId = $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/parcels', [
            'lease_id' => $authorLease,
            'description' => 'Gói hàng Tiki nhỏ',
        ])->assertCreated()->json('id');

        $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/parcels/{$openParcelId}/cancel")->assertNotFound();
        $this->withTenantToken($authorToken)->postJson("/api/v1/tenant/parcels/{$openParcelId}/cancel")
            ->assertOk()
            ->assertJsonPath('message', 'Đã hủy lời nhờ nhận hộ đồ.');
        $this->assertDatabaseHas('rental_parcel_requests', ['id' => $openParcelId, 'status' => 'cancelled']);

        $claimedParcelId = $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/parcels', [
            'lease_id' => $authorLease,
            'description' => 'Gói hàng Lazada',
        ])->assertCreated()->json('id');
        $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/parcels/{$claimedParcelId}/claim")->assertOk();
        $this->withTenantToken($authorToken)->postJson("/api/v1/tenant/parcels/{$claimedParcelId}/cancel")->assertNotFound();
    }

    public function test_authors_can_edit_posts_and_edit_or_delete_own_comments_only(): void
    {
        Cache::flush();
        $owner = $this->newUser('edit-owner@example.test', 'admin');
        $author = $this->newUser('edit-author@example.test');
        $neighbor = $this->newUser('edit-neighbor@example.test');
        $roomId = DB::table('rental_rooms')->insertGetId([
            'owner_id' => $owner->id, 'building' => 'Day G', 'code' => 'P701', 'rent' => 2700000,
            'electricity_rate' => 3500, 'water_rate' => 15000, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $authorLease = $this->lease($roomId, $author);
        $this->lease($roomId, $neighbor);

        $authorToken = $author->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;
        $neighborToken = $neighbor->createToken('test', ['tenant:read', 'tenant:write'])->plainTextToken;

        $postId = (int) $this->withTenantToken($authorToken)->postJson('/api/v1/tenant/community-posts', [
            'lease_id' => $authorLease,
            'kind' => 'market',
            'title' => 'Pass ấm siêu tốc',
            'body' => 'Mới dùng 2 tháng.',
            'price' => 180000,
            'item_condition' => 'good',
        ])->assertCreated()->json('id');

        // Hàng xóm không sửa được bài của tác giả.
        $this->withTenantToken($neighborToken)->putJson("/api/v1/tenant/community-posts/{$postId}", [
            'title' => 'Sửa trái phép',
            'body' => 'Không được phép.',
        ])->assertNotFound();

        // Tác giả chỉnh sửa bài Pass đồ thành công.
        $this->withTenantToken($authorToken)->putJson("/api/v1/tenant/community-posts/{$postId}", [
            'title' => 'Pass ấm siêu tốc Inox',
            'body' => 'Mới dùng 2 tháng, giảm giá nhanh.',
            'price' => 120000,
            'item_condition' => 'like_new',
        ])->assertOk()
            ->assertJsonPath('title', 'Pass ấm siêu tốc Inox')
            ->assertJsonPath('price', 120000)
            ->assertJsonPath('item_condition', 'like_new');

        // Hàng xóm bình luận, tác giả bài viết không sửa/xóa bình luận của hàng xóm được.
        $commentId = (int) $this->withTenantToken($neighborToken)->postJson("/api/v1/tenant/community-posts/{$postId}/comments", [
            'body' => '100k được không bạn?',
        ])->assertCreated()->json('id');

        $this->withTenantToken($authorToken)->putJson("/api/v1/tenant/community-posts/{$postId}/comments/{$commentId}", [
            'body' => 'Sửa hộ trái phép',
        ])->assertNotFound();
        $this->withTenantToken($authorToken)->deleteJson("/api/v1/tenant/community-posts/{$postId}/comments/{$commentId}")
            ->assertNotFound();

        // Chủ bình luận sửa rồi thu hồi thành công.
        $this->withTenantToken($neighborToken)->putJson("/api/v1/tenant/community-posts/{$postId}/comments/{$commentId}", [
            'body' => '110k tối nay mình qua lấy nhé!',
        ])->assertOk()
            ->assertJsonPath('body', '110k tối nay mình qua lấy nhé!')
            ->assertJsonPath('edited', true);

        $this->withTenantToken($neighborToken)->deleteJson("/api/v1/tenant/community-posts/{$postId}/comments/{$commentId}")
            ->assertOk()
            ->assertJsonPath('message', 'Đã thu hồi bình luận.');
        $this->assertDatabaseMissing('rental_community_post_comments', ['id' => $commentId]);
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

    private function fakePngUpload(string $filename): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+1N8AAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($filename, $pngBytes ?: '');
    }
}
