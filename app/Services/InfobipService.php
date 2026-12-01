<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InfobipService
{
    protected ?string $apiKey;
    protected ?string $baseUrl;
    protected ?string $sender;
    protected string $whatsappTemplate;

    public function __construct()
    {
        $this->apiKey = config('services.infobip.api_key');
        $this->baseUrl = rtrim((string) config('services.infobip.base_url', 'https://api.infobip.com'), '/');
        $this->sender = config('services.infobip.sender');
        $this->whatsappTemplate = (string) config('services.infobip.whatsapp_template', 'test_whatsapp_template_en');
    }

    public function sendSms(string $to, string $message): array
    {
        $response = Http::timeout(10)
            ->withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($this->baseUrl . '/sms/2/text/advanced', [
                'messages' => [
                    [
                        'from' => $this->sender,
                        'destinations' => [
                            ['to' => $to],
                        ],
                        'text' => $message,
                    ],
                ],
            ]);

        return $response->json() ?? [];
    }

    public function sendWhatsAppLoginCode(string $phoneWithCountryCode, string $code): bool
    {
        if (empty($this->apiKey) || empty($this->sender)) {
            Log::error('Infobip credentials are not configured.');
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'App ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($this->baseUrl . '/whatsapp/1/message/template', [
                    'messages' => [
                        [
                            'from' => $this->sender,
                            'to' => $phoneWithCountryCode,
                            'messageId' => uniqid('wa_', true),
                            'content' => [
                                'templateName' => $this->whatsappTemplate,
                                'templateData' => [
                                    'body' => [
                                        'placeholders' => ["This is your code: {$code}"],
                                    ],
                                ],
                                'language' => 'en',
                            ],
                        ],
                    ],
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Infobip WhatsApp request failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
