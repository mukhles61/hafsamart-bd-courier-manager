<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CourierWebhookLog;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\Webhooks\CourierWebhookProcessor;

class CourierWebhookController extends BaseController
{
    public function __construct(protected CourierWebhookProcessor $processor)
    {
    }

    public function steadfast(Request $request): JsonResponse
    {
        $config = $this->config();
        $payload = $request->json()->all() ?: $request->all();

        if (! (bool) ($config->steadfast_webhook_enabled ?? false)) {
            $this->saveDisabledLog('steadfast', $payload, 'SteadFast webhook is disabled.');

            return $this->success();
        }

        if (! $this->validOptionalSecret($request, (string) ($config->steadfast_webhook_secret ?? ''))) {
            $this->saveDisabledLog('steadfast', $payload, 'Invalid SteadFast webhook secret.');

            return $this->success();
        }

        try {
            $this->processor->processSteadFast($payload);
            $this->logWebhookActivity('steadfast', $payload, null);
        } catch (\Throwable $exception) {
            $this->saveDisabledLog('steadfast', $payload, $exception->getMessage());
        }

        return $this->success();
    }

    public function pathao(Request $request): JsonResponse
    {
        $config = $this->config();
        $payload = $request->json()->all() ?: $request->all();

        if (($payload['event'] ?? null) === 'webhook_integration') {
            return response()
                ->json([
                    'status' => 'accepted',
                    'message' => 'Webhook integration accepted.',
                ], 202)
                ->header(
                    'X-Pathao-Merchant-Webhook-Integration-Secret',
                    (string) ($config->pathao_webhook_integration_secret ?: $config->pathao_webhook_secret)
                );
        }

        if (! (bool) ($config->pathao_webhook_enabled ?? false)) {
            $this->saveDisabledLog('pathao', $payload, 'Pathao webhook is disabled.');

            return $this->success();
        }

        if (! $this->validPathaoSignature($request, (string) ($config->pathao_webhook_secret ?? ''))) {
            $this->saveDisabledLog('pathao', $payload, 'Invalid Pathao webhook signature.');

            return $this->success();
        }

        try {
            $this->processor->processPathao($payload);
            $this->logWebhookActivity('pathao', $payload, null);
        } catch (\Throwable $exception) {
            $this->saveDisabledLog('pathao', $payload, $exception->getMessage());
        }

        return $this->success();
    }

    public function redx(Request $request): JsonResponse
    {
        $config = $this->config();
        $payload = $request->json()->all() ?: $request->all();

        if (! (bool) ($config->redx_webhook_enabled ?? false)) {
            $this->saveDisabledLog('redx', $payload, 'RedX webhook is disabled.');

            return $this->success();
        }

        if (! $this->validRedxToken($request, (string) ($config->redx_webhook_token ?? ''))) {
            $this->saveDisabledLog('redx', $payload, 'Invalid RedX webhook token.');

            return $this->success();
        }

        try {
            $this->processor->processRedx($payload);
            $this->logWebhookActivity('redx', $payload, null);
        } catch (\Throwable $exception) {
            $this->saveDisabledLog('redx', $payload, $exception->getMessage());
        }

        return $this->success();
    }

    public function carrybee(Request $request): JsonResponse
    {
        $config = $this->config();
        $payload = $request->json()->all() ?: $request->all();
        $secret = (string) (($config->carrybee_webhook_secret ?? null) ?: env('CARRYBEE_WEBHOOK_SECRET', ''));

        if ($request->hasHeader('X-CB-Webhook-Integration-Header')) {
            if (! $this->validCarryBeeSecret($request, $secret)) {
                $this->saveDisabledLog('carrybee', $payload, 'Invalid CarryBee webhook verification secret.');

                return response()->json(['status' => 'unauthorized'], 403);
            }

            return response()
                ->json([
                    'status' => 'accepted',
                    'message' => 'CarryBee webhook integration accepted.',
                ], 202)
                ->header('X-CB-Webhook-Integration-Header', $secret);
        }

        if (! (bool) ($config->carrybee_webhook_enabled ?? false)) {
            $this->saveDisabledLog('carrybee', $payload, 'CarryBee webhook is disabled.');

            return $this->success();
        }

        if (! $this->validCarryBeeSecret($request, $secret)) {
            $this->saveDisabledLog('carrybee', $payload, 'Invalid CarryBee webhook secret.');

            return response()->json(['status' => 'unauthorized'], 403);
        }

        try {
            $this->processor->processCarryBee($payload);
            $this->logWebhookActivity('carrybee', $payload, null);
        } catch (\Throwable $exception) {
            $this->saveDisabledLog('carrybee', $payload, $exception->getMessage());
        }

        return $this->success();
    }

    protected function success(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Webhook received successfully.',
        ]);
    }

    protected function validOptionalSecret(Request $request, string $secret): bool
    {
        $secret = trim($secret);

        if ($secret === '') {
            return true;
        }

        $provided = $request->bearerToken()
            ?: $request->header('X-Courier-Webhook-Secret')
            ?: $request->header('X-SteadFast-Webhook-Secret')
            ?: $request->query('secret');

        return is_string($provided) && hash_equals($secret, $provided);
    }

    protected function validPathaoSignature(Request $request, string $secret): bool
    {
        $secret = trim($secret);

        if ($secret === '') {
            return true;
        }

        $signature = (string) $request->header('X-PATHAO-Signature', '');

        if ($signature === '') {
            return false;
        }

        if (hash_equals($secret, $signature)) {
            return true;
        }

        $hmac = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($hmac, $signature) || hash_equals('sha256=' . $hmac, $signature);
    }

    protected function validRedxToken(Request $request, string $token): bool
    {
        $token = trim($token);

        if ($token === '') {
            return true;
        }

        $provided = (string) $request->query('token', '');

        return $provided !== '' && hash_equals($token, $provided);
    }

    protected function validCarryBeeSecret(Request $request, string $secret): bool
    {
        $secret = trim($secret);

        if ($secret === '') {
            return false;
        }

        $provided = (string) $request->header('X-CB-Webhook-Integration-Header', '');

        return $provided !== '' && hash_equals($secret, $provided);
    }

    protected function saveDisabledLog(string $courier, array $payload, string $error): void
    {
        CourierWebhookLog::query()->create([
            'courier' => $courier,
            'event' => $payload['event'] ?? $payload['notification_type'] ?? $payload['status'] ?? null,
            'consignment_id' => $payload['consignment_id'] ?? $payload['tracking_id'] ?? $payload['tracking_number'] ?? null,
            'merchant_order_id' => $payload['invoice'] ?? $payload['merchant_order_id'] ?? $payload['invoice_number'] ?? null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'processed' => false,
            'error_message' => $error,
        ]);

        $this->logWebhookActivity($courier, $payload, $error);
    }

    protected function logWebhookActivity(string $courier, array $payload, ?string $error): void
    {
        app(CourierActivityLogger::class)->log('webhook_received', 'webhooks', [
            'courier' => $courier,
            'tracking_code' => $payload['consignment_id'] ?? $payload['tracking_id'] ?? $payload['tracking_number'] ?? null,
            'order_code' => $payload['invoice'] ?? $payload['merchant_order_id'] ?? $payload['invoice_number'] ?? null,
        ], [
            'courier' => $courier,
            'event' => $payload['event'] ?? $payload['notification_type'] ?? $payload['status'] ?? null,
            'status' => $payload['status'] ?? $payload['delivery_status'] ?? null,
            'tracking' => $payload['consignment_id'] ?? $payload['tracking_id'] ?? $payload['tracking_number'] ?? null,
            'processed' => $error === null,
            'error' => $error,
        ]);
    }

    protected function config(): SteadfastsConfig
    {
        return SteadfastsConfig::query()->first() ?: new SteadfastsConfig();
    }
}
