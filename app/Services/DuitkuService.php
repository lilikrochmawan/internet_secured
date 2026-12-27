<?php

namespace App\Services;

use App\Models\Pgate;
use Illuminate\Support\Facades\Http;

class DuitkuService
{
    public function isSandbox(Pgate $pgate): bool
    {
        return ($pgate->duitku_mode ?? 'sandbox') !== 'live';
    }

    public function getBaseUrl(bool $isSandbox): string
    {
        return $isSandbox
            ? 'https://sandbox.duitku.com/webapi/api/merchant'
            : 'https://passport.duitku.com/webapi/api/merchant';
    }

    /**
     * Map payment_method UI ('qris', 'va', 'retail') ke kode channel Duitku sesuai pengaturan.
     */
    public function mapPaymentMethod(Pgate $pgate, string $feeType, string $selectedMethod): string
    {
        if ($feeType !== 'payment_method') {
            return '';
        }

        if ($selectedMethod === 'qris') {
            return trim((string) ($pgate->duitku_qris_method ?: 'SP'));
        }
        if ($selectedMethod === 'va') {
            return trim((string) ($pgate->duitku_va_method ?: 'BC'));
        }
        if ($selectedMethod === 'retail') {
            return trim((string) ($pgate->duitku_retail_method ?: 'FT'));
        }

        return '';
    }

    /**
     * Buat transaksi / invoice Duitku V2 Inquiry.
     */
    public function createTransaction(Pgate $pgate, array $params): array
    {
        $merchantCode = trim((string) $pgate->duitku_merchant_code);
        $apiKey = trim((string) $pgate->duitku_api_key);

        if ($merchantCode === '' || $apiKey === '') {
            return [
                'success' => false,
                'message' => 'Kredensial Duitku (Merchant Code / API Key) belum dikonfigurasi.',
            ];
        }

        $merchantOrderId = (string) $params['merchantOrderId'];
        $paymentAmount = (int) $params['paymentAmount'];
        $signature = md5($merchantCode . $merchantOrderId . $paymentAmount . $apiKey);

        $payload = [
            'merchantCode' => $merchantCode,
            'paymentAmount' => $paymentAmount,
            'paymentMethod' => (string) ($params['paymentMethod'] ?? ''),
            'merchantOrderId' => $merchantOrderId,
            'productDetails' => (string) ($params['productDetails'] ?? 'Pembayaran Layanan Internet'),
            'additionalParam' => (string) ($params['additionalParam'] ?? ''),
            'merchantUserInfo' => (string) ($params['merchantUserInfo'] ?? ''),
            'customerVaName' => (string) ($params['customerVaName'] ?? 'Pelanggan'),
            'email' => (string) ($params['email'] ?? 'pelanggan@example.com'),
            'phoneNumber' => (string) ($params['phoneNumber'] ?? ''),
            'callbackUrl' => (string) $params['callbackUrl'],
            'returnUrl' => (string) $params['returnUrl'],
            'signature' => $signature,
            'expiryPeriod' => (int) ($params['expiryPeriod'] ?? 60),
        ];

        if (!empty($params['itemDetails'])) {
            $payload['itemDetails'] = $params['itemDetails'];
        }
        if (!empty($params['customerDetail'])) {
            $payload['customerDetail'] = $params['customerDetail'];
        }

        $url = $this->getBaseUrl($this->isSandbox($pgate)) . '/v2/inquiry';

        $response = Http::timeout(20)
            ->withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])
            ->post($url, $payload);

        $data = $response->json() ?? [];
        if (!$response->successful() || empty($data['paymentUrl'])) {
            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $data['Message'] ?? $data['statusMessage'] ?? 'Gagal membuat transaksi Duitku.',
                'response' => $data,
            ];
        }

        return [
            'success' => true,
            'paymentUrl' => $data['paymentUrl'],
            'reference' => $data['reference'] ?? null,
            'statusCode' => $data['statusCode'] ?? null,
            'statusMessage' => $data['statusMessage'] ?? null,
            'response' => $data,
        ];
    }

    /**
     * Cek status transaksi ke Duitku API.
     */
    public function checkTransactionStatus(Pgate $pgate, string $merchantOrderId): array
    {
        $merchantCode = trim((string) $pgate->duitku_merchant_code);
        $apiKey = trim((string) $pgate->duitku_api_key);

        if ($merchantCode === '' || $apiKey === '') {
            return [
                'success' => false,
                'message' => 'Kredensial Duitku belum dikonfigurasi.',
            ];
        }

        $signature = md5($merchantCode . $merchantOrderId . $apiKey);
        $url = $this->getBaseUrl($this->isSandbox($pgate)) . '/transactionStatus';

        $response = Http::timeout(15)
            ->withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])
            ->post($url, [
                'merchantCode' => $merchantCode,
                'merchantOrderId' => $merchantOrderId,
                'signature' => $signature,
            ]);

        $data = $response->json() ?? [];
        if (!$response->successful()) {
            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $data['statusMessage'] ?? $data['Message'] ?? 'Gagal mengecek status transaksi Duitku.',
                'response' => $data,
            ];
        }

        return [
            'success' => true,
            'statusCode' => (string) ($data['statusCode'] ?? ''),
            'statusMessage' => (string) ($data['statusMessage'] ?? ''),
            'amount' => $data['amount'] ?? null,
            'reference' => $data['reference'] ?? null,
            'response' => $data,
        ];
    }

    /**
     * Validasi signature callback Duitku: MD5(merchantCode + amount + merchantOrderId + apiKey)
     */
    public function verifyCallbackSignature(
        Pgate $pgate,
        string $merchantCode,
        string $amount,
        string $merchantOrderId,
        string $signature
    ): bool {
        $apiKey = trim((string) $pgate->duitku_api_key);
        if ($apiKey === '' || $signature === '') {
            return false;
        }
        $expected = md5($merchantCode . $amount . $merchantOrderId . $apiKey);
        return hash_equals(strtolower($expected), strtolower($signature));
    }
}
