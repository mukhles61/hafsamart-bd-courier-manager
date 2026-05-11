<?php
namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Casts\SafeContent;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
        'tracking_code',
        'error',
        'status',
      
    ];

    protected $casts = [
        'status' => BaseStatusEnum::class,
        'name' => SafeContent::class,
        'steadfast_is_sent' => 'boolean',
        'steadfast_amount' => 'decimal:2',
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
        $query = Order::leftJoin('steadfasts', 'ec_orders.id', '=', 'steadfasts.order_id')
        ->leftJoin('ec_order_product', 'ec_orders.id', '=', 'ec_order_product.order_id') // Join with the ec_order_product table
            ->select(
                'ec_orders.*',
                'steadfasts.steadfast_amount',
                'steadfasts.steadfast_consignment_id',
                'steadfasts.steadfast_is_sent',
                'steadfasts.courier_driver',
                'steadfasts.stdf_delivery_status',
                'steadfasts.tracking_code as tracking_code',
                'steadfasts.status as steadfast_status',
                'ec_order_product.product_name' 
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

        if (! empty($filters['delivery_status'])) {
            if ($filters['delivery_status'] === 'unknown') {
                $query->where(function ($query) {
                    $query
                        ->whereNull('steadfasts.stdf_delivery_status')
                        ->orWhere('steadfasts.stdf_delivery_status', 'unknown');
                });
            } else {
                $query->where('steadfasts.stdf_delivery_status', $filters['delivery_status']);
            }
        }

        return $query->paginate($perPage);

    }
}
