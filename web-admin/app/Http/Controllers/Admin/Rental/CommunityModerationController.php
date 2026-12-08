<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateCommunityPostRequest;
use App\Models\CommunityPost;
use Illuminate\Http\RedirectResponse;

class CommunityModerationController extends Controller
{
    /** Duyệt hoặc từ chối tin cộng đồng đang chờ và lưu người duyệt cùng ghi chú. */
    public function moderateCommunityPost(ModerateCommunityPostRequest $request, int $post): RedirectResponse
    {
        $data = $request->validated();
        $record = CommunityPost::query()->where('owner_id', $request->user()->id)
            ->where('status', 'pending')->findOrFail($post);
        $record->fill($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        return back()->with('status', $data['status'] === 'active' ? 'Đã duyệt tin cộng đồng.' : 'Đã từ chối tin cộng đồng.');
    }
}
