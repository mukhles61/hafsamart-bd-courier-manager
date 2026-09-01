<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Khairulkabir\Steadfast\Http\Requests\SteadfastRequest;
use Khairulkabir\Steadfast\Models\Steadfast;
use Botble\Base\Facades\PageTitle;
use Botble\Base\Http\Controllers\BaseController;
use Khairulkabir\Steadfast\Tables\SteadfastTable;
use Botble\Ecommerce\Models\Order;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Supports\PrintPDFHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Khairulkabir\Steadfast\Henddler\SteadfastHenddler;
use Khairulkabir\Steadfast\Services\CourierManager;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\CourierTimelineService;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Botble\Ecommerce\Enums\OrderStatusEnum;
use Exception;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\OrderHistory;
use Botble\Ecommerce\Enums\OrderHistoryActionEnum;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Support\BdcourierResponseNormalizer;
use Khairulkabir\Steadfast\Support\CourierDisplay;
use Khairulkabir\Steadfast\Support\PhoneNumber;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponAssignmentService;
use Khairulkabir\Steadfast\Services\Coupons\CouponLogService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponPrintRenderer;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;
use Botble\Ecommerce\Events\OrderCancelledEvent;
use Botble\Ecommerce\Events\OrderCompletedEvent;
use Botble\Ecommerce\Events\OrderConfirmedEvent;
use Botble\Ecommerce\Facades\EcommerceHelper;
use Botble\Ecommerce\Facades\EcommerceHelper as EcommerceHelperFacade;
use Botble\Payment\Models\Payment;
use Botble\Ecommerce\Events\ProductQuantityUpdatedEvent;
use Botble\Ecommerce\Facades\Discount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Composer;
use Symfony\Component\Process\Process;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;
use Khairulkabir\Steadfast\Services\PaymentAutomationService;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;


use Throwable;

class SteadfastController extends BaseController
{
    private const MODULE_TITLE = 'BD Courier Manager';

    protected $steadfastHandler;
    protected $composer;
    protected $courierManager;
    protected $statusSmsService;
    protected $statusMapper;
    protected $timelineService;

    public function __construct(
        SteadfastHenddler $steadfastHandler,
        Composer $composer,
        CourierManager $courierManager,
        CourierStatusSmsService $statusSmsService,
        SteadFastStatusMapper $statusMapper,
        CourierTimelineService $timelineService
    )
    {
        $this->composer = $composer;
        $this->steadfastHandler = $steadfastHandler;
        $this->courierManager = $courierManager;
        $this->statusSmsService = $statusSmsService;
        $this->statusMapper = $statusMapper;
        $this->timelineService = $timelineService;
        $this
            ->breadcrumb()
            ->add(self::MODULE_TITLE, route('steadfast.index'));
    }

    public function index(Request $request, SteadfastTable $table)
    {
        PageTitle::setTitle(self::MODULE_TITLE);

        $perPage = $request->get('perPage', 10); // Default perPage to 10 if not provided
        $search = $request->get('search');
        $statusFilter = $request->get('status_filter');
        $deliveryStatusFilter = $request->get('delivery_status_filter');
        $deliveryStatusGroupFilter = $request->get('delivery_status_group');
        $courierFilter = $request->get('courier_filter');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $steadfastConfig = SteadfastsConfig::first();

        // If user selects 'All', set perPage to total number of orders
        if ($perPage == -1) {
            $perPage = Order::count(); // Get total number of orders
        }

        $statusChoices = OrderStatusEnum::labels();
        $courierDrivers = $this->courierManager->drivers();
        $enabledCourierDrivers = $this->courierManager->enabledDrivers();
        $courierChoices = collect($courierDrivers)->pluck('name', 'code')->all();

        if (! array_key_exists((string) $statusFilter, $statusChoices)) {
            $statusFilter = null;
        }

        $statusCardMeta = [
            'pending' => ['label' => 'Pending', 'tone' => 'amber', 'icon' => 'fa fa-clock'],
            'confirmed' => ['label' => 'Confirmed', 'tone' => 'blue', 'icon' => 'fa fa-shield-alt'],
            'sent_to_courier' => ['label' => 'Sent to Courier', 'tone' => 'blue', 'icon' => 'fa fa-paper-plane'],
            'picked' => ['label' => 'Picked', 'tone' => 'purple', 'icon' => 'fa fa-box'],
            'hub_received' => ['label' => 'Hub Received', 'tone' => 'slate', 'icon' => 'fa fa-warehouse'],
            'in_transit' => ['label' => 'In Transit', 'tone' => 'cyan', 'icon' => 'fa fa-truck'],
            'out_for_delivery' => ['label' => 'Out for Delivery', 'tone' => 'orange', 'icon' => 'fa fa-shipping-fast'],
            'delivered' => ['label' => 'Delivered', 'tone' => 'green', 'icon' => 'fa fa-check-circle'],
            'partial_delivered' => ['label' => 'Partial Delivered', 'tone' => 'amber', 'icon' => 'fa fa-adjust'],
            'returned' => ['label' => 'Returned', 'tone' => 'red', 'icon' => 'fa fa-rotate-left'],
            'failed' => ['label' => 'Failed', 'tone' => 'red', 'icon' => 'fa fa-times-circle'],
            'on_hold' => ['label' => 'On Hold', 'tone' => 'orange', 'icon' => 'fa fa-pause-circle'],
            'cancelled' => ['label' => 'Cancelled', 'tone' => 'gray-red', 'icon' => 'fa fa-ban'],
        ];

        $deliveryStatusChoices = collect($statusCardMeta)
            ->mapWithKeys(fn (array $meta, string $status) => [$status => $meta['label']])
            ->all();

        $statusGroups = [
            'pending' => ['pending', 'processing', 'unknown', 'unknown_approval_pending', null, ''],
            'confirmed' => ['confirmed'],
            'sent_to_courier' => ['sent_to_courier', 'sent', 'consignment_created', 'pickup_requested', 'pickup_assigned', 'assigned_for_pickup', 'in_review'],
            'picked' => ['picked', 'picked_up', 'pickup_complete'],
            'hub_received' => ['hub_received', 'at_the_sorting_hub', 'last_mile_hub', 'received_at_last_mile_hub'],
            'in_transit' => ['in_transit', 'shipped'],
            'out_for_delivery' => ['out_for_delivery', 'assigned_for_delivery'],
            'delivered' => ['delivered'],
            'partial_delivered' => ['partial_delivered', 'partial_delivery'],
            'returned' => ['returned', 'return', 'returned_to_merchant'],
            'failed' => ['failed', 'error', 'delivery_failed'],
            'on_hold' => ['on_hold', 'hold'],
            'cancelled' => ['cancelled', 'canceled', 'cancelled_approval_pending'],
        ];

        if (! array_key_exists((string) $deliveryStatusFilter, $deliveryStatusChoices)) {
            $deliveryStatusFilter = null;
        }

        if (! array_key_exists((string) $deliveryStatusGroupFilter, $statusGroups)) {
            $deliveryStatusGroupFilter = null;
        }

        if ($deliveryStatusGroupFilter) {
            $deliveryStatusFilter = null;
        }

        $normalizedDeliveryStatusFilter = $deliveryStatusGroupFilter ?: $deliveryStatusFilter;

        // Expand the selected group into its full raw-status alias set so the
        // order list matches every status that rolls up to this group, not just
        // the single normalized key (e.g. sent_to_courier also covers 'in_review').
        $normalizedStatusAliases = $normalizedDeliveryStatusFilter
            ? ($statusGroups[$normalizedDeliveryStatusFilter] ?? [$normalizedDeliveryStatusFilter])
            : [];

        if ($courierFilter !== 'not_sent' && ! array_key_exists((string) $courierFilter, $courierChoices)) {
            $courierFilter = null;
        }

        // Call the orderList() method and pass the desired perPage value
        $data = Steadfast::orderList($perPage, $search, [
            'status' => $statusFilter,
            'delivery_status' => null,
            'delivery_statuses' => null,
            'normalized_status' => $normalizedDeliveryStatusFilter,
            'normalized_status_aliases' => $normalizedStatusAliases,
            'courier' => $courierFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        $lifecycleStatusQuery = Order::query()
            ->leftJoin('steadfasts', 'ec_orders.id', '=', 'steadfasts.order_id')
            ->where('ec_orders.is_finished', 1);

        if (! empty($dateFrom)) {
            $lifecycleStatusQuery->whereDate('ec_orders.created_at', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $lifecycleStatusQuery->whereDate('ec_orders.created_at', '<=', $dateTo);
        }

        if (! empty($statusFilter)) {
            $lifecycleStatusQuery->where('ec_orders.status', $statusFilter);
        }

        if ($courierFilter === 'not_sent') {
            $lifecycleStatusQuery->where(function ($query) {
                $query
                    ->whereNull('steadfasts.steadfast_is_sent')
                    ->orWhere('steadfasts.steadfast_is_sent', false);
            });
        } elseif (! empty($courierFilter)) {
            $lifecycleStatusQuery
                ->where('steadfasts.steadfast_is_sent', true)
                ->where(function ($query) use ($courierFilter) {
                    $query->where('steadfasts.courier_driver', $courierFilter);

                    if ($courierFilter === 'steadfast') {
                        $query
                            ->orWhereNull('steadfasts.courier_driver')
                            ->orWhere('steadfasts.courier_driver', '');
                    }
                });
        }

        $normalizeUiStatus = function (?string $status): string {
            $key = strtolower(trim((string) $status));
            $key = str_replace([' ', '-'], '_', $key);
            $normalized = $key === '' || $key === '__empty__'
                ? 'pending'
                : $this->statusMapper->map($key);

            return match ($normalized) {
                'unknown', 'processing' => 'pending',
                'pickup_assigned' => 'sent_to_courier',
                'last_mile_hub' => 'hub_received',
                'hold' => 'on_hold',
                default => $normalized,
            };
        };

        $normalizedStatusByRaw = [];
        foreach ($statusGroups as $status => $aliases) {
            foreach ($aliases as $alias) {
                $rawKey = ($alias === null || $alias === '') ? '__empty__' : strtolower(str_replace([' ', '-'], '_', (string) $alias));
                $normalizedStatusByRaw[$rawKey] = $status;
            }
        }

        $normalizedCounts = array_fill_keys(array_keys($statusCardMeta), 0);

        $statusRows = (clone $lifecycleStatusQuery)
            ->selectRaw("
                CASE
                    WHEN ec_orders.status = ? THEN ?
                    WHEN COALESCE(steadfasts.steadfast_is_sent, 0) = 0 AND ec_orders.status = ? THEN ?
                    WHEN COALESCE(steadfasts.steadfast_is_sent, 0) = 0 AND ec_orders.status IN (?, ?) THEN ?
                    WHEN COALESCE(steadfasts.steadfast_is_sent, 0) = 0 AND ec_orders.status = ? THEN ?
                    WHEN COALESCE(steadfasts.steadfast_is_sent, 0) = 1
                        AND ec_orders.status = ?
                        AND LOWER(COALESCE(NULLIF(steadfasts.courier_status, ''), NULLIF(steadfasts.stdf_delivery_status, ''), ?)) = ? THEN ?
                    WHEN COALESCE(steadfasts.steadfast_is_sent, 0) = 1 THEN LOWER(COALESCE(NULLIF(steadfasts.courier_status, ''), NULLIF(steadfasts.stdf_delivery_status, ''), ?))
                    ELSE ?
                END as lifecycle_status,
                COUNT(DISTINCT ec_orders.id) as total
            ", [
                OrderStatusEnum::CANCELED,
                CourierStatusEnum::Cancelled->value,
                CourierStatusEnum::Pending->value,
                CourierStatusEnum::Pending->value,
                CourierStatusEnum::Confirmed->value,
                'processing',
                CourierStatusEnum::Confirmed->value,
                OrderStatusEnum::COMPLETED,
                CourierStatusEnum::Delivered->value,
                OrderStatusEnum::COMPLETED,
                CourierStatusEnum::Unknown->value,
                CourierStatusEnum::Pending->value,
                CourierStatusEnum::Delivered->value,
                CourierStatusEnum::Unknown->value,
                CourierStatusEnum::Pending->value,
            ])
            ->groupBy('lifecycle_status')
            ->pluck('total', 'lifecycle_status');

        foreach ($statusRows as $status => $total) {
            $status = str_replace([' ', '-'], '_', strtolower((string) $status));
            $normalized = $normalizedStatusByRaw[$status] ?? $normalizeUiStatus($status);

            if ($normalized === CourierStatusEnum::Unknown->value) {
                $normalized = CourierStatusEnum::SentToCourier->value;
            }

            if (array_key_exists($normalized, $normalizedCounts)) {
                $normalizedCounts[$normalized] += (int) $total;
            }
        }

        $totalFilteredCourierStatuses = array_sum($normalizedCounts);

        $orderManageCards = [[
            'label' => 'All',
            'group' => null,
            'value' => $totalFilteredCourierStatuses,
            'tone' => 'blue',
            'icon' => 'fa fa-layer-group',
        ]];

        foreach ($statusCardMeta as $status => $meta) {
            $orderManageCards[] = [
                'label' => $meta['label'],
                'group' => $status,
                'value' => $normalizedCounts[$status] ?? 0,
                'tone' => $meta['tone'],
                'icon' => $meta['icon'],
            ];
        }

        $courierQuickButtons = collect($courierDrivers)
            ->map(fn (array $driver) => [
                'name' => $driver['name'],
                'class' => $driver['code'],
                'icon' => $driver['badge'],
            ])
            ->all();

        // Pass the paginated data to the view
        return view('plugins/steadfast::dataTable.index', [
            'dataTable' => $table->html(),
            'data' => $data,
            'config' => $steadfastConfig,
            'statusChoices' => $statusChoices,
            'deliveryStatusChoices' => $deliveryStatusChoices,
            'courierChoices' => $courierChoices,
            'selectedStatus' => $statusFilter,
            'selectedDeliveryStatus' => $deliveryStatusFilter,
            'selectedDeliveryStatusGroup' => $deliveryStatusGroupFilter,
            'selectedCourier' => $courierFilter,
            'selectedDateFrom' => $dateFrom,
            'selectedDateTo' => $dateTo,
            'orderManageCards' => $orderManageCards,
            'courierStatusMeta' => $statusCardMeta,
            'normalizedStatusByRaw' => $normalizedStatusByRaw,
            'courierQuickButtons' => $courierQuickButtons,
            'courierDrivers' => $courierDrivers,
            'enabledCourierDrivers' => $enabledCourierDrivers,
            // Same permission the native order-edit discount panel checks
            // (see OrderDiscountController::adjust() + discount-panel.blade.php).
            // Reused verbatim so a store owner grants one flag, not two, and
            // the "Unlock editing" affordance is identical on both surfaces.
            'canOverrideLockedEdit' => Auth::check()
                && Auth::user()->hasPermission('steadfast.orders.override-locked-edit'),
        ]);
    }

    public function printInvoice($id,$type=null)
    {
        // Fetch the order by ID
        $order = Order::findOrFail($id);
        $type = request()->query('type');
        $printPDFHelper = new PrintPDFHelper();
        $pdfData = $printPDFHelper->getDataForInvoiceTemplate($order);
        $couponAssignmentId = request()->query('coupon_assignment_id');
        $couponContext = $type == 'label' ? 'label' : 'invoice';
        $couponBlock = null;
        $couponSettings = app(BuyerCouponSettings::class);
        $couponSettingsData = $couponSettings->all();

        if (request()->query('coupon') !== '0') {
            $couponAssignment = app(BuyerCouponAssignmentService::class)->findPrintableAssignment($order, $couponAssignmentId ? (int) $couponAssignmentId : null);
            $couponBlock = app(BuyerCouponPrintRenderer::class)->render($couponAssignment, $couponContext, $pdfData);
            if ($couponAssignment && $couponBlock) {
                app(CouponLogService::class)->log('coupon_printed', [
                    'order_id' => $order->id,
                    'coupon_code' => $couponAssignment->coupon_code,
                    'customer_phone' => $couponAssignment->customer_phone,
                    'normalized_customer_phone' => $couponAssignment->normalized_customer_phone,
                    'message' => 'Buyer coupon printed.',
                    'context' => $couponContext,
                ]);
            }
        }

        $pdfData['coupon_block'] = $couponBlock;
        $termsKey = $type == 'label' ? 'label_terms' : 'invoice_terms';
        $headingKey = $type == 'label' ? 'label_terms_heading' : 'invoice_terms_heading';
        $showTermsKey = $type == 'label' ? 'show_label_terms_on_print' : 'show_invoice_terms_on_print';
        $pdfData['print_terms'] = $couponSettings->bool($showTermsKey, $type != 'label')
            ? trim((string) ($couponSettingsData[$termsKey] ?? ''))
            : '';
        $pdfData['print_terms_heading'] = trim((string) ($couponSettingsData[$headingKey] ?? ''))
            ?: ($type == 'label' ? 'শর্তাবলী:' : 'শর্তাবলী');
        $pdfData['invoice_paper_size'] = in_array(($couponSettingsData['invoice_paper_size'] ?? 'a4'), ['a4', 'a5'], true)
            ? $couponSettingsData['invoice_paper_size']
            : 'a4';
        $pdfData['label_paper_size'] = in_array(($couponSettingsData['label_paper_size'] ?? '100x150'), ['100x150', 'a6', '80x120'], true)
            ? $couponSettingsData['label_paper_size']
            : '100x150';
        $pdfData['show_invoice_courier_summary'] = $couponSettings->bool('show_invoice_courier_summary', false);
        $pdfData['show_label_courier_summary'] = $couponSettings->bool('show_label_courier_summary', true);

       
        if (!is_null($type) && $type == "label") {
            app(CourierActivityLogger::class)->log('print_label', 'orders', $order, [
                'metadata' => ['type' => 'label'],
            ]);

            return view('plugins/steadfast::invoice.label', $pdfData);
        }

        app(CourierActivityLogger::class)->log('print_invoice', 'orders', $order, [
            'metadata' => ['type' => 'invoice'],
        ]);
       
        return view('plugins/steadfast::invoice.index', $pdfData);
    }

    public function quickViewOrder(int $order)
    {
        $order = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user', 'products', 'shipment', 'payment'])
            ->findOrFail($order);

        $parcel = Steadfast::query()->where('order_id', $order->id)->first();
        $shippingAddress = $order->shippingAddress;
        $billingAddress = $order->billingAddress;
        $customerName = $shippingAddress->name ?: $billingAddress->name ?: $order->user->name ?: 'Guest';
        $phone = $shippingAddress->phone ?: $billingAddress->phone ?: $order->user->phone ?: '-';
        $address = collect([
            $shippingAddress->address,
            $shippingAddress->city,
            $shippingAddress->state,
            $shippingAddress->country,
            $shippingAddress->zip_code,
        ])->filter()->implode(', ') ?: '-';

        $courierDriver = CourierDisplay::code($parcel?->courier_driver ?: ($parcel?->steadfast_is_sent ? 'steadfast' : null));
        $courierName = $courierDriver ? CourierDisplay::name($courierDriver) : '-';

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $order->id,
                'code' => $order->code,
                'edit_url' => route('orders.edit', $order->id),
                'customer' => [
                    'name' => $customerName,
                    'phone' => $phone,
                    'email' => $shippingAddress->email ?: $billingAddress->email ?: $order->user->email ?: '-',
                    'address' => $address,
                ],
                'order' => [
                    'status' => (string) $order->status,
                    'created_at' => optional($order->created_at)->format('M d, Y H:i'),
                    'subtotal' => format_price($order->sub_total),
                    'shipping_amount' => format_price($order->shipping_amount),
                    'discount_amount' => format_price($order->discount_amount),
                    'total' => format_price($order->amount),
                    'description' => $order->description ?: '-',
                ],
                'payment' => [
                    'status' => (string) ($order->payment->status ?? '-'),
                    'method' => (string) ($order->payment->payment_channel ?? '-'),
                ],
                'shipping' => [
                    'method' => $order->shipping_method_name,
                    'shipment_status' => (string) ($order->shipment->status ?? '-'),
                    'cod_amount' => format_price($order->shipment->cod_amount ?? 0),
                    'cod_status' => (string) ($order->shipment->cod_status ?? '-'),
                    'company' => $order->shipment->shipping_company_name ?: '-',
                    'tracking_id' => $order->shipment->tracking_id ?: '-',
                    'tracking_link' => $order->shipment->tracking_link ?: null,
                ],
                'courier' => [
                    'name' => $courierName,
                    'driver' => $courierDriver ?: '-',
                    'consignment_id' => $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-',
                    'tracking_code' => $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-',
                    'delivery_status' => $parcel?->stdf_delivery_status ?: '-',
                    'sent' => (bool) ($parcel?->steadfast_is_sent),
                    'amount' => format_price($parcel?->steadfast_amount ?: $order->amount),
                    'error' => $parcel?->error ?: null,
                ],
                'products' => $order->products->map(fn ($product) => [
                    'name' => $product->product_name,
                    'image' => $product->product_image_url,
                    'sku' => $product->product->sku ?: '-',
                    'quantity' => (int) $product->qty,
                    'price' => format_price($product->price),
                    'total' => format_price($product->price * $product->qty),
                ])->values(),
            ],
        ]);
    }

    public function timelineOrder(int $order)
    {
        $order = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->findOrFail($order);

        $parcel = Steadfast::query()->where('order_id', $order->id)->first();
        $shippingAddress = $order->shippingAddress;
        $billingAddress = $order->billingAddress;
        $customerName = $shippingAddress->name ?: $billingAddress->name ?: $order->user->name ?: 'Guest';
        $phone = $shippingAddress->phone ?: $billingAddress->phone ?: $order->user->phone ?: '-';
        $courierDriver = CourierDisplay::code($parcel?->courier_driver ?: ($parcel?->steadfast_is_sent ? 'steadfast' : null));
        $courierName = $courierDriver ? CourierDisplay::name($courierDriver) : '-';

        $resolveSmsTimelineStatus = function ($log): array {
            if (! in_array($log->event_key, ['sms_queued', 'sms_sent'], true)) {
                return [
                    'event_key' => $log->event_key,
                    'title' => $log->title,
                    'description' => $log->description,
                    'normalized_status' => $log->normalized_status,
                    'payload_json' => $log->payload_json,
                ];
            }

            $payload = json_decode((string) $log->payload_json, true) ?: [];
            $courierSmsLogId = $payload['sms_log_id'] ?? null;

            if (! $courierSmsLogId) {
                return [
                    'event_key' => $log->event_key,
                    'title' => $log->title,
                    'description' => $log->description,
                    'normalized_status' => $log->normalized_status,
                    'payload_json' => $log->payload_json,
                ];
            }

            $courierSmsLog = DB::table('courier_sms_logs')->find($courierSmsLogId);
            $gatewayLog = $courierSmsLog?->sms_gateways_log_id
                ? DB::table('smsg_delivery_logs')->find($courierSmsLog->sms_gateways_log_id)
                : null;

            $latestStatus = strtolower((string) ($gatewayLog->status ?? $courierSmsLog?->status ?? ''));
            $isSent = in_array($latestStatus, ['sent', 'delivered'], true);
            $isFailed = in_array($latestStatus, ['failed', 'error'], true);
            $eventKey = $isSent ? 'sms_sent' : ($isFailed ? 'sms_failed' : 'sms_queued');

            $payload['gateway_status'] = $gatewayLog->status ?? null;
            $payload['gateway_log_id'] = $gatewayLog->id ?? $courierSmsLog?->sms_gateways_log_id;

            if ($isSent && $courierSmsLog && $courierSmsLog->status !== 'sent') {
                DB::table('courier_sms_logs')
                    ->where('id', $courierSmsLog->id)
                    ->update(['status' => 'sent', 'updated_at' => now()]);
            }

            return [
                'event_key' => $eventKey,
                'title' => $isSent ? 'SMS Sent' : ($isFailed ? 'SMS Failed' : 'SMS Queued'),
                'description' => $isSent
                    ? 'Courier status SMS sent successfully.'
                    : ($isFailed ? 'Courier status SMS failed.' : $log->description),
                'normalized_status' => $eventKey,
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ];
        };

        $timeline = $this->timelineService
            ->getTimelineForOrder($order->id)
            ->map(function ($log) use ($courierName, $order, $parcel, $resolveSmsTimelineStatus) {
                $smsStatus = $resolveSmsTimelineStatus($log);

                return [
                    'id' => $log->id,
                    'title' => $smsStatus['title'],
                    'description' => $smsStatus['description'],
                    'courier' => $log->courier ?: $courierName,
                    'tracking_id' => $log->tracking_id ?: $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-',
                    'invoice_number' => $log->invoice_number ?: $order->code,
                    'raw_status' => $log->raw_status,
                    'normalized_status' => $smsStatus['normalized_status'],
                    'source' => $log->source,
                    'occurred_at' => optional($log->occurred_at ?: $log->created_at)->format('M d, Y H:i'),
                    'occurred_at_human' => optional($log->occurred_at ?: $log->created_at)->diffForHumans(),
                    'payload_json' => $smsStatus['payload_json'],
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'code' => $order->code,
                    'customer' => $customerName,
                    'phone' => $phone,
                    'edit_url' => route('orders.edit', $order->id),
                ],
                'courier' => [
                    'name' => $courierName,
                    'driver' => $courierDriver ?: '-',
                    'tracking_id' => $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-',
                    'status' => $parcel?->courier_status ?: $parcel?->stdf_delivery_status ?: (string) $order->status,
                ],
                'timeline' => $timeline,
            ],
        ]);
    }

    public function bulkPrintInvoice(Request $request)
    {
        try {
            
            // Fetch order IDs from the request
            $orderIds = $request->input('ids', []);
            $type = $request->input('type', null); // Fetch the 'type' input
    
            // Validate that order IDs are provided and are in an array format
            if (empty($orderIds) || !is_array($orderIds)) {
                return response()->json(['status' => false, 'message' => 'No order IDs provided or invalid format.'], 400);
            }
    
            // Fetch all the orders based on the IDs
            $orders = Order::whereIn('id', $orderIds)->get();
    
            // If no orders found, return an error response
            if ($orders->isEmpty()) {
                return response()->json(['status' => false, 'message' => 'No orders found for the provided IDs.'], 404);
            }
    
            $printPDFHelper = new PrintPDFHelper();
            $pdfData = [];
            $couponAssignmentIds = (array) $request->input('coupon_assignment_ids', []);
            $couponContext = $type == 'label' ? 'bulk_label' : 'bulk_invoice';
            $couponSettings = app(BuyerCouponSettings::class);
            $couponSettingsData = $couponSettings->all();
            $termsKey = $type == 'label' ? 'label_terms' : 'invoice_terms';
            $headingKey = $type == 'label' ? 'label_terms_heading' : 'invoice_terms_heading';
            $showTermsKey = $type == 'label' ? 'show_label_terms_on_print' : 'show_invoice_terms_on_print';
            $printTerms = $couponSettings->bool($showTermsKey, $type != 'label')
                ? trim((string) ($couponSettingsData[$termsKey] ?? ''))
                : '';
            $printTermsHeading = trim((string) ($couponSettingsData[$headingKey] ?? ''))
                ?: ($type == 'label' ? 'শর্তাবলী:' : 'শর্তাবলী');
            $invoicePaperSize = in_array(($couponSettingsData['invoice_paper_size'] ?? 'a4'), ['a4', 'a5'], true)
                ? $couponSettingsData['invoice_paper_size']
                : 'a4';
            $labelPaperSize = in_array(($couponSettingsData['label_paper_size'] ?? '100x150'), ['100x150', 'a6', '80x120'], true)
                ? $couponSettingsData['label_paper_size']
                : '100x150';
            $showInvoiceCourierSummary = $couponSettings->bool('show_invoice_courier_summary', false);
            $showLabelCourierSummary = $couponSettings->bool('show_label_courier_summary', true);
    
            // Collect data for each order and convert to array
            foreach ($orders as $order) {
                $itemData = (array) $printPDFHelper->getDataForInvoiceTemplate($order);
                $couponBlock = null;
                if ($request->input('coupon') !== '0') {
                    $assignmentId = $couponAssignmentIds[$order->id] ?? $couponAssignmentIds[(string) $order->id] ?? null;
                    $couponAssignment = app(BuyerCouponAssignmentService::class)->findPrintableAssignment($order, $assignmentId ? (int) $assignmentId : null);
                    $couponBlock = app(BuyerCouponPrintRenderer::class)->render($couponAssignment, $couponContext, $itemData);
                    if ($couponAssignment && $couponBlock) {
                        app(CouponLogService::class)->log('coupon_printed', [
                            'order_id' => $order->id,
                            'coupon_code' => $couponAssignment->coupon_code,
                            'customer_phone' => $couponAssignment->customer_phone,
                            'normalized_customer_phone' => $couponAssignment->normalized_customer_phone,
                            'message' => 'Buyer coupon printed.',
                            'context' => $couponContext,
                        ]);
                    }
                }
                $itemData['coupon_block'] = $couponBlock;
                $itemData['print_terms'] = $printTerms;
                $itemData['print_terms_heading'] = $printTermsHeading;
                $itemData['invoice_paper_size'] = $invoicePaperSize;
                $itemData['label_paper_size'] = $labelPaperSize;
                $itemData['show_invoice_courier_summary'] = $showInvoiceCourierSummary;
                $itemData['show_label_courier_summary'] = $showLabelCourierSummary;
                $pdfData[] = $itemData;
            }
    
            $view = ($type == "label") 
                    ? 'plugins/steadfast::invoice.bulk-label' 
                    : 'plugins/steadfast::invoice.bulk';

            app(CourierActivityLogger::class)->log($type == 'label' ? 'bulk_print_label' : 'bulk_print_invoice', 'orders', [
                'order_id' => null,
            ], [
                'metadata' => [
                    'order_ids' => $orders->pluck('id')->values()->all(),
                    'order_count' => $orders->count(),
                    'type' => $type == 'label' ? 'label' : 'invoice',
                ],
            ]);

        // Render the appropriate view as HTML
            $renderedHtml = view($view, compact('pdfData'))->render();
    
            // Return the rendered HTML as JSON
            return response()->json(['status' => true, 'html' => $renderedHtml], 200);
    
        } catch (\Exception $e) {
            // Catch any errors and return a JSON response with the error message
            return response()->json(['status' => false, 'message' => 'An error occurred while fetching invoices.', 'error' => $e->getMessage()], 500);
        }
    }
    
    public function createOrder(Request $request)
    {
        $ids = $request->input('ids');
        $amounts = $request->input('amounts');
        $courier = $request->input('courier', 'steadfast');

        if (is_string($ids)) {
            $ids = json_decode($ids, true);
        }

        if (is_string($amounts)) {
            $amounts = json_decode($amounts, true);
        }

        if (empty($ids) || empty($amounts)) {
            return response()->json(['status' => false, 'message' => 'No orders or amounts provided.']);
        }

        try {
            $driver = $this->courierManager->driver($courier);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['status' => false, 'message' => $exception->getMessage()]);
        }

        if (! $driver->isEnabled()) {
            return response()->json(['status' => false, 'message' => "{$driver->name()} is not enabled yet."]);
        }

        $response = $this->steadfastHandler->placeOrder($ids, $amounts, $driver->code());

        app(CourierActivityLogger::class)->log(count((array) $ids) > 1 ? 'bulk_send_to_courier' : 'send_to_courier', 'orders', [
            'courier' => $driver->code(),
        ], [
            'metadata' => [
                'order_ids' => array_values((array) $ids),
                'amounts' => $amounts,
                'courier' => $driver->code(),
                'status' => (bool) ($response['status'] ?? false) ? 'success' : 'failed',
                'message' => $response['message'] ?? null,
            ],
        ]);

        return response()->json([
            'status' => (bool) ($response['status'] ?? false),
            'message' => $response['message'] ?? "Unable to send order to {$driver->name()}.",
        ]);
    }

        public function deliveryStatus(Request $request)
    {
        $orderId= $request->input('id');
        try {
            // Find the record by the order_id which is passed as $orderId
            $steadfast = Steadfast::where('order_id', $orderId)->first();

            // If record not found, return error
            if (!$steadfast || !$steadfast->steadfast_consignment_id) {
                return response()->json(['status' => false, 'message' => 'No consignment ID found for this order.']);
            }

            // Get the consignment ID from the found record
            $consignmentId = $steadfast->steadfast_consignment_id;

            // Call the configured courier driver to check the delivery status.
            $response = $this->courierManager->checkDeliveryStatusByConsignmentId($consignmentId);
            // Check if the response is successful
            if ($response['status'] == 200 && isset($response['delivery_status'])) {
                $oldStatus = $steadfast->raw_courier_status ?: $steadfast->stdf_delivery_status;
                $oldNormalizedStatus = $steadfast->courier_status ?: $this->statusMapper->map($oldStatus);
                $newNormalizedStatus = $this->statusMapper->map($response['delivery_status']);

                // Update the delivery status in the database
                $steadfast->raw_courier_status = $response['delivery_status'];
                $steadfast->courier_status = $newNormalizedStatus;
                $steadfast->stdf_delivery_status = $newNormalizedStatus;
                $steadfast->save();

                app(CourierActivityLogger::class)->log('sync_status', 'orders', $steadfast, [
                    'old_value' => ['courier_status' => $oldNormalizedStatus, 'raw_status' => $oldStatus],
                    'new_value' => ['courier_status' => $newNormalizedStatus, 'raw_status' => $response['delivery_status']],
                    'metadata' => [
                        'order_id' => $steadfast->order_id,
                        'courier' => $steadfast->courier_driver ?: 'steadfast',
                        'tracking_code' => $consignmentId,
                    ],
                ]);

                if ($oldNormalizedStatus !== $newNormalizedStatus) {
                    $order = Order::find($steadfast->order_id);

                    if ($order) {
                        $this->statusSmsService->sendForStatus($order, $steadfast, $newNormalizedStatus, $response['delivery_status']);
                        app(PaymentAutomationService::class)->autoConfirmIfEligible($order->loadMissing('payment'), $newNormalizedStatus, [
                            'parcel' => $steadfast,
                            'trigger_source' => PaymentAutomationService::SOURCE_MANUAL_SYNC,
                            'courier' => $steadfast->courier_driver ?: 'steadfast',
                            'status_changed' => true,
                            'old_normalized_status' => $oldNormalizedStatus,
                            'raw_status' => $response['delivery_status'],
                            'normalized_status' => $newNormalizedStatus,
                        ]);
                    }
                }

                return response()->json($response);

            }
            return response()->json($response);
        } catch (\Exception $e) {
            return $this
            ->httpResponse()
            ->setMessage(trans('Error: ' . $e->getMessage()));
        }
    }

    public function showError(Request $request)
    {
        try {
            $id = $request->input('id');
            
            // Find the Steadfast record based on the provided id
            $steadfast = Steadfast::where('order_id', $id)->first();

            // Check if the record is found and if it has an error
            if ($steadfast && !empty($steadfast->error)) {
                return response()->json(['status' => true, 'message' => $steadfast->error]);
            }

            return response()->json(['status' => false, 'message' => 'No error found for this order.']);
            
        } catch (\Exception $e) {
            // Catch and handle any exceptions
            return response()->json(['status' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    public function saveBulkChangeItem(Order $item, string $inputValue)
    {
        if ($inputValue == OrderStatusEnum::CANCELED) {
            if (! $item->canBeCanceledByAdmin()) {
                throw new Exception(trans('plugins/ecommerce::order.order_cannot_be_canceled'));
            }

            OrderHelper::cancelOrder($item);

            OrderHistory::query()->create([
                'action' => OrderHistoryActionEnum::CANCEL_ORDER,
                'description' => trans('plugins/ecommerce::order.order_was_canceled_by'),
                'order_id' => $item->getKey(),
                'user_id' => Auth::id(),
            ]);

          
        }

        

    }

    public function webhookHandler(Request $request)
    {
        if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return response()->json(['status' => false, 'message' => 'License required. Activate BD Courier Manager to resume automatic order status updates.'], 403);
        }

        $steadfastConfig = SteadfastsConfig::first();

        if (!$steadfastConfig || empty($steadfastConfig->auth_token)) {
            return response()->json(['status' => false, 'message' => 'Please insert the token in settings'], 400);
        }

        $expectedToken = $steadfastConfig->auth_token;
        $providedToken = $request->bearerToken();

        if ($expectedToken !== $providedToken) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        if (!isset($data['consignment_id']) || !isset($data['status'])) {
            return response()->json(['status' => false, 'message' => 'Invalid payload'], 400);
        }

        $steadfast = Steadfast::where('steadfast_consignment_id', $data['consignment_id'])->first();

        if (!$steadfast) {
            return response()->json(['status' => false, 'message' => 'Order not found'], 404);
        }

        try {
            $order = Order::find($steadfast->order_id);

            if (!$order) {
                return response()->json(['status' => false, 'message' => 'Order not found'], 404);
            }

            $statusMap = [
                'pending' => 'processing',
                'delivered' => 'completed',
                'cancelled' => 'cancelled',
            ];

            $order->status = $statusMap[$data['status']] ?? 'pending';
            $order->save();

            $oldStatus = $steadfast->raw_courier_status ?: $steadfast->stdf_delivery_status;
            $oldNormalizedStatus = $steadfast->courier_status ?: $this->statusMapper->map($oldStatus);
            $newNormalizedStatus = $this->statusMapper->map($data['status']);

            $steadfast->raw_courier_status = $data['status'];
            $steadfast->courier_status = $newNormalizedStatus;
            $steadfast->stdf_delivery_status = $newNormalizedStatus;
            $steadfast->save();

            if ($oldNormalizedStatus !== $newNormalizedStatus) {
                $this->statusSmsService->sendForStatus($order, $steadfast, $newNormalizedStatus, $data['status']);
            }

            
                $this->orderHistory($order,  $data, $steadfast, [
                    'status_changed' => $oldNormalizedStatus !== $newNormalizedStatus,
                    'old_normalized_status' => $oldNormalizedStatus,
                ]);
            

            return response()->json(['status' => true, 'message' => 'Order status updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed to update order status: ' . $e->getMessage()], 500);
        }
    }


    public function orderHistory(Order $order, $data, ?Steadfast $steadfast = null, array $automationContext = [])
    {

        $payment = $order->payment;




        if($data['status']=="delivered"){
            $order->is_confirmed = true;
            $order->completed_at = $data['updated_at'];
            $order->save();

            $shipment = $order->shipment;

            $shipment->cod_status = "completed";
            $shipment->cross_checking_status = "completed";
            $shipment->status = "delivered";
            $shipment->save();
            $this->syncInventoryDelivered($order);
            app(PaymentAutomationService::class)->autoConfirmIfEligible($order->loadMissing('payment'), 'delivered', [
                'parcel' => $steadfast,
                'trigger_source' => PaymentAutomationService::SOURCE_WEBHOOK,
                'courier' => $steadfast?->courier_driver ?: 'steadfast',
                'status_changed' => (bool) ($automationContext['status_changed'] ?? false),
                'old_normalized_status' => $automationContext['old_normalized_status'] ?? null,
                'raw_status' => $data['status'] ?? 'delivered',
                'normalized_status' => 'delivered',
                'dry_run' => (bool) ($data['bdcm_dry_run'] ?? $data['dry_run'] ?? false),
            ]);

          



           

            OrderHistory::query()->create([
                'action' => OrderHistoryActionEnum::CONFIRM_ORDER,
                'description' => trans('order_was_verified_by_was_confirmed_by_Steadfast'),
                'order_id' => $order->getKey(),
                'user_id' => 0,
            ]);

            $payment->save();
    
           
        }


        if($data['status']=="partial_delivered"){
            
            $order->is_confirmed = true;
            $order->save();

            $shipment = $order->shipment;

            $shipment->cod_status = "completed";
            $shipment->cross_checking_status = "completed";
            $shipment->status = "completed";
            $shipment->save();
            app(PaymentAutomationService::class)->autoConfirmIfEligible($order->loadMissing('payment'), 'partial_delivered', [
                'parcel' => $steadfast,
                'trigger_source' => PaymentAutomationService::SOURCE_WEBHOOK,
                'courier' => $steadfast?->courier_driver ?: 'steadfast',
                'status_changed' => (bool) ($automationContext['status_changed'] ?? false),
                'old_normalized_status' => $automationContext['old_normalized_status'] ?? null,
                'raw_status' => $data['status'] ?? 'partial_delivered',
                'normalized_status' => 'partial_delivered',
                'dry_run' => (bool) ($data['bdcm_dry_run'] ?? $data['dry_run'] ?? false),
            ]);

            
            OrderHistory::query()->create([
                'action' => OrderHistoryActionEnum::CONFIRM_ORDER,
                'description' => trans('order_was_verified_by_was_confirmed_by_Steadfast'),
                'order_id' => $order->getKey(),
                'user_id' => 0,
            ]);
    
            
        }

        if($data['status']=="pending"){
            OrderHistory::query()->create([
                'action' => "picked",
                'description' => trans('Changed_status_of_shipping_to:_Picked_by_Steadfast'),
                'order_id' => $order->getKey(),
                'user_id' => 0,
            ]);

            $shipment = $order->shipment;
            $shipment->status = "picked";
            $shipment->save();

        }

        if($data['status']=="cancelled"){


            OrderHistory::query()->create([
                'action' => OrderHistoryActionEnum::CANCEL_ORDER,
                'description' => trans('order_was_verified_by_was_confirmed_by_Steadfast'),
                'order_id' => $order->getKey(),
                'user_id' => 0,
            ]);
            


            $shipment = $order->shipment;
            $shipment->status = OrderHistoryActionEnum::CANCEL_ORDER;
            $shipment->save();


            $order->status = OrderStatusEnum::CANCELED;
            $order->is_confirmed = true;

            $reason = "cancelled Steadfast";
            $reasonDescription = "cancelled by Steadfast";
            
            $order->cancellation_reason = "cancelled Steadfast";
            $order->cancellation_reason_description = "cancelled by Steadfast";
           
            $order->save();

          
    
            event(new OrderCancelledEvent($order, $reason, $reasonDescription));
    
            foreach ($order->products as $orderProduct) {
                $product = $orderProduct->product;
                $product->quantity += $orderProduct->qty;
                $product->save();
    
                if ($product->is_variation) {
                    $originalProduct = $product->original_product;
    
                    if ($originalProduct->id != $product->id) {
                        $originalProduct->quantity += $orderProduct->qty;
                        $originalProduct->save();
                    }
                }
    
                event(new ProductQuantityUpdatedEvent($product));
            }
    
            if ($order->coupon_code && $order->user_id) {
                Discount::getFacadeRoot()->afterOrderCancelled($order->coupon_code, $order->user_id);
            }

        }


        
        
    }

    public function fakeOrderCheck(Request $request)
    {
        // Get phone numbers input and split into an array if provided as a string
        $phoneNumbers = $request->input('number');
        $cms = $request->input('cms');
        $api = $request->input('api');
    
        // Convert phone numbers into an array if a single string is provided
        if (is_string($phoneNumbers)) {
            $phoneNumbers = preg_split('/[,\s]+/', $phoneNumbers, -1, PREG_SPLIT_NO_EMPTY);
        }
    
        // Ensure CMS or API is selected
        if (!$cms && !$api) {
            return response()->json(['status' => false, 'message' => 'Please select at least one option (CMS or API).']);
        }
    
        // Ensure phone numbers are provided
        if (empty($phoneNumbers)) {
            return response()->json(['status' => false, 'message' => 'Phone numbers are required and should be an array or string.']);
        }
    
        $response = ['status' => true, 'data' => []];
    
        foreach ($phoneNumbers as $phoneNumber) {
            $fphoneNumber = PhoneNumber::normalize($phoneNumber);
            $phoneResponse = ['phone' => $fphoneNumber, 'data' => []];
    
            // Handle CMS Data
            if ($cms) {
                $orders = Order::whereHas('shippingAddress', function ($query) use ($fphoneNumber) {
                    $query->where('phone', 'LIKE', '%' . $fphoneNumber);
                })->with('shipment')->where('is_finished', 1)->get();
    
                $groupedOrders = $orders->groupBy(function ($order) {
                    return $order->shipment->shipping_company_name ?: 'Unknown';
                });
    
                $cmsResult = [];
                $cmsTotalOrders = 0;
                $cmsCompletedOrders = 0;
                $cmsCanceledOrders = 0;
    
                foreach ($groupedOrders as $shippingCompanyName => $orders) {
                    $totalOrders = $orders->count();
                    $completedOrders = $orders->where('status', OrderStatusEnum::COMPLETED)->count();
                    $canceledOrders = $orders->where('status', OrderStatusEnum::CANCELED)->count();
    
                    $cmsTotalOrders += $completedOrders + $canceledOrders;
                    $cmsCompletedOrders += $completedOrders;
                    $cmsCanceledOrders += $canceledOrders;
    
                    $cmsResult[] = [
                        'shipping_company_name' => $shippingCompanyName,
                        'total_orders' => $completedOrders + $canceledOrders,
                        'completed_orders' => $completedOrders,
                        'canceled_orders' => $canceledOrders,
                    ];
                }
    
                $cmsSuccessRatio = ($cmsCompletedOrders + $cmsCanceledOrders) > 0
                    ? round(($cmsCompletedOrders / ($cmsCompletedOrders + $cmsCanceledOrders)) * 100, 2)
                    : 0;
    
                $phoneResponse['data']['cms'] = [
                    'orders' => $cmsResult,
                    'overall_stats' => [
                        'overall_total_orders' => $cmsTotalOrders,
                        'overall_completed_orders' => $cmsCompletedOrders,
                        'overall_canceled_orders' => $cmsCanceledOrders,
                        'success_ratio' => $cmsSuccessRatio,
                    ],
                ];
            }
    
            // Handle API Data
            if ($api) {
                // Check if phone number is exactly 11 digits
                if (strlen($fphoneNumber) !== 11) {
                    $phoneResponse['data']['api'] = ['error' => 'Phone number must be exactly 11 digits'];
                } elseif (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
                    $phoneResponse['data']['api'] = ['error' => 'License required. Activate BD Courier Manager to use the bdcourier fraud-check API.'];
                } else {
                    try {
                        $steadfastConfig = SteadfastsConfig::first();
                        $authKey = $steadfastConfig->bdcourier_auth;
    
                        // Check if API is enabled and if authKey exists
                        if (!$steadfastConfig->bdcourier_API || $steadfastConfig->bdcourier_API == 0) {
                            throw new \Exception('bdcourier_API is not enabled. Please enable it in settings.');
                        }
                        if (empty($authKey)) {
                            throw new \Exception('bdcourier Auth key is missing. Please provide it in settings.');
                        }
    
                        // Proceed with API call
                        $apiResponse = $this->getApiData($fphoneNumber, $authKey);
    
                        if (($apiResponse['status'] ?? null) === 'error') {
                            $phoneResponse['data']['api'] = [
                                'error' => $apiResponse['message'] ?? 'Failed to fetch API data.',
                            ];
                        } elseif (($apiResponse['status'] ?? null) === 'success' && is_array($apiResponse['data'] ?? null)) {
                            $phoneResponse['data']['api'] = app(BdcourierResponseNormalizer::class)->normalize($apiResponse);
                        } else {
                            $phoneResponse['data']['api'] = ['error' => 'Failed to fetch API data: ' . json_encode($apiResponse)];
                        }
                    } catch (\Exception $e) {
                        // If an error occurs in the API section, capture it in the 'api' key for that phone number
                        $phoneResponse['data']['api'] = ['error' => $e->getMessage()];
                    }
                }
            }
    
            // Add each phone's result independently
            $response['data'][] = $phoneResponse;
        }

        app(CourierActivityLogger::class)->log('fraud_check', 'fraud', [
            'order_id' => null,
        ], [
            'metadata' => [
                'phone_count' => count($response['data']),
                'cms' => (bool) $cms,
                'api' => (bool) $api,
                'phones' => collect($response['data'])->pluck('phone')->take(10)->values()->all(),
            ],
        ]);
    
        return response()->json($response);
    }
    
    private function getApiData($phoneNumber, $authKey)
    {
        try {
            // Make the POST request using Laravel's Http client
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $authKey, // Use the dynamic auth key
            ])
            // ->withoutVerifying()
            ->post('https://api.bdcourier.com/courier-check', [
                'phone' => $phoneNumber,  // Pass each phone number dynamically
            ]);

            // Check if the request was successful
            if ($response->successful()) {
                // Return the JSON-decoded response
                return $response->json();
            } else {
                // Handle the error response
                return [
                    'status' => 'error',
                    'message' => $response->json('message') ?: 'Failed to fetch API data.',
                    'response' => $response->json(),
                ];
            }

        } catch (\Exception $e) {
            // Handle exceptions such as network errors or connection failures
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    private function syncInventoryPaymentConfirmed(Order $order): void
    {
        if (! is_plugin_active('inventory') || ! class_exists(\HafsaMart\Inventory\Services\OrderInventoryService::class)) {
            return;
        }

        app(\HafsaMart\Inventory\Services\OrderInventoryService::class)->logPaymentConfirmed($order);
    }

    private function syncInventoryDelivered(Order $order): void
    {
        if (! is_plugin_active('inventory') || ! class_exists(\HafsaMart\Inventory\Services\OrderInventoryService::class)) {
            return;
        }

        // checkDeliveredFulfillment() (not logDelivered()) is required here
        // specifically -- this webhookHandler()/orderHistory() path sets
        // order/shipment fields as raw property assignments and never fires
        // ShippingStatusChanged or OrderCompletedEvent, so Inventory's own
        // event listeners (registered in InventoryServiceProvider) can never
        // reach an order that came through this legacy route. This direct
        // call is the only way the deduct_on_confirmation fallback (and its
        // deduction_skipped audit logging for the other 3 modes) ever runs
        // for orders delivered via steadfast/webhook.
        app(\HafsaMart\Inventory\Services\OrderInventoryService::class)->checkDeliveredFulfillment($order, 'webhook:steadfast_legacy');
    }

    public function check_balance()
    {
        try {
            // Attempt to get the current balance
            $response = $this->courierManager->getCurrentBalance();
    
            // Return a successful response
            return $response;
    
        } catch (\Exception $e) {
            // Catch any exception and return the error message
            return [
                'status' => false,
                'message' => 'Error retrieving balance: ' . $e->getMessage()
            ];
        }
    }

}
