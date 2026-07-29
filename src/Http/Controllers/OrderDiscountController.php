<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Throwable;

class OrderDiscountController extends BaseController
{
    public function adjust(Request $request, int $id): JsonResponse
    {
        // Backward-compat: legacy callers send `discount_type` (amount|free_shipping).
        // Normalise to the new `action_type` vocabulary before validating.
        $actionType = (string) $request->input('action_type');

        if ($actionType === '') {
            $legacy = (string) $request->input('discount_type');
            $actionType = $legacy === 'amount' ? 'discount_amount' : $legacy;
        }

        $request->merge(['action_type' => $actionType]);

        $request->validate([
            'action_type' => ['required', 'in:discount_amount,free_shipping,shipping_change,combined'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::query()->findOrFail($id);

        $parcel = Steadfast::query()->where('order_id', $order->id)->first();

        // Rule 2: block when the parcel is already handed to a courier.
        if ($parcel && $parcel->steadfast_is_sent) {
            return response()->json([
                'success' => false,
                'message' => 'এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে, ডিসকাউন্ট পরিবর্তন করা যাবে না।',
            ], 422);
        }

        $subTotal = round((float) $order->sub_total, 2);
        $oldShipping = round((float) $order->shipping_amount, 2);
        $oldDiscount = round((float) $order->discount_amount, 2);
        $oldAmount = round((float) $order->amount, 2);

        // Resolve the new discount + shipping from the requested action. Each branch
        // keeps the untouched value at its current amount so a single field can change.
        switch ($actionType) {
            case 'free_shipping':
                $newDiscount = $oldDiscount;
                $newShipping = 0.0;
                break;

            case 'shipping_change':
                $newDiscount = $oldDiscount;
                $newShipping = round((float) $request->input('shipping_amount', 0), 2);
                break;

            case 'combined':
                $newDiscount = round((float) $request->input('discount_amount', 0), 2);
                $newShipping = round((float) $request->input('shipping_amount', 0), 2);
                break;

            case 'discount_amount':
            default:
                $newDiscount = round((float) $request->input('discount_amount', 0), 2);
                $newShipping = $oldShipping;
                break;
        }

        // Rule 9: cap discount at sub_total + shipping_amount, never error.
        $maxDiscount = round($subTotal + $newShipping, 2);

        if ($newDiscount > $maxDiscount) {
            $newDiscount = $maxDiscount;
        }

        if ($newDiscount < 0) {
            $newDiscount = 0.0;
        }

        // Rule 3: ALWAYS recompute amount = sub_total + shipping_amount - discount_amount.
        $newAmount = round($subTotal + $newShipping - $newDiscount, 2);

        if ($newAmount < 0) {
            $newAmount = 0.0;
        }

        // Rule 4: never touch coupon_code; tax_amount is left untouched on purpose.
        $order->shipping_amount = $newShipping;
        $order->discount_amount = $newDiscount;
        $order->amount = $newAmount;
        $order->save();

        // Keep the frozen Botble invoice snapshot in sync so the printed invoice
        // reflects the new totals (in-place update preserves code + line items).
        $this->syncInvoiceSnapshot($order);

        // Rule 5: sync shipment COD (only for COD orders), then the steadfast amount.
        $shipment = $order->shipment;

        if ($shipment && $shipment->id && (float) $shipment->cod_amount > 0) {
            $shipment->cod_amount = $newAmount;
            $shipment->save();
        }

        if ($parcel) {
            $parcel->steadfast_amount = $newAmount;
            $parcel->save();
        }

        // Rule 6: best-effort logging, wrapped in try/catch.
        $history = $this->recordHistory($order, [
            'action_type' => $actionType,
            'shipping_amount' => ['old' => $oldShipping, 'new' => $newShipping],
            'discount_amount' => ['old' => $oldDiscount, 'new' => $newDiscount],
            'amount' => ['old' => $oldAmount, 'new' => $newAmount],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ডিসকাউন্ট সফলভাবে আপডেট হয়েছে।',
            'data' => [
                'discount_amount' => $newDiscount,
                'shipping_amount' => $newShipping,
                'amount' => $newAmount,
                'adjusted_by' => $history ? (optional($history->user)->name ?: 'System') : null,
                'adjusted_at' => $history?->created_at?->format('d M Y, h:i A'),
            ],
        ]);
    }

    /**
     * Refresh the order's frozen invoice snapshot in place so a print reflects the
     * adjusted discount/shipping/total. We deliberately do NOT delete + re-create
     * (that would re-fire INVOICE_PAYMENT_CREATED, mint a new invoice code, and could
     * create an invoice for an order that never had one). Best-effort: never blocks.
     */
    protected function syncInvoiceSnapshot(Order $order): void
    {
        try {
            $invoice = $order->invoice()->first();

            if (! $invoice) {
                return;
            }

            $invoice->update([
                'discount_amount' => $order->discount_amount,
                'shipping_amount' => $order->shipping_amount,
                'amount' => $order->amount,
            ]);

            // Drop the cached PDF so it is regenerated from the updated snapshot.
            Storage::disk('local')->delete('ecommerce/invoices/invoice-' . $invoice->code . '.pdf');
        } catch (Throwable $exception) {
            // Invoice sync is best-effort; never block the adjustment on it.
        }
    }

    protected function recordHistory(Order $order, array $changes): ?OrderHistory
    {
        $history = null;

        try {
            // Raw insert, not OrderHistory::create() -- ec_order_histories.action
            // casts through Botble\Base\Supports\Enum (OrderHistoryActionEnum),
            // a legacy non-strict enum that silently discards any value not in
            // its predefined constant list instead of throwing. 'discount_adjusted'
            // isn't one of them, so ->create() has always silently stored an
            // empty action string here (verified directly: assigning it produces
            // an enum with value=null, which serializes to ''). The DB column
            // itself is a plain varchar(120) with no such restriction -- a raw
            // insert stores the literal string correctly and is fully queryable
            // by subsequent ->where('action', 'discount_adjusted') calls, since
            // that comparison happens at the SQL level and never touches the
            // PHP-side cast.
            $historyId = DB::table('ec_order_histories')->insertGetId([
                'action' => 'discount_adjusted',
                'description' => sprintf(
                    'ডিসকাউন্ট আপডেট: শিপিং %s → %s, ডিসকাউন্ট %s → %s, মোট %s → %s।',
                    number_format($changes['shipping_amount']['old'], 2),
                    number_format($changes['shipping_amount']['new'], 2),
                    number_format($changes['discount_amount']['old'], 2),
                    number_format($changes['discount_amount']['new'], 2),
                    number_format($changes['amount']['old'], 2),
                    number_format($changes['amount']['new'], 2)
                ),
                'order_id' => $order->getKey(),
                'user_id' => Auth::id() ?: 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $history = OrderHistory::query()->with('user')->find($historyId);
        } catch (Throwable $exception) {
            // Order history is best-effort; never block the adjustment on it.
        }

        try {
            app(CourierActivityLogger::class)->log('order_discount_adjusted', 'orders', $order, [
                'old_value' => [
                    'shipping_amount' => $changes['shipping_amount']['old'],
                    'discount_amount' => $changes['discount_amount']['old'],
                    'amount' => $changes['amount']['old'],
                ],
                'new_value' => [
                    'shipping_amount' => $changes['shipping_amount']['new'],
                    'discount_amount' => $changes['discount_amount']['new'],
                    'amount' => $changes['amount']['new'],
                ],
                'action_type' => $changes['action_type'],
            ]);
        } catch (Throwable $exception) {
            // Activity log is best-effort.
        }

        return $history;
    }
}
