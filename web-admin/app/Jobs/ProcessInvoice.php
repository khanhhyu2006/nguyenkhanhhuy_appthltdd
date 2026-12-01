<?php

namespace App\Jobs;

use App\Services\InvoiceParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProcessInvoice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 40;

    public function __construct(public int $logId, public ?string $imagePath = null, public ?string $mime = null) {}

    // Bóc tách hóa đơn trong hàng đợi và lưu kết quả xử lý.
    public function handle(InvoiceParser $parser): void
    {
        $log = DB::table('ai_ingestion_logs')->find($this->logId);
        if (!$log || !in_array($log->status, ['pending', 'failed'], true)) return;
        $text = (string) $log->input_preview;
        $output = $this->imagePath ? null : $parser->regex($text);
        $engine = $output ? 'regex' : null;
        try {
            if (!$output && config('integrations.gemini_key')) {
                $engine = 'gemini';
                $image = $this->imagePath ? ['mime' => $this->mime, 'bytes' => Storage::disk('local')->get($this->imagePath)] : null;
                $output = $parser->gemini($text, $image);
            }
        } catch (\Throwable) {
            DB::table('ai_ingestion_logs')->where('id', $this->logId)->update(['parser' => $engine, 'error_message' => 'Dịch vụ phân tích chưa phản hồi.']);
            throw new \RuntimeException('Dịch vụ phân tích hóa đơn chưa phản hồi.');
        }
        DB::table('ai_ingestion_logs')->where('id', $this->logId)->update([
            'parser' => $engine, 'status' => $output ? 'processed' : 'needs_review',
            'extracted_json' => $output ? json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'error_message' => $output ? null : ($engine ? 'Kết quả thiếu trường bắt buộc.' : 'Regex chưa khớp hoặc chưa cấu hình Gemini.'),
        ]);
    }

    // Cập nhật nhật ký khi tác vụ không xử lý được.
    public function failed(?\Throwable $exception): void
    {
        DB::table('ai_ingestion_logs')->where('id', $this->logId)->where('status', 'pending')
            ->update(['status' => 'failed', 'error_message' => 'Xử lý thất bại sau các lần thử.']);
    }
}
