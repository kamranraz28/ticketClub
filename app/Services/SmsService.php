<?php

namespace App\Services;

use App\Models\SystemConfig;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Outbound SMS through REVE SMS's HTTP gateway.
 *
 * Credentials and sender ID are editable in Admin → Settings → SMS; values
 * saved there win over the .env defaults so the provider can be rotated
 * without a deploy.
 */
class SmsService
{
    public function send(string $phone, string $message): void
    {
        $driver = (string) SystemConfig::getValue('sms.sms_driver', 'revesms');

        if ($driver === 'log') {
            Log::info('SMS (log driver)', ['to' => $phone, 'message' => $message]);

            return;
        }

        if ($driver !== 'revesms') {
            throw new RuntimeException("Unsupported SMS driver [{$driver}]. Choose REVE SMS in Settings → SMS.");
        }

        $apiKey = $this->setting('sms.revesms_api_key', 'services.revesms.api_key');
        $secret = $this->setting('sms.revesms_secret_key', 'services.revesms.secret_key');
        $sender = $this->setting('sms.revesms_sender_id', 'services.revesms.sender_id');
        $url = $this->setting('sms.revesms_url', 'services.revesms.url');

        if (blank($apiKey) || blank($secret)) {
            throw new RuntimeException('SMS API key/secret are not configured.');
        }

        if (blank($sender)) {
            throw new RuntimeException('SMS sender ID (callerID) is not configured. Set it in Settings → SMS.');
        }

        $to = $this->international($phone);

        $response = Http::timeout(15)
            ->acceptJson()
            ->get($url, [
                'apikey' => $apiKey,
                'secretkey' => $secret,
                'callerID' => $sender,
                'toUser' => $to,
                'messageContent' => $message,
            ]);

        if (! $response->successful()) {
            Log::error('REVE SMS request failed', [
                'to' => $to,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('SMS gateway returned HTTP '.$response->status().'.');
        }

        Log::info('SMS sent', ['to' => $to, 'response' => mb_substr($response->body(), 0, 200)]);
    }

    /**
     * A stored setting wins; otherwise fall back to config()/.env.
     */
    private function setting(string $settingKey, string $configKey): ?string
    {
        $value = SystemConfig::getValue($settingKey);

        return filled($value) ? (string) $value : config($configKey);
    }

    /**
     * REVE expects the international form without a plus: 8801712345678.
     */
    private function international(string $phone): string
    {
        $local = PhoneNumber::normalize($phone);

        if ($local === null) {
            throw new RuntimeException('A valid phone number is required for SMS delivery.');
        }

        return str_starts_with($local, '0')
            ? PhoneNumber::COUNTRY_CODE.substr($local, 1)
            : $local;
    }
}
