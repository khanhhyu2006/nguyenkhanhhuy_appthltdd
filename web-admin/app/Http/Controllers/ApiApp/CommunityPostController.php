<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateCommunityPostRequest;
use App\Models\CommunityPost;
use App\Models\CommunityPostComment;
use App\Models\CommunityPostImage;
use App\Models\CommunityPostMember;
use App\Models\Lease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Tạo, tham gia, đóng tin và phục vụ hình ảnh trong cộng đồng cư dân cùng dãy trọ. */
class CommunityPostController extends Controller
{
    /** Tạo tin mua chung, pass đồ / thanh lý (kèm ảnh sản phẩm), tìm người ở ghép hoặc sang nhượng phòng. */
    public function store(CreateCommunityPostRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $lease = Lease::query()->with('room')->accessibleToTenant($user->id)
            ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->find($data['lease_id']);
        abort_unless($lease, 404);

        $needsReview = in_array($data['kind'], ['roommate', 'sublease'], true);
        $uploadedFiles = $request->file('images', []);
        if ($uploadedFiles instanceof UploadedFile) {
            $uploadedFiles = [$uploadedFiles];
        }

        $storedPaths = [];

        try {
            $post = DB::transaction(function () use ($user, $lease, $data, $needsReview, $uploadedFiles, &$storedPaths): CommunityPost {
                $post = CommunityPost::create([
                    'owner_id' => $lease->room->owner_id,
                    'building' => $lease->room->building,
                    'lease_id' => $lease->id,
                    'author_id' => $user->id,
                    'kind' => $data['kind'],
                    'title' => trim($data['title']),
                    'body' => trim($data['body']),
                    'price' => $data['price'] ?? null,
                    'item_condition' => $data['kind'] === 'market' ? ($data['item_condition'] ?? null) : null,
                    'status' => $needsReview ? 'pending' : 'active',
                ]);

                $directory = 'community-posts/'.now()->format('Y/m');
                foreach (array_values($uploadedFiles) as $index => $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $storedPath = $file->storeAs($directory, $filename, 'public');
                    abort_if($storedPath === false, 500, 'Không thể lưu hình ảnh sản phẩm.');
                    $storedPaths[] = $storedPath;

                    $post->images()->create([
                        'token' => Str::random(40),
                        'path' => $storedPath,
                        'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                        'mime_type' => $file->getMimeType() ?: 'image/jpeg',
                        'size' => (int) ($file->getSize() ?: 0),
                        'sort_order' => $index,
                    ]);
                }

                return $post->load('images');
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return response()->json([
            'id' => $post->id,
            'status' => $needsReview ? 'pending' : 'active',
            'images' => $post->images->map(fn (CommunityPostImage $image): array => [
                'id' => $image->id,
                'url' => '/api/v1/community-images/'.$image->token,
                'mime_type' => $image->mime_type,
            ])->values()->all(),
            'message' => $needsReview
                ? 'Tin đang chờ chủ trọ duyệt.'
                : ($data['kind'] === 'market' ? 'Tin pass đồ đã được đăng cho cư dân cùng dãy.' : 'Tin đã được đăng cho cư dân cùng dãy.'),
        ], 201);
    }

    /** Trả về file ảnh sản phẩm theo token ngẫu nhiên đã lưu trong database. */
    public function showImage(string $token): StreamedResponse
    {
        $image = CommunityPostImage::query()->where('token', $token)->firstOrFail();
        abort_unless(Storage::disk('public')->exists($image->path), 404);

        return Storage::disk('public')->response($image->path, null, [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /** Cho tác giả chỉnh sửa nội dung, giá hoặc tình trạng bài viết đã đăng. */
    public function update(Request $request, int $post): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:5', 'max:3000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'item_condition' => ['nullable', 'in:like_new,good,used,free'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề bài đăng.',
            'title.min' => 'Tiêu đề cần ít nhất 3 ký tự.',
            'body.required' => 'Vui lòng nhập mô tả bài đăng.',
            'body.min' => 'Mô tả cần ít nhất 5 ký tự.',
            'price.integer' => 'Giá tiền phải là số nguyên.',
            'item_condition.in' => 'Tình trạng món đồ không hợp lệ.',
        ]);

        $record = CommunityPost::query()
            ->where('author_id', $request->user()->id)
            ->whereIn('status', ['active', 'pending', 'rejected'])
            ->findOrFail($post);

        $record->title = trim($data['title']);
        $record->body = trim($data['body']);
        $record->price = array_key_exists('price', $data) ? $data['price'] : $record->price;
        if ($record->kind === 'market') {
            $record->item_condition = $data['item_condition'] ?? $record->item_condition;
        }
        if ($record->status === 'rejected' && in_array($record->kind, ['roommate', 'sublease'], true)) {
            $record->status = 'pending';
            $record->moderation_note = null;
        }
        $record->save();

        return response()->json([
            'id' => $record->id,
            'status' => $record->status,
            'title' => $record->title,
            'body' => $record->body,
            'price' => $record->price,
            'item_condition' => $record->item_condition,
            'message' => $record->status === 'pending'
                ? 'Đã cập nhật bài đăng và gửi lại chủ trọ duyệt.'
                : 'Đã cập nhật bài đăng thành công.',
        ]);
    }

    /** Cho tác giả đóng tin đang hoạt động hoặc đang chờ chủ trọ duyệt. */
    public function close(Request $request, int $post): array
    {
        $record = CommunityPost::query()->where('author_id', $request->user()->id)
            ->whereIn('status', ['active', 'pending'])->findOrFail($post);
        $record->status = 'closed';
        $record->save();

        return ['message' => $record->kind === 'market' ? 'Đã đánh dấu món đồ là đã thanh lý.' : 'Đã đóng tin.'];
    }

    /** Ghi nhận người thuê cùng dãy quan tâm tin, không cho tác giả tự tham gia. */
    public function join(Request $request, int $post): array
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $post): void {
            $record = CommunityPost::query()->where('status', 'active')->lockForUpdate()->find($post);
            abort_unless($record && (int) $record->author_id !== (int) $user->id, 404);
            $isNeighbor = Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->whereHas('room', fn ($query) => $query->where('owner_id', $record->owner_id)->where('building', $record->building))
                ->exists();
            abort_unless($isNeighbor, 403);
            abort_if(CommunityPostMember::query()->where('post_id', $post)->where('user_id', $user->id)->exists(),
                409, 'Bạn đã đăng ký quan tâm tin này.');
            $record->members()->create(['user_id' => $user->id]);
        });

        return ['message' => 'Đã ghi nhận bạn quan tâm. Không đăng thông tin liên hệ riêng lên bài viết.'];
    }

    /** Thêm bình luận trao đổi trực tiếp trên bài đăng cộng đồng hoặc pass đồ. */
    public function comment(Request $request, int $post): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:500'],
        ], [
            'body.required' => 'Vui lòng nhập nội dung bình luận.',
            'body.min' => 'Bình luận phải có ít nhất 2 ký tự.',
            'body.max' => 'Bình luận tối đa 500 ký tự.',
        ]);

        $user = $request->user();
        $record = CommunityPost::query()->where('status', 'active')->findOrFail($post);

        $isSameBuilding = (int) $record->author_id === (int) $user->id
            || Lease::query()->accessibleToTenant($user->id)
                ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                ->whereHas('room', fn ($query) => $query->where('owner_id', $record->owner_id)->where('building', $record->building))
                ->exists();
        abort_unless($isSameBuilding, 403, 'Bạn chỉ có thể bình luận bài đăng cùng dãy trọ.');

        $comment = $record->comments()->create([
            'user_id' => $user->id,
            'body' => trim($data['body']),
        ]);

        return response()->json([
            'id' => $comment->id,
            'post_id' => $record->id,
            'author_id' => $user->id,
            'author_name' => $user->full_name,
            'body' => $comment->body,
            'created_at' => $comment->created_at?->toIso8601String(),
            'edited' => false,
            'message' => 'Đã gửi bình luận.',
        ], 201);
    }

    /** Cho tác giả sửa nội dung bình luận của chính mình. */
    public function updateComment(Request $request, int $post, int $comment): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:500'],
        ], [
            'body.required' => 'Vui lòng nhập nội dung bình luận.',
            'body.min' => 'Bình luận phải có ít nhất 2 ký tự.',
            'body.max' => 'Bình luận tối đa 500 ký tự.',
        ]);

        $record = CommunityPostComment::query()
            ->where('post_id', $post)
            ->where('user_id', $request->user()->id)
            ->findOrFail($comment);

        $record->body = trim($data['body']);
        $record->save();

        return response()->json([
            'id' => $record->id,
            'post_id' => $record->post_id,
            'body' => $record->body,
            'edited' => true,
            'updated_at' => $record->updated_at?->toIso8601String(),
            'message' => 'Đã cập nhật bình luận.',
        ]);
    }

    /** Cho tác giả thu hồi (xóa) bình luận của chính mình. */
    public function deleteComment(Request $request, int $post, int $comment): JsonResponse
    {
        $record = CommunityPostComment::query()
            ->where('post_id', $post)
            ->where('user_id', $request->user()->id)
            ->findOrFail($comment);

        $record->delete();

        return response()->json([
            'message' => 'Đã thu hồi bình luận.',
        ]);
    }
}
