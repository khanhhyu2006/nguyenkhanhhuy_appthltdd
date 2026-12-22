<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateCommunityPostRequest;
use App\Models\CommunityPost;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;

class CommunityModerationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Duyệt hoặc từ chối tin cộng đồng đang chờ và lưu người duyệt cùng ghi chú. */
    public function moderateCommunityPost(ModerateCommunityPostRequest $request, int $post): RedirectResponse
    {
        $data = $request->validated();
        $record = CommunityPost::query()->where('owner_id', $request->user()->id)
            ->where('status', 'pending')->findOrFail($post);
        $record->fill($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'community.moderate',
            'community_post',
            $record->id,
            sprintf('%s tin cộng đồng "%s".', $data['status'] === 'active' ? 'Duyệt' : 'Từ chối', $record->title),
        );

        return back()->with('status', $data['status'] === 'active' ? 'Đã duyệt tin cộng đồng.' : 'Đã từ chối tin cộng đồng.');
    }
}
