<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;

class CouponReportController extends BaseController
{
    public function index()
    {
        $this->pageTitle('Coupon Reports');

        $totalPrinted = BuyerCouponAssignment::query()->whereNotNull('printed_at')->count();
        $totalUsed = BuyerCouponAssignment::query()->where('assignment_used_count', '>', 0)->count();
        $mostUsed = BuyerCouponAssignment::query()
            ->selectRaw('coupon_code, SUM(assignment_used_count) as total_used')
            ->groupBy('coupon_code')
            ->orderByDesc('total_used')
            ->first();

        return view('plugins/steadfast::coupons.reports', [
            'cards' => [
                'Total Printed Coupons' => $totalPrinted,
                'Total Used Coupons' => $totalUsed,
                'Active Coupons' => BuyerCouponAssignment::query()->where('status', 'active')->count(),
                'Expired Coupons' => BuyerCouponAssignment::query()->where('status', 'expired')->count(),
                'Cancelled Coupons' => BuyerCouponAssignment::query()->where('status', 'cancelled')->count(),
                'Conversion Rate' => $totalPrinted > 0 ? round($totalUsed / $totalPrinted * 100, 2) . '%' : '0%',
                'Most Used Coupon' => $mostUsed ? $mostUsed->coupon_code . ' (' . (int) $mostUsed->total_used . ')' : '-',
                'Bulk Assigned Count' => BuyerCouponAssignment::query()->whereIn('print_context', ['bulk_invoice', 'bulk_label'])->count(),
            ],
        ]);
    }
}
