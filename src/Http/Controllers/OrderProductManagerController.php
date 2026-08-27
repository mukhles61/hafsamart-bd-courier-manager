<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Events\ProductQuantityUpdatedEvent;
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
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Throwable;

class OrderProductManagerController extends BaseController
{
    /**
     * Search published, top-level products for adding to an order. Variation
     * rows themselves are never listed (they are picked through the parent, see
     * variations() below); a parent that HAS variations comes back flagged
     * is_variable = true so the panel opens the attribute picker instead of
     * adding it straight away.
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
            ->select(['id', 'name', 'price', 'sale_price', 'sku', 'quantity'])
            ->withCount('variations')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => $products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'sku' => $product->sku,
                'quantity' => $product->quantity,
                'is_variable' => $product->variations_count > 0,
            ])->values(),
        ]);
    }

    /**
     * List the sellable variations of a variable parent product, each with its
     * resolved child product_id, attribute label (e.g. "(Size: XL, Color: Red)"
     * -- same string core uses on the order line), price and stock. Mirrors what
     * Botble's own <create-order> Vue component shows for a variable product;
     * that component is a compiled SFC, so the pattern is reused here rather
     * than the component itself.
     */
    public function variations(Product $product): JsonResponse
    {
        $variations = $product->variations()
            ->with(['product.variationProductAttributes'])
            ->get()
            ->map(function ($variation) {
                $child = $variation->product;

                if (! $child || ! $child->id) {
                    return null;
                }

                return [
                    'product_id' => $child->id,
                    'label' => (string) $child->variation_attributes,
                    'sku' => $child->sku,
                    'price' => $child->front_sale_price ?: $child->price,
                    'stock' => $child->with_storehouse_management ? (int) $child->quantity : null,
                    'in_stock' => ! $child->isOutOfStock(),
                    'is_default' => (bool) $variation->is_default,
                ];
            })
            ->filter()
            ->values();

        return response()->json(['data' => $variations]);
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
            // The chosen variation's own (child) product id, when the picked
            // product is variable. Absent for simple products.
            'variation_id' => 'nullable|integer',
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

        // Block if already handed to the courier -- UNLESS the current user
        // holds the override permission AND the request explicitly carries
        // override_lock=1 (only ever sent by product-manager.blade.php after
        // its own JS confirm() dialog was accepted). Both conditions are
        // required so simply having the permission never silently bypasses
        // the guard without the explicit per-edit confirmation the spec asks
        // for -- a user could otherwise script around the confirm() dialog
        // by hitting this endpoint directly, but they still can't do it
        // without holding the permission in the first place.
        $steadfast = DB::table('steadfasts')->where('order_id', $id)->first();
        $isLocked = (bool) ($steadfast && $steadfast->steadfast_is_sent);
        $overrideActive = false;

        if ($isLocked) {
            $canOverride = Auth::check() && Auth::user()->hasPermission('steadfast.orders.override-locked-edit');

            if (! $canOverride || ! $request->boolean('override_lock')) {
                return response()->json([
                    'error' => true,
                    'message' => 'কুরিয়ারে পাঠানো অর্ডারে পণ্য পরিবর্তন করা যাবে না।',
                ], 422);
            }

            $overrideActive = true;
        }

        // Snapshot before/after for the override audit log -- taken outside
        // the transaction since $order->products is mutated inside it.
        $productsBefore = $overrideActive ? $this->snapshotProducts($order) : null;
        $totalsBefore = $overrideActive ? ['sub_total' => (float) $order->sub_total, 'amount' => (float) $order->amount] : null;

        try {
            DB::transaction(function () use ($request, $order, $overrideActive): void {
                if ($request->action === 'add') {
                    // When the picked product is variable, variation_id carries
                    // the chosen child (variation) product's own id -- that is
                    // the row that actually goes on the order line, exactly like
                    // Botble's own order-create flow. Falls back to product_id
                    // for simple products.
                    $product = Product::findOrFail($request->variation_id ?: $request->product_id);
                    $isVariation = (bool) $product->is_variation;
                    $parentProduct = $isVariation ? $product->original_product : $product;
                    $displayName = ($isVariation && $parentProduct && $parentProduct->name)
                        ? $parentProduct->name
                        : $product->name;
                    $qty = max(1, (int) ($request->qty ?? 1));
                    $price = $product->front_sale_price ?: $product->price;

                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $displayName,
                        'qty' => $qty,
                        'price' => $price,
                        'tax_amount' => 0,
                        // options is cast to json; pass an array (core does the
                        // same). 'attributes' is the size/color string the order
                        // products table renders (orders/edit/order-products
                        // .blade.php reads Arr::get($orderProduct->options,
                        // 'attributes')); empty for a simple product.
                        'options' => [
                            'sku' => $product->sku,
                            'attributes' => $isVariation ? (string) $product->variation_attributes : '',
                        ],
                        'product_type' => 'physical',
                    ]);

                    // Stock decrement.
                    if ($product->with_storehouse_management && $product->quantity >= $qty) {
                        $product->decrement('quantity', $qty);

                        // For a variation, roll the change up to the parent's
                        // aggregate stock -- core does exactly this after its own
                        // decrement (OrderController::store()).
                        if ($isVariation) {
                            event(new ProductQuantityUpdatedEvent($product));
                        }
                    }

                    $attributeSuffix = $isVariation && $product->variation_attributes
                        ? " {$product->variation_attributes}"
                        : '';
                    $desc = "পণ্য যোগ করা হয়েছে: {$displayName}{$attributeSuffix} × {$qty} @ {$price} TK";
                } else {
                    $orderProduct = OrderProduct::where('order_id', $order->id)
                        ->findOrFail($request->order_product_id);

                    // Stock restore.
                    $product = Product::find($orderProduct->product_id);
                    if ($product && $product->with_storehouse_management) {
                        $product->increment('quantity', $orderProduct->qty);

                        if ($product->is_variation) {
                            event(new ProductQuantityUpdatedEvent($product));
                        }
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

                // Log history (best-effort). Flagged in the description too
                // (not just the separate CourierActivityLogger entry below)
                // so it's visible in the order's own normal history timeline,
                // not only in the dedicated activity-log page.
                if ($overrideActive) {
                    $desc .= ' [কুরিয়ার-লক ওভাররাইড করে সম্পাদিত]';
                }

                OrderHistory::create([
                    'action' => 'order_product_changed',
                    'description' => $desc,
                    'order_id' => $order->id,
                    'user_id' => Auth::id() ?: 0,
                ]);
            });

            $order->refresh();

            if ($overrideActive) {
                $this->logOverrideEdit($order, $request, $productsBefore, $totalsBefore);
            }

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

    /**
     * @return array<int, array{id: int, product_id: ?int, name: string, qty: int, price: float}>
     */
    protected function snapshotProducts(Order $order): array
    {
        return $order->products->map(fn (OrderProduct $p) => [
            'id' => $p->id,
            'product_id' => $p->product_id,
            'name' => $p->product_name,
            'qty' => $p->qty,
            'price' => (float) $p->price,
        ])->all();
    }

    /**
     * Every override edit gets logged here -- who unlocked it, when, and the
     * full before/after product list + totals, via steadfast's own
     * CourierActivityLogger (bd_courier_activity_logs). Not wrapped in its
     * own try/catch: CourierActivityLogger::log() already swallows and
     * warn-logs any internal failure itself, never throws.
     */
    protected function logOverrideEdit(Order $order, Request $request, array $productsBefore, array $totalsBefore): void
    {
        app(CourierActivityLogger::class)->log('order_product_override_edit', 'orders', $order, [
            'old_value' => [
                'products' => $productsBefore,
                'sub_total' => $totalsBefore['sub_total'],
                'amount' => $totalsBefore['amount'],
            ],
            'new_value' => [
                'products' => $this->snapshotProducts($order),
                'sub_total' => (float) $order->sub_total,
                'amount' => (float) $order->amount,
            ],
            'action' => $request->input('action'),
            'reason' => 'courier_lock_override',
        ]);
    }
}
