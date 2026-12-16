<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\Money;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generates standard EMVCo / NBC Bakong KHQR strings (with CRC-16/CCITT-FALSE),
 * renders crisp SVG QR codes, and verifies settlement against the Bakong Open API.
 */
class BakongKhqrService
{
    public function isLiveConfigured(): bool
    {
        return filled(config('services.bakong.token'))
            && filled(config('services.bakong.account_id'));
    }

    public function isSandboxAvailable(): bool
    {
        return ! $this->isLiveConfigured()
            && (bool) config('services.bakong.sandbox', true)
            && ! app()->isProduction();
    }

    /**
     * Build a dynamic EMVCo / Bakong KHQR payload and its MD5 lookup hash.
     *
     * @return array{payload: string, md5: string, currency: string, display_amount: string}
     */
    public function buildDynamicPayload(float $amountCents, string $billReference, ?string $currency = null): array
    {
        $currency = strtoupper($currency ?: (string) config('services.bakong.currency', 'USD'));
        $isKhr = $currency === 'KHR';

        $accountId = (string) (config('services.bakong.account_id') ?: 'campusdining@aclb');
        $merchantId = config('services.bakong.merchant_id');
        $acquiringBank = config('services.bakong.acquiring_bank');
        $merchantName = substr(preg_replace('/[^A-Za-z0-9 \-]/', '', (string) config('services.bakong.merchant_name', 'Campus Dining')) ?: 'Campus Dining', 0, 25);
        $merchantCity = substr(preg_replace('/[^A-Za-z0-9 \-]/', '', (string) config('services.bakong.merchant_city', 'Phnom Penh')) ?: 'Phnom Penh', 0, 15);

        if ($isKhr) {
            $rate = (int) config('services.bakong.khr_rate', 4100);
            $khrValue = (int) max(100, round(Money::toMajorUnits($amountCents) * $rate));
            $formattedAmount = (string) $khrValue;
            $currencyNumeric = '116';
            $displayAmount = number_format($khrValue).' ៛';
        } else {
            $formattedAmount = number_format(Money::toMajorUnits($amountCents), 2, '.', '');
            $currencyNumeric = '840';
            $displayAmount = '$'.$formattedAmount;
        }

        // Tag 29 (Individual) or Tag 30 (Merchant) Bakong Account Information
        if (filled($merchantId) && filled($acquiringBank)) {
            $accountInfo = $this->tlv('30',
                $this->tlv('00', $accountId)
                .$this->tlv('01', (string) $merchantId)
                .$this->tlv('02', (string) $acquiringBank)
            );
        } else {
            $accountInfo = $this->tlv('29', $this->tlv('00', $accountId));
        }

        $additionalData = $this->tlv('62',
            $this->tlv('01', substr($billReference, 0, 25))
            .$this->tlv('03', 'Campus Cafeteria')
        );

        $nowMs = (string) ((int) floor(microtime(true) * 1000));
        $expiresMinutes = max(2, (int) config('services.bakong.expires_minutes', 10));
        $expMs = (string) ((int) floor((microtime(true) + ($expiresMinutes * 60)) * 1000));
        $timestampTag = $this->tlv('99', $this->tlv('00', $nowMs).$this->tlv('01', $expMs));

        $body = $this->tlv('00', '01') // Payload Format Indicator
            .$this->tlv('01', '12')     // Dynamic QR
            .$accountInfo
            .$this->tlv('52', '5812')   // Eating Places & Restaurants
            .$this->tlv('53', $currencyNumeric)
            .$this->tlv('54', $formattedAmount)
            .$this->tlv('58', 'KH')
            .$this->tlv('59', $merchantName)
            .$this->tlv('60', $merchantCity)
            .$additionalData
            .$timestampTag
            .'6304';

        $payload = $body.$this->crc16CcittFalse($body);

        return [
            'payload' => $payload,
            'md5' => md5($payload),
            'currency' => $currency,
            'display_amount' => $displayAmount,
        ];
    }

    /**
     * Render the KHQR string as a clean inline SVG QR graphic.
     */
    public function renderSvg(string $payload, int $size = 248): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($payload);
    }

    /**
     * Poll the National Bank of Cambodia Bakong Open API by KHQR MD5 hash.
     *
     * @return array{status: 'paid'|'pending'|'unconfigured'|'error', bank_hash?: string|null, payer_account?: string|null, message?: string}
     */
    public function checkTransaction(Payment $payment): array
    {
        if (! $this->isLiveConfigured()) {
            return [
                'status' => 'unconfigured',
                'message' => 'Bakong Open API token is not configured in .env.',
            ];
        }

        if (! $payment->khqr_md5) {
            return ['status' => 'error', 'message' => 'Missing KHQR MD5 reference.'];
        }

        $baseUrl = rtrim((string) config('services.bakong.api_url', 'https://api-bakong.nbc.gov.kh'), '/');

        try {
            $response = Http::timeout(8)
                ->withToken((string) config('services.bakong.token'))
                ->acceptJson()
                ->post("{$baseUrl}/v1/check_transaction_by_md5", [
                    'md5' => $payment->khqr_md5,
                ]);

            if (! $response->successful()) {
                return [
                    'status' => 'error',
                    'message' => 'Bakong gateway returned HTTP '.$response->status(),
                ];
            }

            $json = $response->json();
            $responseCode = (int) ($json['responseCode'] ?? -1);
            $data = is_array($json['data'] ?? null) ? $json['data'] : null;

            if ($responseCode !== 0 || ! $data) {
                return ['status' => 'pending'];
            }

            // Guard against amount / currency tampering
            $paidCurrency = strtoupper((string) ($data['currency'] ?? $payment->currency));
            $paidAmount = (float) ($data['amount'] ?? 0);
            $expectedAmount = $payment->currency === 'KHR'
                ? round(Money::toMajorUnits($payment->amount) * (int) config('services.bakong.khr_rate', 4100))
                : round(Money::toMajorUnits($payment->amount), 2);

            if ($paidCurrency !== strtoupper($payment->currency) || abs($paidAmount - $expectedAmount) > 0.02) {
                Log::warning('Bakong KHQR amount or currency mismatch', [
                    'payment_id' => $payment->id,
                    'expected' => "{$expectedAmount} {$payment->currency}",
                    'received' => "{$paidAmount} {$paidCurrency}",
                ]);

                return [
                    'status' => 'error',
                    'message' => 'Received payment amount does not match bill total.',
                ];
            }

            return [
                'status' => 'paid',
                'bank_hash' => (string) ($data['hash'] ?? $data['externalRef'] ?? ('BAKONG-'.$payment->khqr_md5)),
                'payer_account' => (string) ($data['fromAccountId'] ?? 'Bakong Payer'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Bakong KHQR verification request failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'message' => 'Unable to reach Bakong API right now.',
            ];
        }
    }

    private function tlv(string $tag, string $value): string
    {
        return $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private function crc16CcittFalse(string $input): string
    {
        $crc = 0xFFFF;
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($input[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
