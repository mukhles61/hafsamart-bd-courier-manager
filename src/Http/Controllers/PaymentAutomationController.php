<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Facades\PageTitle;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Services\PaymentAutomationService;

class PaymentAutomationController extends BaseController
{
    public function index(PaymentAutomationService $automation)
    {
        PageTitle::setTitle('Payment Automation');

        return view('plugins/steadfast::payment-automation.index', [
            'config' => $automation->settings(),
        ]);
    }

    public function update(Request $request, PaymentAutomationService $automation)
    {
        $data = $request->validate([
            'auto_payment_confirm_on_delivered_enabled' => ['nullable', 'boolean'],
            'auto_payment_confirm_cod_only' => ['nullable', 'boolean'],
            'auto_shipment_on_delivered' => ['nullable', 'boolean'],
            'custom_cancel_reasons' => ['nullable', 'string', 'max:5000'],
        ]);

        $automation->saveSettings([
            'auto_payment_confirm_on_delivered_enabled' => $request->boolean('auto_payment_confirm_on_delivered_enabled'),
            'auto_payment_confirm_cod_only' => $request->boolean('auto_payment_confirm_cod_only', true),
            'auto_shipment_on_delivered' => $request->boolean('auto_shipment_on_delivered'),
            'custom_cancel_reasons' => (string) $request->input('custom_cancel_reasons', ''),
        ] + $data);

        return back()->with('success_msg', 'Payment automation settings saved.');
    }
}
