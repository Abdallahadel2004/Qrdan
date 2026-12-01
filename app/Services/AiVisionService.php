<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiVisionService
{
    protected string $endpoint;
    protected int $timeout;

    public function __construct()
    {
        $this->endpoint = (string) config('services.ai.endpoint', 'http://fastapi:3658/api/v1/analyze');
        $this->timeout = (int) config('services.ai.timeout', 15);
    }

    public function analyzeBase64(string $imageBase64): array
    {
        $cleanBase64 = preg_replace('#^data:image/\w+;base64,#i', '', $imageBase64);

        return $this->sendRequest([
            'image_base64' => $cleanBase64,
        ]);
    }

    public function analyzeUrl(string $imageUrl): array
    {
        return $this->sendRequest([
            'image_url' => $imageUrl,
        ]);
    }

    protected function sendRequest(array $payload): array
    {
        try {
            $response = Http::timeout($this->timeout)->post($this->endpoint, $payload);
        } catch (\Throwable $e) {
            Log::error('AI inference service unreachable', ['error' => $e->getMessage()]);
            throw new RuntimeException('AI inference service is unavailable.');
        }

        if (!$response->successful()) {
            Log::error('AI inference service returned error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('AI inference service failed with status ' . $response->status());
        }

        $data = $response->json();
        if (!is_array($data) || isset($data['error'])) {
            Log::error('AI inference service returned invalid payload', ['payload' => $data]);
            throw new RuntimeException($data['error'] ?? 'Invalid response from AI service.');
        }

        return $data;
    }
}
