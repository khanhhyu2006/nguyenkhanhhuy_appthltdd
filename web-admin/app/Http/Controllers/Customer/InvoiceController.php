<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInvoice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    // Tiếp nhận hóa đơn tải lên từ cổng khách hàng.
    public function submit(Request $request)
    {
        $data = $request->validate(['text' => 'nullable|required_without:image|string|max:10000', 'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096']);
        $file = $request->file('image');
        $path = $file?->store('invoices', 'local');
        $this->enqueue($request->user(), $file ? 'receipt_ocr' : 'email_text', $data['text'] ?? null, $path, $file?->getMimeType());

        return back()->with('status', 'Đã tiếp nhận hóa đơn.');
    }

    // Xử lý yêu cầu hóa đơn đến từ webhook Mailgun.
    public function mailgun(Request $request)
    {
        $secret = config('integrations.mailgun_signing_key');
        abort_unless($secret, 503);
        $data = $request->validate(['timestamp' => 'required|integer', 'token' => 'required|string|max:128',
            'signature' => 'required|string|size:64', 'recipient' => 'required|email|max:191', 'body-plain' => 'required|string']);
        abort_unless(abs(now()->timestamp - (int) $data['timestamp']) <= 300 &&
            hash_equals(hash_hmac('sha256', $data['timestamp'].$data['token'], $secret), $data['signature']), 403);
        $user = User::where('inbound_email_alias', strtolower($data['recipient']))->where('role', 'user')->where('is_active', true)->firstOrFail();
        if (Cache::add('mailgun:'.hash('sha256', $data['token']), true, 600)) {
            try {
                $this->enqueue($user, 'email_forward', mb_substr($data['body-plain'], 0, 10000));
            } catch (\Throwable $exception) {
                Cache::forget('mailgun:'.hash('sha256', $data['token']));
                throw $exception;
            }
        }

        return response()->noContent();
    }

    // Lưu nhật ký đầu vào và đưa hóa đơn vào hàng đợi xử lý.
    private function enqueue(User $user, string $type, ?string $text, ?string $path = null, ?string $mime = null): void
    {
        $id = DB::table('ai_ingestion_logs')->insertGetId([
            'user_id' => $user->id, 'input_type' => $type, 'input_preview' => $text,
            'status' => 'pending', 'image_path' => $path, 'created_at' => now(),
        ]);
        ProcessInvoice::dispatch($id, $path, $mime);
    }
}
