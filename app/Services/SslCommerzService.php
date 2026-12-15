<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SSLCommerz gateway client.
 *
 * Two calls matter:
 *  1. createPayment() opens a hosted checkout and returns its GatewayPageURL.
 *  2. validatePayment() is the authoritative check after the customer comes
 *     back (or after an IPN). Never trust the callback alone.
 */
class SslCommerzService
{
    protected string $storeId;

    protected string $storePassword;

    protected string $apiUrl;

    protected string $validationUrl;

    protected string $currency;

    protected string $prefix;

    protected ?string $ipnUrl;

    protected int $timeout;

    protected int $connectTimeout;

    public function __construct()
    {
        $this->storeId = (string) config('sslcommerz.store_id');
        $this->storePassword = (string) config('sslcommerz.store_password');
        $this->apiUrl = (string) config('sslcommerz.api_url');
        $this->validationUrl = (string) config('sslcommerz.validation_url');
        $this->currency = (string) config('sslcommerz.currency', 'BDT');
        $this->prefix = (string) config('sslcommerz.prefix', 'TC');
        $this->ipnUrl = config('sslcommerz.ipn_url') ?: null;
        $this->timeout = (int) config('sslcommerz.timeout', 30);
        $this->connectTimeout = (int) config('sslcommerz.connect_timeout', 10);
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function isConfigured(): bool
    {
        return $this->storeId !== '' && $this->storePassword !== '';
    }

    /**
     * Where SSLCommerz should send the server-to-server notification.
     */
    public function ipnUrl(): string
    {
        return $this->ipnUrl ?: route('payment.ipn');
    }

    /**
     * Create a checkout session. Returns ['checkout_url', 'tran_id',
     * 'sessionkey', 'status'] on success, or null when the gateway refuses.
     */
    public function createPayment(array $payment): ?array
    {
        if (! $this->isConfigured()) {
            Log::error('SSLCommerz is not configured: missing store id/password.');

            return null;
        }

        $payload = array_merge([
            'store_id' => $this->storeId,
            'store_passwd' => $this->storePassword,
            'currency' => $this->currency,
        ], $payment);

        $attempts = 2;

        while ($attempts-- > 0) {
            try {
                $response = Http::asForm()
                    ->acceptJson()
                    ->timeout($this->timeout)
                    ->connectTimeout($this->connectTimeout)
                    ->post($this->apiUrl, $payload);

                $data = $response->json();
                $data = is_array($data) ? $data : [];

                $checkout = $data['GatewayPageURL'] ?? $data['redirectGatewayURL'] ?? null;
                $status = strtoupper((string) ($data['status'] ?? ''));

                if ($response->successful() && ($status === '' || $status === 'SUCCESS') && ! empty($checkout)) {
                    return [
                        'checkout_url' => $checkout,
                        'tran_id' => $data['tran_id'] ?? ($payment['tran_id'] ?? null),
                        'sessionkey' => $data['sessionkey'] ?? null,
                        'status' => $data['status'] ?? null,
                    ];
                }

                Log::error('SSLCommerz create session failed', [
                    'http_status' => $response->status(),
                    'status' => $data['status'] ?? null,
                    'reason' => $data['failedreason'] ?? null,
                    'body' => substr((string) $response->body(), 0, 300),
                ]);
            } catch (\Throwable $e) {
                Log::error('SSLCommerz create session exception', ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    /**
     * Validate a completed transaction by its val_id. This is the only
     * trustworthy confirmation that the money was actually taken.
     */
    public function validatePayment(string $valId): ?array
    {
        if (! $this->isConfigured() || trim($valId) === '') {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)
                ->get($this->validationUrl, [
                    'val_id' => $valId,
                    'store_id' => $this->storeId,
                    'store_passwd' => $this->storePassword,
                    'format' => 'json',
                    'v' => 1,
                ]);

            if (! $response->successful()) {
                Log::error('SSLCommerz validation failed', [
                    'val_id' => $valId,
                    'http_status' => $response->status(),
                    'body' => substr((string) $response->body(), 0, 300),
                ]);

                return null;
            }

            $data = $response->json();

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            Log::error('SSLCommerz validation exception', [
                'val_id' => $valId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public static function isValid(?array $validation): bool
    {
        if (! is_array($validation)) {
            return false;
        }

        $status = strtoupper((string) ($validation['status'] ?? ''));

        return in_array($status, ['VALID', 'VALIDATED'], true);
    }
}
