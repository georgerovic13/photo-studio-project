<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TextBeeSmsService
{
    /**
     * Send an SMS message via TextBee gateway and record an SMS log.
     */
    public function send(?string $phone, string $message, ?Booking $booking = null, ?string $event = null): bool
    {
        $apiKey = trim((string) config('services.textbee.api_key'));
        $deviceId = trim((string) config('services.textbee.device_id'));
        $baseUrl = rtrim((string) config('services.textbee.base_url', 'https://api.textbee.dev/api/v1'), '/');
        $recipient = $this->normalizePhone($phone);

        if ($apiKey === '' || $deviceId === '' || $recipient === null) {
            $missing = [];
            if ($apiKey === '') {
                $missing[] = 'API key';
            }
            if ($deviceId === '') {
                $missing[] = 'Device ID';
            }
            if ($recipient === null) {
                $missing[] = 'valid recipient phone';
            }
            $reason = 'Missing '.implode(', ', $missing).'.';

            Log::info('TextBee SMS skipped due to missing configuration or recipient phone.', [
                'has_api_key' => $apiKey !== '',
                'has_device_id' => $deviceId !== '',
                'has_recipient' => $recipient !== null,
            ]);

            $this->recordLog($booking, $recipient ?? $phone, $event, $message, 'failed', null, $reason);

            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
            ])->timeout(10)->post("{$baseUrl}/gateway/devices/{$deviceId}/send-sms", [
                'recipients' => [$recipient],
                'message' => $message,
            ]);

            if ($response->failed()) {
                Log::warning('TextBee SMS request failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                $this->recordLog(
                    $booking,
                    $recipient,
                    $event,
                    $message,
                    'failed',
                    $response->status(),
                    $response->body() ?: 'HTTP '.$response->status()
                );

                return false;
            }

            $this->recordLog($booking, $recipient, $event, $message, 'sent', $response->status(), null);

            return true;
        } catch (Throwable $exception) {
            report($exception);
            $this->recordLog($booking, $recipient, $event, $message, 'failed', null, $exception->getMessage());

            return false;
        }
    }

    /**
     * Normalize local Philippine numbers (09XXXXXXXXX) and international numbers to E.164.
     */
    public function normalizePhone(?string $phone): ?string
    {
        $cleaned = preg_replace('/[^\d+]/', '', (string) $phone);

        if ($cleaned === null || $cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '+')) {
            return strlen($cleaned) >= 10 ? $cleaned : null;
        }

        if (str_starts_with($cleaned, '09') && strlen($cleaned) === 11) {
            return '+63'.substr($cleaned, 1);
        }

        if (str_starts_with($cleaned, '63') && strlen($cleaned) >= 11) {
            return '+'.$cleaned;
        }

        return strlen($cleaned) >= 10 ? '+'.$cleaned : null;
    }

    private function recordLog(
        ?Booking $booking,
        ?string $recipient,
        ?string $event,
        string $message,
        string $status,
        ?int $responseStatus,
        ?string $errorMessage,
    ): void {
        try {
            SmsLog::create([
                'booking_id' => $booking?->id,
                'recipient' => $recipient ? mb_substr($recipient, 0, 40) : null,
                'event' => $event ? mb_substr($event, 0, 40) : null,
                'message' => $message,
                'status' => $status,
                'response_status' => $responseStatus,
                'error_message' => $errorMessage,
                'sent_at' => $status === 'sent' ? now() : null,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
