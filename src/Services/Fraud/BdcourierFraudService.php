<?php

namespace Khairulkabir\Steadfast\Services\Fraud;

use Illuminate\Support\Facades\Http;

class BdcourierFraudService
{
    private const BASE_URL = 'https://api.bdcourier.com';

    public function checkPhone(string $phone, string $authKey): array
    {
        try {
            $response = Http::withToken($authKey)
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post(self::BASE_URL . '/courier-check', [
                    'phone' => $phone,
                ]);

            return $this->formatResponse($response->status(), $response->json(), $response->body(), $response->successful());
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'status' => null,
                'message' => $exception->getMessage(),
                'data' => null,
            ];
        }
    }

    public function checkUsage(string $authKey): array
    {
        $paths = [
            'my-plan',
            'profile',
            'account',
            'usage',
            'balance',
            'merchant/profile',
        ];

        foreach ($paths as $path) {
            try {
                $response = Http::withToken($authKey)
                    ->acceptJson()
                    ->timeout(12)
                    ->get(self::BASE_URL . '/' . $path);

                if ($response->successful()) {
                    $result = $this->formatResponse($response->status(), $response->json(), $response->body(), true);
                    $result['endpoint'] = $path;

                    return $result;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return [
            'ok' => false,
            'status' => null,
            'endpoint' => null,
            'message' => 'Plan or usage endpoint was not available for this API token. Fraud check can still work if courier-check is active.',
            'data' => null,
        ];
    }

    private function formatResponse(?int $status, mixed $json, string $body, bool $ok): array
    {
        $message = null;

        if (is_array($json)) {
            $message = $json['message'] ?? $json['error'] ?? null;
        }

        return [
            'ok' => $ok,
            'status' => $status,
            'message' => $message ?: ($ok ? 'Request completed successfully.' : 'Request failed.'),
            'data' => is_array($json) ? $json : ['raw' => mb_substr($body, 0, 800)],
        ];
    }
}
