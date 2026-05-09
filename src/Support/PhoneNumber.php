<?php

namespace Khairulkabir\Steadfast\Support;

class PhoneNumber
{
    public static function normalize(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $phone = preg_replace('/[\s\-\(\)]+/', '', $phone);

        if (preg_match('/^(?:\+?880|880|0)?(1[3-9]\d{8})$/', $phone, $matches)) {
            return '0' . $matches[1];
        }

        return $phone;
    }
}
