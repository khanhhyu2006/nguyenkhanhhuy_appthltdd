<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin actions for communitymoderation records. */
class CommunityModerationController extends Controller
{
    public function moderateCommunityPost(Request $request, int $post): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:active,rejected',
            'moderation_note' => 'nullable|string|max:500',
        ]);
        $updated = DB::table('rental_community_posts')->where('id', $post)->where('owner_id', $request->user()->id)
            ->where('status', 'pending')->update($data + [
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
        abort_unless($updated, 404);

        return back()->with('status', $data['status'] === 'active' ? 'Đã duyệt tin cộng đồng.' : 'Đã từ chối tin cộng đồng.');
    }
}
