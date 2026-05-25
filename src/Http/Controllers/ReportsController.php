<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsCampaign;
use Khairulkabir\Steadfast\Models\CourierSmsCampaignLog;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierTimelineLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\Sms\SmsCampaignMessageService;
use Khairulkabir\Steadfast\Services\Tracking\PublicTrackingService;
use Khairulkabir\Steadfast\Support\OrderContact;

class ReportsController extends BaseController
{
    protected array $couriers = [
        'steadfast' => 'SteadFast',
        'pathao' => 'Pathao',
        'redx' => 'RedX',
        'carrybee' => 'CarryBee',
    ];

    protected array $pendingCourierStatuses = [
        'sent_to_courier',
        'pickup_assigned',
        'picked',
        'hub_received',
        'last_mile_hub',
        'in_transit',
        'out_for_delivery',
        'on_hold',
        'hold',
    ];

    protected array $returnCourierStatuses = [
        'returned',
        'failed',
        'cancelled',
    ];

    public function index(Request $request, PublicTrackingService $tracking)
    {
        $this->pageTitle('Reports');

        $filters = $this->filters($request);
        $config = SteadfastsConfig::query()->firstOrNew();
        $costPerSegment = (float) ($config->sms_campaign_cost_per_segment ?: 0.35);

        return view('plugins/steadfast::reports.index', [
            'filters' => $filters,
            'couriers' => $this->couriers,
            'orderStatuses' => $this->orderStatuses(),
            'courierStatuses' => CourierStatusEnum::labels(),
            'summary' => $this->summary($filters, $costPerSegment),
            'courierPerformance' => $this->courierPerformance($filters),
            'codSummary' => $this->codSummary($filters),
            'smsReport' => $this->smsReport($filters, $costPerSegment),
            'campaignSummary' => $this->campaignSummary($filters),
            'campaigns' => $this->campaignRows($filters),
            'returnFailedOrders' => $this->returnFailedOrders($filters, $tracking),
            'costPerSegment' => $costPerSegment,
            'tracking' => $tracking,
        ]);
    }

    public function export(Request $request)
    {
        abort_unless(auth()->user()?->hasPermission('steadfast.reports.export'), 403);

        $filters = $this->filters($request);
        $section = $request->input('section', 'all');
        $config = SteadfastsConfig::query()->firstOrNew();
        $costPerSegment = (float) ($config->sms_campaign_cost_per_segment ?: 0.35);

        app(CourierActivityLogger::class)->log('export_report', 'reports', null, [
            'report_type' => $section,
            'filters' => $filters,
        ]);

        $callback = function () use ($filters, $section, $costPerSegment): void {
            $handle = fopen('php://output', 'w');

            if (in_array($section, ['all', 'courier-performance'], true)) {
                $this->writeCourierPerformanceCsv($handle, $filters);
            }

            if (in_array($section, ['all', 'cod-summary'], true)) {
                $this->writeCodSummaryCsv($handle, $filters);
            }

            if (in_array($section, ['all', 'sms-cost'], true)) {
                $this->writeSmsReportCsv($handle, $filters, $costPerSegment);
            }

            if (in_array($section, ['all', 'campaigns'], true)) {
                $this->writeCampaignCsv($handle, $filters);
            }

            if (in_array($section, ['all', 'returns'], true)) {
                $this->writeReturnFailedCsv($handle, $filters);
            }

            fclose($handle);
        };

        return Response::streamDownload($callback, 'bd-courier-reports-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    protected function summary(array $filters, float $costPerSegment): array
    {
        $ordersQuery = $this->orderQuery($filters);
        $courierRows = $this->courierQuery($filters)->with('order')->get();
        $smsReport = $this->smsReport($filters, $costPerSegment);

        return [
            'total_orders' => (clone $ordersQuery)->count(),
            'sent_to_courier' => $courierRows->filter(fn (Steadfast $row) => $this->isSent($row))->count(),
            'delivered' => $courierRows->where('courier_status', CourierStatusEnum::Delivered->value)->count(),
            'returned' => $courierRows->whereIn('courier_status', [CourierStatusEnum::Returned->value, CourierStatusEnum::Cancelled->value])->count(),
            'failed' => $courierRows->where('courier_status', CourierStatusEnum::Failed->value)->count(),
            'pending_cod' => $this->sumCod($courierRows->filter(fn (Steadfast $row) => in_array($this->normalizedStatus($row), $this->pendingCourierStatuses, true))),
            'delivered_cod' => $this->sumCod($courierRows->filter(fn (Steadfast $row) => $this->normalizedStatus($row) === CourierStatusEnum::Delivered->value)),
            'sms_cost' => $smsReport['estimated_cost'],
        ];
    }

    protected function courierPerformance(array $filters): array
    {
        $rows = [];

        foreach ($this->couriers as $code => $label) {
            $query = $this->courierQuery(array_merge($filters, ['courier' => $code]));
            $totalSent = (clone $query)->where('steadfast_is_sent', true)->count();
            $delivered = (clone $query)->where('courier_status', CourierStatusEnum::Delivered->value)->count();
            $inTransit = (clone $query)->whereIn('courier_status', [
                CourierStatusEnum::Picked->value,
                CourierStatusEnum::HubReceived->value,
                CourierStatusEnum::InTransit->value,
                CourierStatusEnum::LastMileHub->value,
            ])->count();
            $outForDelivery = (clone $query)->where('courier_status', CourierStatusEnum::OutForDelivery->value)->count();
            $returned = (clone $query)->whereIn('courier_status', [
                CourierStatusEnum::Returned->value,
                CourierStatusEnum::Cancelled->value,
            ])->count();
            $failed = (clone $query)->where('courier_status', CourierStatusEnum::Failed->value)->count();

            $rows[] = [
                'courier' => $label,
                'total_sent' => $totalSent,
                'delivered' => $delivered,
                'in_transit' => $inTransit,
                'out_for_delivery' => $outForDelivery,
                'returned' => $returned,
                'failed' => $failed,
                'delivery_rate' => $totalSent > 0 ? round(($delivered / $totalSent) * 100, 2) : 0,
                'return_rate' => $totalSent > 0 ? round(($returned / $totalSent) * 100, 2) : 0,
            ];
        }

        return $rows;
    }

    protected function codSummary(array $filters): array
    {
        $rows = $this->courierQuery($filters)->with('order')->get();
        $chargeColumn = collect(['delivery_charge', 'courier_charge'])
            ->first(fn (string $column) => Schema::hasColumn('steadfasts', $column));
        $courierCharge = $chargeColumn ? (float) $this->courierQuery($filters)->sum($chargeColumn) : null;
        $deliveredCod = $this->sumCod($rows->filter(fn (Steadfast $row) => $this->normalizedStatus($row) === CourierStatusEnum::Delivered->value));

        return [
            'total_cod' => $this->sumCod($rows),
            'delivered_cod' => $deliveredCod,
            'pending_cod' => $this->sumCod($rows->filter(fn (Steadfast $row) => in_array($this->normalizedStatus($row), $this->pendingCourierStatuses, true))),
            'returned_cod' => $this->sumCod($rows->filter(fn (Steadfast $row) => in_array($this->normalizedStatus($row), [CourierStatusEnum::Returned->value, CourierStatusEnum::Cancelled->value], true))),
            'failed_cod' => $this->sumCod($rows->filter(fn (Steadfast $row) => $this->normalizedStatus($row) === CourierStatusEnum::Failed->value)),
            'partial_delivered_cod' => $this->sumCod($rows->filter(fn (Steadfast $row) => $this->normalizedStatus($row) === CourierStatusEnum::PartialDelivered->value)),
            'courier_charge' => $courierCharge,
            'net_receivable' => $courierCharge === null ? null : max(0, $deliveredCod - $courierCharge),
        ];
    }

    protected function smsReport(array $filters, float $costPerSegment): array
    {
        $query = $this->smsLogQuery($filters);
        $logs = (clone $query)->get(['status_key', 'status', 'message']);
        $campaignKeys = ['campaign', 'campaign_test', 'campaign_smoke_test'];
        $sentStatuses = ['queued', 'sent', 'delivered'];
        $segmentService = app(SmsCampaignMessageService::class);
        $segments = $logs
            ->filter(fn (CourierSmsLog $log) => in_array((string) $log->status, $sentStatuses, true))
            ->sum(fn (CourierSmsLog $log) => $segmentService->segmentCount((string) $log->message));

        return [
            'total_sms_sent' => $logs->whereIn('status', $sentStatuses)->count(),
            'courier_sms_sent' => $logs
                ->filter(fn (CourierSmsLog $log) => in_array((string) $log->status, $sentStatuses, true)
                    && ! in_array((string) $log->status_key, array_merge($campaignKeys, ['tracking_otp']), true))
                ->count(),
            'tracking_otp_sms_sent' => $logs
                ->filter(fn (CourierSmsLog $log) => in_array((string) $log->status, $sentStatuses, true)
                    && (string) $log->status_key === 'tracking_otp')
                ->count(),
            'campaign_sms_sent' => $logs
                ->filter(fn (CourierSmsLog $log) => in_array((string) $log->status, $sentStatuses, true)
                    && in_array((string) $log->status_key, $campaignKeys, true))
                ->count(),
            'sms_failed' => $logs->where('status', 'failed')->count(),
            'segments' => $segments,
            'estimated_cost' => round($segments * $costPerSegment, 2),
            'segment_note' => 'Segment estimate used where exact gateway segment count is unavailable.',
        ];
    }

    protected function campaignSummary(array $filters): array
    {
        $query = $this->campaignQuery($filters);

        return [
            'total_campaigns' => (clone $query)->count(),
            'running_campaigns' => (clone $query)->where('status', 'running')->count(),
            'completed_campaigns' => (clone $query)->where('status', 'completed')->count(),
            'total_recipients' => (int) (clone $query)->sum('total_recipients'),
            'campaign_sms_sent' => (int) (clone $query)->sum('sent_count'),
            'campaign_sms_failed' => (int) (clone $query)->sum('failed_count'),
            'campaign_cost' => (float) (clone $query)->sum('estimated_cost'),
        ];
    }

    protected function campaignRows(array $filters): Collection
    {
        return $this->campaignQuery($filters)
            ->latest()
            ->limit(15)
            ->get();
    }

    protected function returnFailedOrders(array $filters, PublicTrackingService $tracking)
    {
        $rows = $this->courierQuery($filters)
            ->with(['order.shippingAddress', 'order.billingAddress', 'order.user'])
            ->whereIn('courier_status', $this->returnCourierStatuses)
            ->latest()
            ->paginate(15, ['*'], 'returns_page')
            ->withQueryString();

        $rows->getCollection()->transform(function (Steadfast $row) use ($tracking) {
            $timeline = CourierTimelineLog::query()
                ->where(function (Builder $query) use ($row): void {
                    $query
                        ->where('order_id', $row->order_id)
                        ->orWhere('tracking_id', $row->tracking_code)
                        ->orWhere('tracking_id', $row->steadfast_consignment_id);
                })
                ->latest('occurred_at')
                ->latest()
                ->first();

            $row->setAttribute('report_reason', $timeline?->description ?: $timeline?->title ?: $row->raw_courier_status ?: '-');
            $row->setAttribute('report_order_url', $this->orderAdminUrl($row->order_id));
            $row->setAttribute('report_phone', $row->order ? OrderContact::phone($row->order) : null);
            $row->setAttribute('report_name', $row->order ? OrderContact::name($row->order) : '');
            $row->setAttribute('report_courier_name', $tracking->courierName($row->courier_driver));

            return $row;
        });

        return $rows;
    }

    protected function filters(Request $request): array
    {
        return [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'courier' => $request->input('courier'),
            'order_status' => $request->input('order_status'),
            'courier_status' => $request->input('courier_status'),
            'district' => $request->input('district'),
        ];
    }

    protected function orderQuery(array $filters): Builder
    {
        $query = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->where('is_finished', 1);

        $this->applyOrderFilters($query, $filters);

        return $query;
    }

    protected function courierQuery(array $filters): Builder
    {
        $query = Steadfast::query()
            ->where('steadfast_is_sent', true);

        $this->applyCourierFilters($query, $filters);

        return $query;
    }

    protected function smsLogQuery(array $filters): Builder
    {
        $query = CourierSmsLog::query();

        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    protected function campaignQuery(array $filters): Builder
    {
        $query = CourierSmsCampaign::query();

        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    protected function applyOrderFilters(Builder $query, array $filters): void
    {
        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if ($filters['order_status']) {
            $query->where('status', $filters['order_status']);
        }

        if ($filters['district']) {
            $district = $filters['district'];
            $query->where(function (Builder $query) use ($district): void {
                $query
                    ->whereHas('shippingAddress', fn (Builder $subQuery) => $this->addressFilter($subQuery, $district))
                    ->orWhereHas('billingAddress', fn (Builder $subQuery) => $this->addressFilter($subQuery, $district));
            });
        }
    }

    protected function applyCourierFilters(Builder $query, array $filters): void
    {
        if ($filters['courier']) {
            $query->where('courier_driver', $filters['courier']);
        }

        if ($filters['courier_status']) {
            $query->where('courier_status', $filters['courier_status']);
        }

        $query->whereHas('order', function (Builder $orderQuery) use ($filters): void {
            $this->applyOrderFilters($orderQuery, $filters);
        });
    }

    protected function addressFilter(Builder $query, string $district): void
    {
        $query
            ->where('city', 'like', '%' . $district . '%')
            ->orWhere('state', 'like', '%' . $district . '%')
            ->orWhere('address', 'like', '%' . $district . '%');
    }

    protected function orderStatuses(): array
    {
        return [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'canceled' => 'Canceled',
            'cancelled' => 'Cancelled',
        ];
    }

    protected function normalizedStatus(Steadfast $row): string
    {
        return strtolower((string) ($row->courier_status ?: CourierStatusEnum::Unknown->value));
    }

    protected function isSent(Steadfast $row): bool
    {
        return (bool) $row->steadfast_is_sent;
    }

    protected function codAmount(Steadfast $row): float
    {
        return (float) ($row->steadfast_amount ?: $row->order?->amount ?: 0);
    }

    protected function sumCod(Collection $rows): float
    {
        return round((float) $rows->sum(fn (Steadfast $row) => $this->codAmount($row)), 2);
    }

    protected function money(float|int|null $amount): string
    {
        if ($amount === null) {
            return 'Not available';
        }

        return 'TK ' . number_format((float) $amount, 2);
    }

    protected function orderAdminUrl(?int $orderId): ?string
    {
        if (! $orderId) {
            return null;
        }

        foreach (['orders.edit', 'ecommerce.orders.edit'] as $route) {
            if (Route::has($route)) {
                return route($route, $orderId);
            }
        }

        return null;
    }

    protected function writeCourierPerformanceCsv($handle, array $filters): void
    {
        fputcsv($handle, ['Courier Performance']);
        fputcsv($handle, ['Courier', 'Total Sent', 'Delivered', 'In Transit', 'Out for Delivery', 'Returned', 'Failed', 'Delivery Rate %', 'Return Rate %']);

        foreach ($this->courierPerformance($filters) as $row) {
            fputcsv($handle, $row);
        }

        fputcsv($handle, []);
    }

    protected function writeCodSummaryCsv($handle, array $filters): void
    {
        fputcsv($handle, ['COD Summary']);
        fputcsv($handle, ['Metric', 'Value']);

        foreach ($this->codSummary($filters) as $metric => $value) {
            fputcsv($handle, [ucwords(str_replace('_', ' ', $metric)), $value ?? 'Not available']);
        }

        fputcsv($handle, []);
    }

    protected function writeSmsReportCsv($handle, array $filters, float $costPerSegment): void
    {
        fputcsv($handle, ['SMS Cost Report']);
        fputcsv($handle, ['Metric', 'Value']);

        foreach ($this->smsReport($filters, $costPerSegment) as $metric => $value) {
            fputcsv($handle, [ucwords(str_replace('_', ' ', $metric)), $value]);
        }

        fputcsv($handle, []);
    }

    protected function writeCampaignCsv($handle, array $filters): void
    {
        fputcsv($handle, ['SMS Campaign Report']);
        fputcsv($handle, ['Campaign Name', 'Recipients', 'Sent', 'Failed', 'Pending', 'Skipped', 'Estimated Cost', 'Status', 'Created At']);

        $this->campaignQuery($filters)->latest()->chunk(100, function (Collection $campaigns) use ($handle): void {
            foreach ($campaigns as $campaign) {
                fputcsv($handle, [
                    $campaign->name,
                    $campaign->total_recipients,
                    $campaign->sent_count,
                    $campaign->failed_count,
                    $campaign->pending_count,
                    $campaign->skipped_count,
                    $campaign->estimated_cost,
                    $campaign->status,
                    optional($campaign->created_at)->toDateTimeString(),
                ]);
            }
        });

        fputcsv($handle, []);
    }

    protected function writeReturnFailedCsv($handle, array $filters): void
    {
        fputcsv($handle, ['Return / Failed Delivery Report']);
        fputcsv($handle, ['Order ID', 'Customer', 'Phone', 'Courier', 'Tracking ID', 'Status', 'COD Amount', 'Last Update', 'Reason']);

        $this->courierQuery($filters)
            ->with(['order.shippingAddress', 'order.billingAddress', 'order.user'])
            ->whereIn('courier_status', $this->returnCourierStatuses)
            ->latest()
            ->limit(1000)
            ->get()
            ->each(function (Steadfast $row) use ($handle): void {
                $timeline = CourierTimelineLog::query()
                    ->where('order_id', $row->order_id)
                    ->latest('occurred_at')
                    ->latest()
                    ->first();

                fputcsv($handle, [
                    $row->order?->code ?: '#' . $row->order_id,
                    $row->order ? OrderContact::name($row->order) : '',
                    $row->order ? OrderContact::phone($row->order) : '',
                    $this->couriers[$row->courier_driver] ?? $row->courier_driver,
                    $row->tracking_code ?: $row->steadfast_consignment_id,
                    $row->courier_status,
                    $this->codAmount($row),
                    optional($row->updated_at)->toDateTimeString(),
                    $timeline?->description ?: $timeline?->title ?: $row->raw_courier_status,
                ]);
            });
    }
}
