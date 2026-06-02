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
        ]);

        $automation->saveSettings([
            'auto_payment_confirm_on_delivered_enabled' => $request->boolean('auto_payment_confirm_on_delivered_enabled'),
            'auto_payment_confirm_cod_only' => $request->boolean('auto_payment_confirm_cod_only', true),
        ] + $data);

        return back()->with('success_msg', 'Payment automation settings saved.');
    }
}
