<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Publish, join, and close tenant posts in the same rental community. */
class CommunityPostController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'lease_id' => 'required|integer', 'kind' => 'required|in:group_buy,market,roommate,sublease',
            'title' => 'required|string|max:150', 'body' => 'required|string|max:3000',
            'price' => 'nullable|integer|min:0|max:1000000000',
        ]);
        $lease = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('l.tenant_user_id', $user->id)->where('l.id', $data['lease_id'])
            ->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today())
            ->select('l.id', 'r.owner_id', 'r.building')->first();
        abort_unless($lease, 404);
        $needsReview = in_array($data['kind'], ['roommate', 'sublease'], true);
        $id = DB::table('rental_community_posts')->insertGetId([
            'owner_id' => $lease->owner_id, 'building' => $lease->building, 'lease_id' => $lease->id,
            'author_id' => $user->id, 'kind' => $data['kind'], 'title' => trim($data['title']),
            'body' => trim($data['body']), 'price' => $data['price'] ?? null,
            'status' => $needsReview ? 'pending' : 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json([
            'id' => $id, 'status' => $needsReview ? 'pending' : 'active',
            'message' => $needsReview ? 'Tin đang chờ chủ trọ duyệt.' : 'Tin đã được đăng cho cư dân cùng dãy.',
        ], 201);
    }

    public function close(Request $request, int $post): array
    {
        $updated = DB::table('rental_community_posts')->where('id', $post)->where('author_id', $request->user()->id)
            ->whereIn('status', ['active', 'pending'])->update(['status' => 'closed', 'updated_at' => now()]);
        abort_unless($updated, 404);

        return ['message' => 'Đã đóng tin.'];
    }

    public function join(Request $request, int $post): array
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $post): void {
            $record = DB::table('rental_community_posts')->where('id', $post)->where('status', 'active')->lockForUpdate()->first();
            abort_unless($record && (int) $record->author_id !== (int) $user->id, 404);
            $isNeighbor = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
                ->where('l.tenant_user_id', $user->id)->whereDate('l.starts_on', '<=', today())->whereDate('l.ends_on', '>=', today())
                ->where('r.owner_id', $record->owner_id)->where('r.building', $record->building)->exists();
            abort_unless($isNeighbor, 403);
            abort_if(DB::table('rental_community_post_members')->where('post_id', $post)->where('user_id', $user->id)->exists(),
                409, 'Bạn đã đăng ký quan tâm tin này.');
            DB::table('rental_community_post_members')->insert([
                'post_id' => $post, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return ['message' => 'Đã ghi nhận bạn quan tâm. Không đăng thông tin liên hệ riêng lên bài viết.'];
    }
}
