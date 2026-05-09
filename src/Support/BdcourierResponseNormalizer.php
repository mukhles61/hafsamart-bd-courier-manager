<?php

namespace Khairulkabir\Steadfast\Support;

class BdcourierResponseNormalizer
{
    public function normalize(array $apiResponse): array
    {
        $apiData = $apiResponse['data'] ?? [];
        $summary = $apiData['summary'] ?? null;
        $couriers = [];
        $totals = [
            'total_parcel' => 0,
            'success_parcel' => 0,
            'cancelled_parcel' => 0,
        ];

        foreach ($apiData as $courierKey => $courierData) {
            if ($courierKey === 'summary' || ! is_array($courierData)) {
                continue;
            }

            $totalOrders = (int) ($courierData['total_parcel'] ?? 0);
            $completedOrders = (int) ($courierData['success_parcel'] ?? 0);
            $canceledOrders = (int) ($courierData['cancelled_parcel'] ?? 0);
            $successRatio = $courierData['success_ratio'] ?? null;

            if ($successRatio === null) {
                $successRatio = $totalOrders > 0
                    ? round(($completedOrders / $totalOrders) * 100, 2)
                    : 0;
            }

            $totals['total_parcel'] += $totalOrders;
            $totals['success_parcel'] += $completedOrders;
            $totals['cancelled_parcel'] += $canceledOrders;

            $couriers[] = [
                'key' => $courierKey,
                'name' => $courierData['name'] ?? ucfirst($courierKey),
                'logo' => $courierData['logo'] ?? null,
                'total_parcel' => $totalOrders,
                'success_parcel' => $completedOrders,
                'cancelled_parcel' => $canceledOrders,
                'success_ratio' => round((float) $successRatio, 2),
            ];
        }

        if (! is_array($summary)) {
            $summary = [];
        }

        $summaryTotal = (int) ($summary['total_parcel'] ?? $totals['total_parcel']);
        $summarySuccess = (int) ($summary['success_parcel'] ?? $totals['success_parcel']);
        $summaryCancelled = (int) ($summary['cancelled_parcel'] ?? $totals['cancelled_parcel']);
        $summaryRatio = $summary['success_ratio'] ?? null;

        if ($summaryRatio === null) {
            $summaryRatio = $summaryTotal > 0
                ? round(($summarySuccess / $summaryTotal) * 100, 2)
                : 0;
        }

        return [
            'couriers' => $couriers,
            'summary' => [
                'total_parcel' => $summaryTotal,
                'success_parcel' => $summarySuccess,
                'cancelled_parcel' => $summaryCancelled,
                'success_ratio' => round((float) $summaryRatio, 2),
            ],
            'reports' => $this->normalizeReports($apiResponse['reports'] ?? []),
        ];
    }

    public function normalizeReports($reports): array
    {
        if (! is_array($reports)) {
            return [];
        }

        return array_values(array_map(function ($report) {
            if (! is_array($report)) {
                return [];
            }

            return [
                'id' => $report['id'] ?? null,
                'name' => $report['name'] ?? 'Unknown',
                'details' => $report['details'] ?? '',
                'created_at' => $report['created_at'] ?? null,
                'courier_logo' => $report['courierLogo'] ?? null,
                'courier_name' => $report['courierName'] ?? 'Unknown courier',
            ];
        }, array_filter($reports, 'is_array')));
    }
}
