<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CouponLog;

class CouponLogController extends BaseController
{
    public function index(Request $request)
    {
        $this->pageTitle('Coupon Logs');

        $logs = CouponLog::query()
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->input('action')))
            ->when($request->filled('coupon_code'), fn ($query) => $query->where('coupon_code', 'like', '%' . $request->input('coupon_code') . '%'))
            ->when($request->filled('customer_phone'), fn ($query) => $query->where('customer_phone', 'like', '%' . $request->input('customer_phone') . '%'))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('plugins/steadfast::coupons.logs', compact('logs'));
    }
}
