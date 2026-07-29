<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponAssignmentService;

class BuyerCouponController extends BaseController
{
    public function index(Request $request)
    {
        $this->pageTitle('Buyer Coupons');

        $assignments = BuyerCouponAssignment::query()
            ->with('order', 'printedBy')
            ->when($request->filled('coupon_code'), fn ($query) => $query->where('coupon_code', 'like', '%' . $request->input('coupon_code') . '%'))
            ->when($request->filled('customer_phone'), fn ($query) => $query->where('customer_phone', 'like', '%' . $request->input('customer_phone') . '%'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('print_context'), fn ($query) => $query->where('print_context', $request->input('print_context')))
            ->when($request->filled('order_id'), fn ($query) => $query->where('order_id', $request->input('order_id')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('plugins/steadfast::coupons.buyer-coupons', compact('assignments'));
    }

    public function show(BuyerCouponAssignment $assignment)
    {
        $this->pageTitle('Buyer Coupon #' . $assignment->id);

        return view('plugins/steadfast::coupons.buyer-coupon-show', compact('assignment'));
    }

    public function cancel(BuyerCouponAssignment $assignment, BuyerCouponAssignmentService $service)
    {
        abort_unless(auth()->user()?->hasPermission('steadfast.coupons.cancel'), 403);

        $service->cancel($assignment);

        return back()->with('success_msg', 'Buyer coupon cancelled.');
    }

    public function expire(BuyerCouponAssignment $assignment, BuyerCouponAssignmentService $service)
    {
        $service->markExpired($assignment);

        return back()->with('success_msg', 'Buyer coupon marked expired.');
    }

    public function bulkAction(Request $request, BuyerCouponAssignmentService $service)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:cancel,expire'],
        ]);

        BuyerCouponAssignment::query()
            ->whereIn('id', $data['ids'])
            ->get()
            ->each(fn (BuyerCouponAssignment $assignment) => $data['action'] === 'cancel' ? $service->cancel($assignment) : $service->markExpired($assignment));

        return back()->with('success_msg', 'Bulk action completed.');
    }
}
