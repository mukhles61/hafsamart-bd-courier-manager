<?php

namespace Khairulkabir\Steadfast\Support;

class CourierDisplay
{
    public static function code(?string $courier): ?string
    {
        $code = strtolower(trim((string) $courier));
        $code = str_replace([' ', '-'], '_', $code);

        return match ($code) {
            'steadfast', 'steedfast', 'stead_fast' => 'steadfast',
            'pathao' => 'pathao',
            'redx', 'red_x' => 'redx',
            'ecourier', 'e_courier' => 'ecourier',
            'carrybee', 'carry_bee' => 'carrybee',
            default => $code !== '' ? $code : null,
        };
    }

    public static function name(?string $courier): string
    {
        return match (self::code($courier)) {
            'steadfast' => 'SteadFast',
            'pathao' => 'Pathao',
            'redx' => 'RedX',
            'ecourier' => 'eCourier (disabled)',
            'carrybee' => 'CarryBee',
            default => filled($courier) ? ucfirst((string) $courier) : 'Courier',
        };
    }

    public static function logoUrl(?string $courier): ?string
    {
        $code = self::code($courier);

        if (! $code) {
            return null;
        }

        $path = dirname(__DIR__, 2) . "/resources/images/couriers/{$code}.png";

        return is_file($path) ? route('steadfast.couriers.logo', ['driver' => $code]) : null;
    }
}
