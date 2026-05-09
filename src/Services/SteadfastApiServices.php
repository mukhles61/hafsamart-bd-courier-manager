<?php

namespace Khairulkabir\Steadfast\Services;

use Illuminate\Support\Facades\Http;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;

class SteadfastApiServices
{
    protected $baseUrl;
    protected $apiKey;
    protected $secretKey;
    protected $enable_disable;
    public $notes;

    public function __construct()
    {
        $config = SteadfastsConfig::firstOrNew(); // Assuming you have one record for configuration

        $this->baseUrl = "https://portal.packzy.com/api/v1";
        $this->apiKey = $config->api_key;
        $this->secretKey = $config->secret_key;
        $this->enable_disable = $config->enable_disable;
        $this->notes = $config->notes;
    }

    // Make sure all requests are made without verifying SSL certificates
    protected function makeRequest($method, $url, $data = [])
    {
        if (!$this->enable_disable) {
            return [
                'status' => 0,
                'ok' => false,
                'message' => 'Please enable the API from settings',
            ];
        }

        if (!$this->apiKey) {
            return [
                'status' => 0,
                'ok' => false,
                'message' => 'Please enter apiKey in settings',
            ];
        }

        if (!$this->secretKey) {
            return [
                'status' => 0,
                'ok' => false,
                'message' => 'Please enter secretKey in settings',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Api-Key' => $this->apiKey,
                'Secret-Key' => $this->secretKey,
                'Content-Type' => 'application/json',
            ])
                ->withoutVerifying()
                ->{$method}($this->baseUrl . $url, $data);
        } catch (\Throwable $e) {
            return [
                'status' => 0,
                'ok' => false,
                'message' => 'Steadfast request failed: ' . $e->getMessage(),
                'raw_body' => null,
                'data' => null,
            ];
        }

        $decoded = $response->json();
        $rawBody = trim((string) $response->body());
        $status = $response->status();

        if (is_array($decoded)) {
            $decoded['status'] = $decoded['status'] ?? $status;
            $decoded['ok'] = $response->successful();
            $decoded['raw_body'] = $rawBody;
            $decoded['data'] = $decoded['data'] ?? null;
            $decoded['message'] = $decoded['message'] ?? $response->reason() ?? 'Steadfast request completed.';

            return $decoded;
        }

        return [
            'status' => $status,
            'ok' => $response->successful(),
            'message' => $rawBody !== '' ? $rawBody : ($response->reason() ?: 'Steadfast returned an empty or invalid response.'),
            'raw_body' => $rawBody !== '' ? $rawBody : null,
            'data' => null,
        ];
    }
    public function placeOrder($data)
    {
        return $this->makeRequest('post', '/create_order', $data);
    }
    public function bulkCreateOrders($data)
    {
        return $this->makeRequest('post', '/create_order/bulk-order', ['data' => json_encode($data)]);
    }
    public function checkDeliveryStatusByConsignmentId($id)
    {
        return $this->makeRequest('get', '/status_by_cid/' . $id);
    }

    public function checkDeliveryStatusByInvoiceId($id)
    {
        return $this->makeRequest('get', '/status_by_invoice/' . $id);
    }
    public function checkDeliveryStatusByTrackingCode($id)
    {
        return $this->makeRequest('get', '/status_by_trackingcode/' . $id);
    }
    public function getCurrentBalance()
    {
        return $this->makeRequest('get', '/get_balance');
    }

}
