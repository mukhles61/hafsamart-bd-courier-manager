<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Enums\DiscountTargetEnum;
use Botble\Ecommerce\Enums\DiscountTypeEnum;
use Botble\Ecommerce\Enums\DiscountTypeOptionEnum;
use Botble\Ecommerce\Models\Discount;
use Illuminate\Support\Collection;

class BotbleCouponService
{
    public function coupons(?array $allowedIds = null): Collection
    {
        return Discount::query()
            ->where('type', DiscountTypeEnum::COUPON)
            ->when($allowedIds, fn ($query) => $query->whereIn('id', $allowedIds))
            ->orderBy('code')
            ->get();
    }

    public function find(int|string|null $id): ?Discount
    {
        return $id ? Discount::query()->where('type', DiscountTypeEnum::COUPON)->find($id) : null;
    }

    public function findByCode(?string $code): ?Discount
    {
        return $code ? Discount::query()->where('type', DiscountTypeEnum::COUPON)->where('code', trim($code))->first() : null;
    }

    public function discountText(?Discount $coupon): string
    {
        if (! $coupon) {
            return '';
        }

        return match ((string) $coupon->type_option) {
            DiscountTypeOptionEnum::PERCENTAGE => $this->bnNumber((float) $coupon->value) . '% ছাড়',
            DiscountTypeOptionEnum::SHIPPING => 'ফ্রি শিপিং',
            DiscountTypeOptionEnum::SAME_PRICE => format_price($coupon->value) . ' নির্দিষ্ট মূল্য',
            default => format_price($coupon->value) . ' ছাড়',
        };
    }

    public function minimumOrderAmount(?Discount $coupon): string
    {
        if (! $coupon || ! $coupon->min_order_price) {
            return 'প্রযোজ্য নয়';
        }

        return format_price($coupon->min_order_price);
    }

    public function applicability(?Discount $coupon): array
    {
        if (! $coupon) {
            return [
                'coupon_scope' => 'Botble coupon rules অনুযায়ী প্রযোজ্য',
                'applicable_products' => '',
                'applicable_categories' => '',
            ];
        }

        try {
            $target = (string) $coupon->target;
            $products = collect();
            $categories = collect();

            if (in_array($target, [DiscountTargetEnum::SPECIFIC_PRODUCT, DiscountTargetEnum::PRODUCT_VARIANT], true)) {
                $products = $coupon->products()->pluck('name');
            }

            if ($target === DiscountTargetEnum::PRODUCT_CATEGORIES) {
                $categories = $coupon->productCategories()->pluck('name');
            }

            $hasProducts = $products->isNotEmpty();
            $hasCategories = $categories->isNotEmpty();

            return [
                'coupon_scope' => match (true) {
                    $hasProducts && $hasCategories => 'নির্দিষ্ট পণ্য/ক্যাটাগরিতে',
                    $hasProducts => 'নির্দিষ্ট পণ্যে',
                    $hasCategories => 'নির্দিষ্ট ক্যাটাগরিতে',
                    default => 'সব পণ্যে',
                },
                'applicable_products' => $hasProducts ? $products->implode(', ') : '',
                'applicable_categories' => $hasCategories ? $categories->implode(', ') : '',
            ];
        } catch (\Throwable) {
            return [
                'coupon_scope' => 'Botble coupon rules অনুযায়ী প্রযোজ্য',
                'applicable_products' => '',
                'applicable_categories' => '',
            ];
        }
    }

protected function bnNumber(float|int|string $value): string
{
    if (is_numeric($value) && floor((float) $value) == (float) $value) {
        $value = (string) (int) $value;
    }

    return strtr((string) $value, [
        '0' => '০',
        '1' => '১',
        '2' => '২',
        '3' => '৩',
        '4' => '৪',
        '5' => '৫',
        '6' => '৬',
        '7' => '৭',
        '8' => '৮',
        '9' => '৯',
    ]);
}
}
