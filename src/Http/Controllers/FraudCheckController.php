<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\Fraud\BdcourierFraudService;
use Khairulkabir\Steadfast\Support\BdcourierResponseNormalizer;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class FraudCheckController extends BaseController
{
    public function index()
    {
        $this->pageTitle('Fraud Check');

        return view('plugins/steadfast::fraud.index', [
            'config' => $this->config(),
            'lastUsageResult' => session('bdcm_fraud_usage_result'),
            'lastTestResult' => session('bdcm_fraud_test_result'),
            'testPhone' => session('bdcm_fraud_test_phone'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bdcourier_API' => ['nullable', 'boolean'],
            'bdcourier_auth' => ['nullable', 'string', 'max:500'],
        ]);

        $config = $this->config();
        $oldData = $config->getAttributes();
        $config->fill([
            'bdcourier_API' => (bool) ($data['bdcourier_API'] ?? false),
            'bdcourier_auth' => trim((string) ($data['bdcourier_auth'] ?? '')),
        ]);
        $config->save();

        $logger = app(CourierActivityLogger::class);
        $logger->log('update_fraud_settings', 'fraud', $config, $logger->changedFields($oldData, $config->fresh()->getAttributes()));

        return redirect()->route('steadfast.fraud.index')->with('success_msg', 'Fraud check settings saved successfully.');
    }

    public function test(Request $request, BdcourierFraudService $fraudService)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $config = $this->config();

        if (! $config->bdcourier_API || ! $config->bdcourier_auth) {
            return redirect()->route('steadfast.fraud.index')->withErrors('Enable bdcourier API and add the auth token first.');
        }

        $phone = PhoneNumber::normalize($data['phone']);
        $result = $fraudService->checkPhone($phone, $config->bdcourier_auth);

        if (($result['ok'] ?? false) && is_array($result['data'] ?? null)) {
            $result['normalized'] = app(BdcourierResponseNormalizer::class)->normalize($result['data']);
        }

        app(CourierActivityLogger::class)->log('fraud_check', 'fraud', null, [
            'phone' => $phone,
            'status' => ($result['ok'] ?? false) ? 'success' : 'failed',
            'summary' => $result['normalized']['summary'] ?? null,
        ]);

        return redirect()
            ->route('steadfast.fraud.index')
            ->with('bdcm_fraud_test_phone', $phone)
            ->with('bdcm_fraud_test_result', $result);
    }

    public function usage(BdcourierFraudService $fraudService)
    {
        $config = $this->config();

        if (! $config->bdcourier_API || ! $config->bdcourier_auth) {
            return redirect()->route('steadfast.fraud.index')->withErrors('Enable bdcourier API and add the auth token first.');
        }

        return redirect()
            ->route('steadfast.fraud.index')
            ->with('bdcm_fraud_usage_result', $fraudService->checkUsage($config->bdcourier_auth));
    }

    private function config(): SteadfastsConfig
    {
        return SteadfastsConfig::query()->first() ?: new SteadfastsConfig();
    }
}
