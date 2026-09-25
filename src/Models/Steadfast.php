<?php
namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Casts\SafeContent;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Enums\OrderStatusEnum;
use Botble\Ecommerce\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;

class Steadfast extends BaseModel
{
    protected $table = 'steadfasts';

    protected $fillable = [
        'order_id',
        'steadfast_amount',
        'steadfast_consignment_id',
        'steadfast_is_sent',
        'courier_driver',
        'stdf_delivery_status',
        'raw_courier_status',
        'courier_status',
        'last_synced_at',
        'tracking_code',
        'error',
        'status',
      
    ];

    protected $casts = [
        'status' => BaseStatusEnum::class,
        'name' => SafeContent::class,
        'steadfast_is_sent' => 'boolean',
        'steadfast_amount' => 'decimal:2',
        'last_synced_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * Custom function to retrieve all orders along with matching steadfast records (if available).
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function orderList($perPage = 10, $search = null, array $filters = [])
    {
        // NOTE: do NOT join ec_order_product here. steadfasts is 1:1 with order_id,
        // but ec_order_product is 1:many — joining it emits one row per product line,
        // so a multi-product order appears multiple times in the list. The joined
        // product_name column was never consumed by the listing view.
        $query = Order::leftJoin('steadfasts', 'ec_orders.id', '=', 'steadfasts.order_id')
            ->with(['histories' => function ($query) {
                // Also carries the latest discount_adjusted row per order so
                // the discount modal can show who last adjusted it, without a
                // separate query per row -- same relation, same eager-load,
                // just widened to cover both actions the list needs.
                $query->whereIn('action', ['cancel_order', 'discount_adjusted'])->with('user')->latest();
            }])
            ->select(
                'ec_orders.*',
                'steadfasts.steadfast_amount',
                'steadfasts.steadfast_consignment_id',
                'steadfasts.steadfast_is_sent',
                'steadfasts.courier_driver',
                'steadfasts.stdf_delivery_status',
                'steadfasts.raw_courier_status',
                'steadfasts.courier_status',
                'steadfasts.tracking_code as tracking_code',
                'steadfasts.status as steadfast_status'
            )
            ->orderBy('ec_orders.created_at', 'desc')
            ->where('is_finished',1);

        
        if ($search) {
            $query->where(function ($query) use ($search) {
                $query->where('ec_orders.code', 'LIKE', "%{$search}%")
                    ->orWhere('steadfasts.steadfast_consignment_id', 'LIKE', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('ec_orders.status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('ec_orders.created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('ec_orders.created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['courier'])) {
            if ($filters['courier'] === 'not_sent') {
                $query->where(function ($query) {
                    $query
                        ->whereNull('steadfasts.steadfast_is_sent')
                        ->orWhere('steadfasts.steadfast_is_sent', false);
                });
            } else {
                $query->where('steadfasts.steadfast_is_sent', true)
                    ->where(function ($query) use ($filters) {
                        $query->where('steadfasts.courier_driver', $filters['courier']);

                        if ($filters['courier'] === 'steadfast') {
                            $query
                                ->orWhereNull('steadfasts.courier_driver')
                                ->orWhere('steadfasts.courier_driver', '');
                        }
                    });
            }
        }

        if (! empty($filters['normalized_status'])) {
            $normalizedStatus = strtolower((string) $filters['normalized_status']);

            if ($normalizedStatus === CourierStatusEnum::Pending->value) {
                $query->where(function ($query) {
                    $query
                        ->where(function ($query) {
                            $query
                                ->where(function ($query) {
                                    $query
                                        ->whereNull('steadfasts.steadfast_is_sent')
                                        ->orWhere('steadfasts.steadfast_is_sent', false);
                                })
                                ->where('ec_orders.status', CourierStatusEnum::Pending->value);
                        })
                        ->orWhere(function ($query) {
                            $query
                                ->where('steadfasts.steadfast_is_sent', true)
                                ->where(DB::raw('LOWER(steadfasts.courier_status)'), CourierStatusEnum::Pending->value)
                                ->whereNotIn('ec_orders.status', [OrderStatusEnum::COMPLETED, OrderStatusEnum::CANCELED]);
                        });
                });
            } elseif ($normalizedStatus === CourierStatusEnum::Confirmed->value) {
                $query->where(function ($query) {
                    $query
                        ->where(function ($query) {
                            $query
                                ->where(function ($query) {
                                    $query
                                        ->whereNull('steadfasts.steadfast_is_sent')
                                        ->orWhere('steadfasts.steadfast_is_sent', false);
                                })
                                ->whereIn('ec_orders.status', [CourierStatusEnum::Confirmed->value, 'processing']);
                        })
                        ->orWhere(function ($query) {
                            $query
                                ->where('steadfasts.steadfast_is_sent', true)
                                ->where(DB::raw('LOWER(steadfasts.courier_status)'), CourierStatusEnum::Confirmed->value)
                                ->where('ec_orders.status', '!=', OrderStatusEnum::CANCELED);
                        });
                });
            } else {
                // Courier-stage groups: match the group's full alias set, not just
                // the single normalized key. This covers rows where courier_status
                // is NULL and COALESCE falls back to a raw stdf_delivery_status
                // value (e.g. 'in_review' / 'pickup_requested' for sent_to_courier).
                $aliases = ! empty($filters['normalized_status_aliases']) && is_array($filters['normalized_status_aliases'])
                    ? $filters['normalized_status_aliases']
                    : [$normalizedStatus];

                $aliases = array_values(array_filter(
                    array_map(static fn ($status) => strtolower((string) $status), $aliases),
                    static fn ($status) => $status !== ''
                ));

                if ($aliases === []) {
                    $aliases = [$normalizedStatus];
                }

                if ($normalizedStatus === CourierStatusEnum::Cancelled->value) {
                    // Cancelled must also match orders cancelled in Botble ('canceled')
                    // even when the parcel was never sent or the courier stage never
                    // reached a cancelled status — mirrors the KPI card count.
                    $query->where(function ($query) use ($aliases) {
                        $query
                            ->where(function ($query) use ($aliases) {
                                $query
                                    ->where('steadfasts.steadfast_is_sent', true)
                                    ->whereIn(
                                        DB::raw("LOWER(COALESCE(NULLIF(steadfasts.courier_status, ''), NULLIF(steadfasts.stdf_delivery_status, ''), 'unknown'))"),
                                        $aliases
                                    );
                            })
                            ->orWhere('ec_orders.status', OrderStatusEnum::CANCELED);
                    });
                } else {
                    $query->where('steadfasts.steadfast_is_sent', true)
                        ->whereIn(
                            DB::raw("LOWER(COALESCE(NULLIF(steadfasts.courier_status, ''), NULLIF(steadfasts.stdf_delivery_status, ''), 'unknown'))"),
                            $aliases
                        )
                        ->where('ec_orders.status', '!=', OrderStatusEnum::CANCELED);
                }
            }
        } elseif (! empty($filters['delivery_statuses']) && is_array($filters['delivery_statuses'])) {
            $statuses = array_values(array_filter(
                array_map(
                    static fn ($status) => is_string($status) ? strtolower($status) : $status,
                    $filters['delivery_statuses']
                ),
                static fn ($status) => $status !== null && $status !== ''
            ));

            $includeEmptyStatus = in_array(null, $filters['delivery_statuses'], true)
                || in_array('', $filters['delivery_statuses'], true);

            $query->where(function ($query) use ($statuses, $includeEmptyStatus) {
                if ($statuses !== []) {
                    $query->whereIn(DB::raw('LOWER(steadfasts.stdf_delivery_status)'), $statuses);
                }

                if ($includeEmptyStatus) {
                    if ($statuses !== []) {
                        $query->orWhereNull('steadfasts.stdf_delivery_status')
                            ->orWhere('steadfasts.stdf_delivery_status', '');
                    } else {
                        $query->whereNull('steadfasts.stdf_delivery_status')
                            ->orWhere('steadfasts.stdf_delivery_status', '');
                    }
                }
            });
        } elseif (! empty($filters['delivery_status'])) {
            $deliveryStatus = strtolower((string) $filters['delivery_status']);

            if ($deliveryStatus === 'unknown') {
                $query->where(function ($query) {
                    $query
                        ->whereNull('steadfasts.stdf_delivery_status')
                        ->orWhere(DB::raw('LOWER(steadfasts.stdf_delivery_status)'), 'unknown');
                });
            } else {
                $query->where(DB::raw('LOWER(steadfasts.stdf_delivery_status)'), $deliveryStatus);
            }
        }

        return $query->paginate($perPage);

    }
}
