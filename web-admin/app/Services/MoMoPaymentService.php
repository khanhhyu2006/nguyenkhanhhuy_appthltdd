<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Tích hợp cổng thanh toán MoMo Payment Gateway API v2 (captureWallet, query & callback signature).
 */
class MoMoPaymentService
{
    /**
     * Khởi tạo giao dịch thanh toán MoMo với số tiền khóa cứng từ hóa đơn.
     *
     * @param  array<string, mixed>  $extraPayload
     * @return array<string, mixed>
     */
    public function createPayment(
        int $invoiceId,
        int $amount,
        string $orderInfo,
        string $orderId,
        string $requestId,
        array $extraPayload = [],
    ): array {
        $partnerCode = (string) config('services.momo.partner_code');
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');
        $redirectUrl = (string) config('services.momo.redirect_url');
        $ipnUrl = (string) config('services.momo.ipn_url');
        $endpoint = (string) config('services.momo.create_endpoint');

        $requestType = 'captureWallet';
        $extraData = base64_encode(json_encode($extraPayload ?: ['invoice_id' => $invoiceId], JSON_THROW_ON_ERROR));

        $rawHash = implode('&', [
            'accessKey='.$accessKey,
            'amount='.$amount,
            'extraData='.$extraData,
            'ipnUrl='.$ipnUrl,
            'orderId='.$orderId,
            'orderInfo='.$orderInfo,
            'partnerCode='.$partnerCode,
            'redirectUrl='.$redirectUrl,
            'requestId='.$requestId,
            'requestType='.$requestType,
        ]);

        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $payload = [
            'partnerCode' => $partnerCode,
            'partnerName' => 'Nhà Trọ',
            'storeId' => 'NhaTroApp',
            'requestId' => $requestId,
            'amount' => $amount,
            'orderId' => $orderId,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'lang' => 'vi',
            'extraData' => $extraData,
            'requestType' => $requestType,
            'signature' => $signature,
        ];

        $response = Http::timeout(12)
            ->withOptions($this->httpOptions())
            ->acceptJson()
            ->post($endpoint, $payload);

        $json = $response->json();
        if (! is_array($json)) {
            return [
                'result_code' => -1,
                'message' => 'Không nhận được phản hồi hợp lệ từ cổng thanh toán MoMo.',
                'order_id' => $orderId,
                'request_id' => $requestId,
                'amount' => $amount,
                'order_info' => $orderInfo,
                'pay_url' => null,
                'deeplink' => null,
                'qr_code_url' => null,
                'short_link' => null,
            ];
        }

        return [
            'result_code' => (int) ($json['resultCode'] ?? -1),
            'message' => (string) ($json['message'] ?? ''),
            'order_id' => (string) ($json['orderId'] ?? $orderId),
            'request_id' => (string) ($json['requestId'] ?? $requestId),
            'amount' => (int) ($json['amount'] ?? $amount),
            'order_info' => $orderInfo,
            'pay_url' => $json['payUrl'] ?? null,
            'deeplink' => $json['deeplink'] ?? null,
            'qr_code_url' => $json['qrCodeUrl'] ?? null,
            'short_link' => $json['shortLink'] ?? null,
        ];
    }

    /**
     * Truy vấn trạng thái giao dịch từ MoMo Payment Gateway v2.
     *
     * @return array<string, mixed>
     */
    public function queryPayment(string $orderId, string $requestId): array
    {
        $partnerCode = (string) config('services.momo.partner_code');
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');
        $endpoint = (string) config('services.momo.query_endpoint');

        $rawHash = implode('&', [
            'accessKey='.$accessKey,
            'orderId='.$orderId,
            'partnerCode='.$partnerCode,
            'requestId='.$requestId,
        ]);

        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $response = Http::timeout(12)
            ->withOptions($this->httpOptions())
            ->acceptJson()
            ->post($endpoint, [
                'partnerCode' => $partnerCode,
                'requestId' => $requestId,
                'orderId' => $orderId,
                'requestType' => 'transactionStatus',
                'lang' => 'vi',
                'signature' => $signature,
            ]);

        $json = $response->json();
        if (! is_array($json)) {
            return [
                'result_code' => -1,
                'message' => 'Không truy vấn được trạng thái giao dịch MoMo.',
                'trans_id' => null,
                'amount' => 0,
                'order_id' => $orderId,
            ];
        }

        return [
            'result_code' => (int) ($json['resultCode'] ?? -1),
            'message' => (string) ($json['message'] ?? ''),
            'trans_id' => isset($json['transId']) ? (string) $json['transId'] : null,
            'amount' => (int) ($json['amount'] ?? 0),
            'order_id' => (string) ($json['orderId'] ?? $orderId),
        ];
    }

    /**
     * Xác thực chữ ký HMAC-SHA256 từ MoMo IPN hoặc Redirect Callback.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallbackSignature(array $payload): bool
    {
        $provided = (string) ($payload['signature'] ?? '');
        if ($provided === '') {
            return false;
        }

        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');

        $rawHash = implode('&', [
            'accessKey='.$accessKey,
            'amount='.($payload['amount'] ?? ''),
            'extraData='.($payload['extraData'] ?? ''),
            'message='.($payload['message'] ?? ''),
            'orderId='.($payload['orderId'] ?? ''),
            'orderInfo='.($payload['orderInfo'] ?? ''),
            'orderType='.($payload['orderType'] ?? ''),
            'partnerCode='.($payload['partnerCode'] ?? ''),
            'payType='.($payload['payType'] ?? ''),
            'requestId='.($payload['requestId'] ?? ''),
            'responseTime='.($payload['responseTime'] ?? ''),
            'resultCode='.($payload['resultCode'] ?? ''),
            'transId='.($payload['transId'] ?? ''),
        ]);

        $expected = hash_hmac('sha256', $rawHash, $secretKey);

        return hash_equals($expected, $provided);
    }

    /**
     * Chuẩn bị tùy chọn SSL CA bundle khi chạy trên Windows để gọi test-payment.momo.vn.
     *
     * @return array<string, mixed>
     */
    private function httpOptions(): array
    {
        $caBundle = config('services.momo.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            return ['verify' => $caBundle];
        }

        return [];
    }
}
