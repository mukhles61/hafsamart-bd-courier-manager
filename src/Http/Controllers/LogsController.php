<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\Steadfast;

class LogsController extends BaseController
{
    public function sms(Request $request)
    {
        $this->pageTitle('Courier SMS Logs');

        $query = CourierSmsLog::query()
            ->with(['template', 'order'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query
                    ->where('phone', 'like', "%{$search}%")
                    ->orWhere('status_key', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::logs.sms', [
            'logs' => $query->paginate(20)->withQueryString(),
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    public function courier(Request $request)
    {
        $this->pageTitle('Courier Status Logs');

        $query = Steadfast::query()
            ->with(['order.shippingAddress', 'order.billingAddress', 'order.user'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('stdf_delivery_status', $status);
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query
                    ->where('steadfast_consignment_id', 'like', "%{$search}%")
                    ->orWhere('tracking_code', 'like', "%{$search}%")
                    ->orWhere('error', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::logs.courier', [
            'parcels' => $query->paginate(20)->withQueryString(),
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }
}
