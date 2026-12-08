<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReplyLeaseRequest as ReplyLeaseRequestData;
use App\Models\LeaseRequest as LeaseRequestModel;
use Illuminate\Http\RedirectResponse;

/** Xử lý phản hồi yêu cầu gia hạn hoặc trả phòng của người thuê. */
class LeaseRequestController extends Controller
{
    /** Chấp nhận hoặc từ chối yêu cầu đang chờ thuộc hợp đồng của chủ trọ. */
    public function replyLeaseRequest(ReplyLeaseRequestData $request, int $leaseRequest): RedirectResponse
    {
        $data = $request->validated();
        $record = LeaseRequestModel::query()
            ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->where('status', 'pending')->findOrFail($leaseRequest);
        $record->fill($data)->save();

        return back()->with('status', 'Đã phản hồi yêu cầu của người thuê.');
    }
}
