<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

class BuyerCouponPhoneNormalizer
{
    public function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }

        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }
}
