<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloudApi
{
    /**
     * Send an approved WhatsApp authentication template using Meta Cloud API.
     * The configured template must be an approved Authentication template with
     * a Copy code OTP button and a single body code parameter.
     */
    public function sendAuthenticationCode(string $phone, string $code): void
    {
        if (! config('services.whatsapp.cloud_api_enabled')) {
            throw new RuntimeException('WhatsApp Cloud API is disabled.');
        }

        $version = trim((string) config('services.whatsapp.graph_version'));
        $phoneNumberId = trim((string) config('services.whatsapp.phone_number_id'));
        $accessToken = trim((string) config('services.whatsapp.access_token'));
        $templateName = trim((string) config('services.whatsapp.auth_template'));
        $language = trim((string) config('services.whatsapp.auth_template_language'));

        if (
            ! preg_match('/^v\d+\.\d+$/', $version) ||
            $phoneNumberId === '' ||
            $accessToken === '' ||
            $templateName === '' ||
            $language === ''
        ) {
            throw new RuntimeException('WhatsApp Cloud API configuration is incomplete.');
        }

        if (! preg_match('/^\+[1-9]\d{7,14}$/', $phone) || ! preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('Invalid WhatsApp authentication recipient or code.');
        }

        $endpoint = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";

        $response = Http::acceptJson()
            ->withToken($accessToken)
            ->timeout(15)
            ->post($endpoint, [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => ltrim($phone, '+'),
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => $language],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $code],
                            ],
                        ],
                        [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => '0',
                            'parameters' => [
                                ['type' => 'text', 'text' => $code],
                            ],
                        ],
                    ],
                ],
            ]);

        if (! $response->successful() || ! is_string($response->json('messages.0.id'))) {
            throw new RuntimeException('Meta did not accept the WhatsApp authentication message.');
        }
    }
}
