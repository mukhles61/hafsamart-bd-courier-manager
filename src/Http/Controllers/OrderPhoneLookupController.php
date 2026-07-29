<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Services\OrderPhoneLookupService;

/**
 * Admin-only. Backs the phone-search panel on the ecommerce order-create
 * page (see resources/views/admin/order-phone-lookup.blade.php, included
 * from that page). Internal tool -- staff are already authenticated with
 * full data access, so no OTP/verification, no rate limiting.
 */
class OrderPhoneLookupController extends BaseController
{
    public function search(Request $request, OrderPhoneLookupService $lookup): BaseHttpResponse
    {
        $phone = trim((string) $request->input('phone'));

        if ($phone === '') {
            return $this->httpResponse()->setData(['found' => false]);
        }

        $data = $lookup->forPhone($phone);

        return $this->httpResponse()->setData([
            'found' => (bool) $data,
            'result' => $data,
        ]);
    }
}
