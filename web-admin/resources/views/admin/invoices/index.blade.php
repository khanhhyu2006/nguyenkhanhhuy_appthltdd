{{-- Màn hình quản trị mục: invoices. --}}
@extends('admin.shell')
@section('title', $titles['invoices'])
@section('content')
<section class="panel operation-panel"><header><h2>Phiếu thu và công nợ</h2><a class="button-link primary" href="{{ route('rentals.record.create','invoice') }}">+ Lập phiếu thu</a></header>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Kỳ · phòng</th><th>Tiền phòng</th><th>Điện</th><th>Nước</th><th>Dịch vụ</th><th>Tổng tiền</th><th>Hạn · trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($invoices as $invoice)
@php($payMethods = ['bank_transfer' => 'Chuyển khoản QR', 'momo' => 'Ví MoMo', 'vnpay' => 'VNPay QR', 'zalopay' => 'ZaloPay', 'deposit_offset' => 'Cấn trừ tiền cọc', 'cash' => 'Tiền mặt'])
<tr><td><strong>{{ substr($invoice->period,0,7) }}</strong><small>{{ $leaseNames[$invoice->lease_id] }}</small></td><td>{{ number_format($invoice->rent,0,',','.') }} ₫</td><td>{{ number_format($invoice->electricity) }} kWh · {{ number_format($invoice->electricity_cost,0,',','.') }} ₫</td><td>{{ number_format($invoice->water) }} m³ · {{ number_format($invoice->water_cost,0,',','.') }} ₫</td><td>{{ number_format($invoice->service_cost,0,',','.') }} ₫@if(($invoice->deposit_offset_amount ?? 0) > 0)<small>Đã trừ cọc: -{{ number_format($invoice->deposit_offset_amount,0,',','.') }} ₫</small>@endif</td><td><strong>{{ number_format($invoice->total,0,',','.') }} ₫</strong></td><td>{{ $invoice->due_on }}<small>{{ $invoice->paid_at ? 'Đã thu'.($invoice->payment_method ? ' · '.($payMethods[$invoice->payment_method] ?? $invoice->payment_method) : '') : ($invoice->due_on<$today ? 'Quá hạn' : 'Chưa thu') }}</small>@if($invoice->payment_reference)<small>Mã GD: {{ $invoice->payment_reference }}</small>@endif</td><td><div class="table-actions"><a class="button-link" href="{{ route('rentals.record.show',['type'=>'invoice','record'=>$invoice->id]) }}">Chi tiết</a>@if(!$invoice->paid_at)<a class="button-link" href="{{ route('rentals.record.edit',['type'=>'invoice','record'=>$invoice->id]) }}">Sửa</a><a class="button-link danger-link" href="{{ route('rentals.record.delete.confirm',['type'=>'invoice','record'=>$invoice->id]) }}">Xóa</a>@endif</div></td></tr>
@empty<tr><td colspan="8" class="empty">Chưa có phiếu thu.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
