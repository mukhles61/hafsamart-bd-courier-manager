<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Models\Discount;
use Botble\Ecommerce\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;
use Khairulkabir\Steadfast\Support\OrderContact;

class BuyerCouponAssignmentService
{
    public function __construct(
        protected BuyerCouponPhoneNormalizer $phoneNormalizer,
        protected BotbleCouponService $coupons,
        protected CouponLogService $logs
    ) {
    }

    public function activeForOrder(Order $order): ?BuyerCouponAssignment
    {
        return BuyerCouponAssignment::query()
            ->where('order_id', $order->id)
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->latest('id')
            ->first();
    }

    public function findPrintableAssignment(Order $order, ?int $assignmentId = null): ?BuyerCouponAssignment
    {
        $query = BuyerCouponAssignment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', ['active', 'used']);

        if ($assignmentId) {
            $query->where('id', $assignmentId);
        }

        return $query->latest('id')->first();
    }

    public function assignForOrder(Order $order, array $data, string $context, string $duplicateRule = 'use_existing'): array
    {
        $existing = $this->activeForOrder($order);

        if ($existing) {
            if ($duplicateRule === 'skip') {
                $this->logs->log('skipped_duplicate', $this->logData($existing, 'Skipped duplicate buyer coupon assignment.', $context));

                return ['status' => 'skipped_duplicate', 'assignment' => null, 'message' => 'Existing active coupon assignment found.'];
            }

            if ($duplicateRule === 'use_existing') {
                $existing->forceFill([
                    'printed_at' => now(),
                    'printed_by' => auth()->id(),
                ])->save();

                $this->logs->log('coupon_reprinted', $this->logData($existing, 'Existing buyer coupon reused for print.', $context));

                return ['status' => 'reused', 'assignment' => $existing, 'message' => 'Existing coupon assignment reused.'];
            }

            $existing->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => 'reassigned from print modal',
            ])->save();

            $this->logs->log('coupon_reassigned', $this->logData($existing, 'Existing buyer coupon cancelled for reassignment.', $context));
        }

        $phone = $this->phoneNormalizer->normalize(OrderContact::phone($order));

        if (! $phone) {
            $this->logs->log('skipped_invalid_phone', [
                'order_id' => $order->id,
                'customer_phone' => OrderContact::phone($order),
                'message' => 'Skipped buyer coupon assignment because customer phone is missing or invalid.',
                'context' => $context,
            ]);

            return ['status' => 'invalid_phone', 'assignment' => null, 'message' => 'Customer phone is missing or invalid.'];
        }

        $coupon = $this->coupons->find(Arr::get($data, 'botble_coupon_id'));

        if (! $coupon) {
            return ['status' => 'failed', 'assignment' => null, 'message' => 'Selected Botble coupon was not found.'];
        }

        $usageLimit = $this->usageLimit($data);
        $validityDays = max(1, (int) Arr::get($data, 'validity_days', 30));
        $now = Carbon::now();

        $assignment = BuyerCouponAssignment::query()->create([
            'order_id' => $order->id,
            'customer_id' => $order->user_id,
            'customer_name' => OrderContact::name($order),
            'customer_phone' => OrderContact::phone($order),
            'normalized_customer_phone' => $phone,
            'botble_coupon_id' => $coupon->id,
            'coupon_code' => $coupon->code,
            'assignment_usage_limit' => $usageLimit,
            'assignment_used_count' => 0,
            'valid_from' => $now,
            'valid_until' => $now->copy()->addDays($validityDays),
            'status' => 'active',
            'print_context' => $context,
            'printed_at' => $now,
            'printed_by' => auth()->id(),
        ]);

        $this->logs->log('coupon_assigned', $this->logData($assignment, 'Buyer coupon assigned.', $context));

        return ['status' => $existing ? 'reassigned' : 'assigned', 'assignment' => $assignment, 'message' => 'Buyer coupon assigned.'];
    }

    public function assignBulk(iterable $orders, array $data, string $context, string $duplicateRule): array
    {
        $summary = [
            'total' => 0,
            'assigned' => 0,
            'reused' => 0,
            'skipped_duplicate' => 0,
            'reassigned' => 0,
            'invalid_phone' => 0,
            'failed' => 0,
            'printed' => 0,
            'assignments' => [],
            'messages' => [],
        ];

        foreach ($orders as $order) {
            $summary['total']++;
            $result = $this->assignForOrder($order, $data, $context, $duplicateRule);
            $status = $result['status'];
            $summary[$status] = ($summary[$status] ?? 0) + 1;

            if ($result['assignment']) {
                $summary['assignments'][$order->id] = $result['assignment']->id;
            }

            if ($result['message']) {
                $summary['messages'][] = '#' . ($order->code ?: $order->id) . ': ' . $result['message'];
            }
        }

        $summary['printed'] = $summary['total'];

        $this->logs->log('bulk_coupons_assigned', [
            'message' => sprintf(
                'Bulk buyer coupon print processed. Assigned: %d, reused: %d, skipped duplicate: %d, reassigned: %d, invalid phone: %d, failed: %d.',
                $summary['assigned'],
                $summary['reused'],
                $summary['skipped_duplicate'],
                $summary['reassigned'],
                $summary['invalid_phone'],
                $summary['failed']
            ),
            'context' => $context,
        ]);

        return $summary;
    }

    public function cancel(BuyerCouponAssignment $assignment, string $reason = 'cancelled by admin'): void
    {
        $assignment->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => auth()->id(),
            'cancel_reason' => $reason,
        ])->save();

        $this->logs->log('coupon_cancelled', $this->logData($assignment, $reason, $assignment->print_context));
    }

    public function markExpired(BuyerCouponAssignment $assignment): void
    {
        $assignment->forceFill(['status' => 'expired'])->save();
        $this->logs->log('coupon_expired', $this->logData($assignment, 'Buyer coupon marked expired.', $assignment->print_context));
    }

    public function recordUsage(Order $order): void
    {
        if (! $order->coupon_code) {
            return;
        }

        $phone = $this->phoneNormalizer->normalize(OrderContact::phone($order));

        if (! $phone) {
            return;
        }

        $assignment = BuyerCouponAssignment::query()
            ->where('normalized_customer_phone', $phone)
            ->where('coupon_code', $order->coupon_code)
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->oldest('valid_until')
            ->first();

        if (! $assignment) {
            return;
        }

        $usedCount = $assignment->assignment_used_count + 1;
        $assignment->forceFill([
            'assignment_used_count' => $usedCount,
            'used_at' => now(),
            'used_order_id' => $order->id,
            'status' => $usedCount >= $assignment->assignment_usage_limit ? 'used' : 'active',
        ])->save();

        $this->logs->log('coupon_used', $this->logData($assignment, 'Buyer coupon used after successful order.', 'checkout'));
    }

    public function usageLimit(array $data): int
    {
        $usageType = (string) Arr::get($data, 'usage_type', '1');

        return max(1, $usageType === 'custom' ? (int) Arr::get($data, 'custom_usage_limit', 1) : (int) $usageType);
    }

    protected function logData(BuyerCouponAssignment $assignment, string $message, ?string $context): array
    {
        return [
            'order_id' => $assignment->order_id,
            'coupon_code' => $assignment->coupon_code,
            'customer_phone' => $assignment->customer_phone,
            'normalized_customer_phone' => $assignment->normalized_customer_phone,
            'message' => $message,
            'context' => $context,
        ];
    }
}
