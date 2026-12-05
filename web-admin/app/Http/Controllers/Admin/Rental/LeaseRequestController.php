<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin actions for leaserequest records. */
class LeaseRequestController extends Controller
{
    public function replyLeaseRequest(Request $request, int $leaseRequest): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:accepted,declined', 'owner_reply' => 'nullable|string|max:1000']);
        $leases = DB::table('rental_leases as l')->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('r.owner_id', $request->user()->id)->select('l.id');
        $updated = DB::table('rental_lease_requests')->where('id', $leaseRequest)->whereIn('lease_id', $leases)->where('status', 'pending')
            ->update($data + ['updated_at' => now()]);
        abort_unless($updated, 404);

        return back()->with('status', 'Đã phản hồi yêu cầu của người thuê.');
    }
}
