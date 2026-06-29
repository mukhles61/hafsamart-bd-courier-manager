<?php

namespace Khairulkabir\Steadfast\Support;

class PrintAddressFormatter
{
    // The $city / $state arguments are still accepted (callers pass them
    // positionally) but intentionally NOT printed: for these orders they hold the
    // shipping-zone label (e.g. "Inside Dhaka" / "ঢাকার ভেতরে"), not a real
    // location, and the buyer already knows their zone — so they are excluded
    // from the courier invoice address.
    public static function fromAddressParts(
        mixed $address,
        mixed $city = null,
        mixed $state = null,
        mixed $zipCode = null
    ): string {
        return self::inline([$address, $zipCode]);
    }

    public static function lineParts(
        mixed $address,
        mixed $city = null,
        mixed $state = null,
        mixed $zipCode = null
    ): array {
        return self::lines([
            $address,
            $zipCode,
        ]);
    }

    public static function lines(array $lines): array
    {
        return array_values(array_filter(array_map(
            static fn ($line): string => self::cleanLine($line),
            $lines
        ), static fn (string $line): bool => $line !== ''));
    }

    public static function inline(array|string|null $address): string
    {
        $line = is_array($address)
            ? implode(', ', self::lines($address))
            : self::cleanLine($address);

        return self::cleanLine($line);
    }

    public static function cleanLine(mixed $line): string
    {
        $line = trim((string) $line);

        if ($line === '') {
            return '';
        }

        $line = preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' ', $line));
        $line = preg_replace('/\s*,\s*/u', ', ', $line);
        $line = trim((string) $line, " \t\n\r\0\x0B,");

        if ($line === '') {
            return '';
        }

        $parts = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            explode(',', $line)
        ), static fn (string $part): bool => $part !== ''));

        return trim(implode(', ', $parts), " \t\n\r\0\x0B,");
    }
}
