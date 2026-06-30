<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderHistory;
use Botble\Ecommerce\Models\OrderProduct;
use Botble\Ecommerce\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OrderProductManagerController extends BaseController
{
    /**
     * Search published, non-variation products for adding to an order.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        $products = Product::query()
            ->where('status', 'published')
            // ec_products.parent_id defaults to 0 (never NULL); variations are flagged
            // by is_variation, so that is the correct way to exclude variation rows.
            ->where('is_variation', 0)
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($subQuery) use ($q): void {
                    $subQuery
                        ->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->limit(10)
            ->get(['id', 'name', 'price', 'sale_price', 'sku', 'quantity']);

        return response()->json(['data' => $products]);
    }

    /**
     * Add or remove a product from an order, then resync totals, shipment COD,
     * the courier parcel amount and the frozen invoice snapshot.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:add,remove',
            'product_id' => 'required_if:action,add|nullable|integer',
            'order_product_id' => 'required_if:action,remove|nullable|integer',
            'qty' => 'nullable|integer|min:1',
        ]);

        $order = Order::with(['products', 'shipment'])->findOrFail($id);

        // Block if cancelled.
        if ($order->status === 'canceled') {
            return response()->json([
                'error' => true,
                'message' => 'বাতিল অর্ডারে পণ্য পরিবর্তন করা যাবে না।',
            ], 422);
        }

        // Block if already handed to the courier.
        $steadfast = DB::table('steadfasts')->where('order_id', $id)->first();
        if ($steadfast && $steadfast->steadfast_is_sent) {
            return response()->json([
                'error' => true,
                'message' => 'কুরিয়ারে পাঠানো অর্ডারে পণ্য পরিবর্তন করা যাবে না।',
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $order): void {
                if ($request->action === 'add') {
                    $product = Product::findOrFail($request->product_id);
                    $qty = max(1, (int) ($request->qty ?? 1));
                    $price = $product->front_sale_price ?: $product->price;

                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'qty' => $qty,
                        'price' => $price,
                        'tax_amount' => 0,
                        // options is cast to json; pass an array (core does the same)
                        // so the SKU reads back correctly in the order products table.
                        'options' => ['sku' => $product->sku],
                        'product_type' => 'physical',
                    ]);

                    // Stock decrement.
                    if ($product->with_storehouse_management && $product->quantity >= $qty) {
                        $product->decrement('quantity', $qty);
                    }

                    $desc = "পণ্য যোগ করা হয়েছে: {$product->name} × {$qty} @ {$price} TK";
                } else {
                    $orderProduct = OrderProduct::where('order_id', $order->id)
                        ->findOrFail($request->order_product_id);

                    // Stock restore.
                    $product = Product::find($orderProduct->product_id);
                    if ($product && $product->with_storehouse_management) {
                        $product->increment('quantity', $orderProduct->qty);
                    }

                    $desc = "পণ্য সরানো হয়েছে: {$orderProduct->product_name} × {$orderProduct->qty}";
                    $orderProduct->delete();
                }

                // Recompute order totals. Tax is intentionally left untouched, matching
                // the discount adjustment contract (amount = sub_total + shipping - discount).
                $order->refresh();
                $newSubTotal = round($order->products->sum(fn ($p) => $p->price * $p->qty), 2);
                $newAmount = round($newSubTotal + $order->shipping_amount - $order->discount_amount, 2);
                if ($newAmount < 0) {
                    $newAmount = 0;
                }

                $order->sub_total = $newSubTotal;
                $order->amount = $newAmount;
                $order->save();

                // Sync shipment COD.
                if ($order->shipment && $order->shipment->id) {
                    $order->shipment->cod_amount = $newAmount;
                    $order->shipment->save();
                }

                // Sync steadfast parcel amount (only while not yet sent).
                if ($parcel = DB::table('steadfasts')->where('order_id', $order->id)->first()) {
                    if (! $parcel->steadfast_is_sent) {
                        DB::table('steadfasts')->where('order_id', $order->id)
                            ->update(['steadfast_amount' => $newAmount]);
                    }
                }

                // Resync the frozen invoice snapshot IN PLACE so its line items reflect
                // the add/remove. We deliberately do NOT delete + InvoiceHelper::store()
                // the invoice: that would mint a new invoice code on every edit and fire
                // INVOICE_PAYMENT_CREATED (PDF regen + re-sent customer email). Instead we
                // rebuild the items under the existing invoice, refresh totals, and drop
                // the cached PDF so a reprint reflects the new state.
                try {
                    $invoice = $order->invoice()->first();
                    if ($invoice) {
                        // Rebuild line items from the current order products.
                        $invoice->items()->delete();

                        foreach ($order->products as $orderProduct) {
                            $lineSubTotal = $orderProduct->price * $orderProduct->qty;

                            $invoice->items()->create([
                                'reference_id' => $orderProduct->product_id,
                                'reference_type' => Product::class,
                                'name' => $orderProduct->product_name,
                                'description' => null,
                                'image' => $orderProduct->product_image,
                                'qty' => $orderProduct->qty,
                                'price' => $orderProduct->price,
                                'sub_total' => $lineSubTotal,
                                'tax_amount' => $orderProduct->tax_amount,
                                'discount_amount' => 0,
                                'amount' => $lineSubTotal + $orderProduct->tax_amount,
                                'options' => array_merge(
                                    (array) $orderProduct->options,
                                    $orderProduct->product_options_implode
                                        ? ['product_options' => $orderProduct->product_options_implode]
                                        : [],
                                    $orderProduct->license_code
                                        ? ['license_code' => $orderProduct->license_code]
                                        : [],
                                ),
                            ]);
                        }

                        $invoice->sub_total = $newSubTotal;
                        $invoice->amount = $newAmount;
                        $invoice->save();

                        Storage::disk('local')->delete('ecommerce/invoices/invoice-' . $invoice->code . '.pdf');
                    }
                } catch (Throwable $e) {
                    Log::warning('Order product manager: invoice resync failed: ' . $e->getMessage());
                }

                // Log history (best-effort).
                OrderHistory::create([
                    'action' => 'order_product_changed',
                    'description' => $desc,
                    'order_id' => $order->id,
                    'user_id' => Auth::id() ?: 0,
                ]);
            });

            $order->refresh();

            return response()->json([
                'success' => true,
                'message' => 'অর্ডার আপডেট হয়েছে।',
                'data' => [
                    'sub_total' => $order->sub_total,
                    'amount' => $order->amount,
                    'products' => $order->products->map(fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->product_name,
                        'qty' => $p->qty,
                        'price' => $p->price,
                        'total' => $p->price * $p->qty,
                    ]),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Order product manager error: ' . $e->getMessage());

            return response()->json([
                'error' => true,
                'message' => 'কিছু একটা সমস্যা হয়েছে: ' . $e->getMessage(),
            ], 500);
        }
    }
}
