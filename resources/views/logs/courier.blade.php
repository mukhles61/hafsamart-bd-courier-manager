@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bdcm-page { display: grid; gap: 18px; }
        .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bdcm-subtitle { margin-top: 6px; color: #64748b; }
        .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bdcm-card-body { padding: 18px; }
        .bdcm-filter { display: grid; grid-template-columns: 1fr 190px auto auto; gap: 10px; align-items: center; }
        .bdcm-input { width: 100%; min-height: 40px; border: 1px solid #dbe3ef; border-radius: 6px; padding: 8px 12px; }
        .bdcm-table { width: 100%; border-collapse: collapse; }
        .bdcm-table th, .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .bdcm-table th { color: #475569; font-size: 12px; text-transform: uppercase; background: #f8fafc; }
        .bdcm-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
        .bdcm-pill-green { background: #dcfce7; color: #15803d; }
        .bdcm-pill-red { background: #fee2e2; color: #b91c1c; }
        .bdcm-muted { color: #64748b; }
        @media (max-width: 900px) { .bdcm-filter { grid-template-columns: 1fr; } .bdcm-header { display: grid; } .bdcm-card-body { overflow-x: auto; } }
        @media (max-width: 767px) { .bdcm-filter .btn { width: 100%; } .bdcm-table { min-width: 0; } }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">Courier Logs</h1>
                <div class="bdcm-subtitle">Courier dispatch records, consignment IDs, tracking codes, and last known status.</div>
            </div>
            <a class="btn btn-primary" href="{{ route('steadfast.index') }}">Orders Manage</a>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <form class="bdcm-filter" method="GET" action="{{ route('steadfast.logs.courier') }}">
                    <input class="bdcm-input" name="search" value="{{ $search }}" placeholder="Search consignment, tracking, error...">
                    <select class="bdcm-input" name="status">
                        <option value="">All Courier Status</option>
                        @foreach (['pending', 'unknown', 'delivered', 'partial_delivered', 'cancelled', 'returned', 'error'] as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-secondary" href="{{ route('steadfast.logs.courier') }}">Reset</a>
                </form>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <div class="bdcm-table-wrap">
                <table class="bdcm-table bdcm-mobile-card-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>COD</th>
                            <th>Consignment</th>
                            <th>Tracking</th>
                            <th>Status</th>
                            <th>Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($parcels as $parcel)
                            @php($order = $parcel->order)
                            <tr>
                                <td data-label="Time">{{ $parcel->updated_at?->format('d M Y, h:i A') }}</td>
                                <td data-label="Order">{{ $order?->code ?: '#' . $parcel->order_id }}</td>
                                <td data-label="Customer">{{ $order ? \Khairulkabir\Steadfast\Support\OrderContact::name($order) : '-' }}</td>
                                <td data-label="Phone">{{ $order ? \Khairulkabir\Steadfast\Support\OrderContact::phone($order) : '-' }}</td>
                                <td data-label="COD">{{ $parcel->steadfast_amount ? number_format((float) $parcel->steadfast_amount, 2) : '-' }}</td>
                                <td data-label="Consignment">{{ $parcel->steadfast_consignment_id ?: '-' }}</td>
                                <td data-label="Tracking">{{ $parcel->tracking_code ?: '-' }}</td>
                                <td data-label="Status">
                                    @php($logCourierStatus = $parcel->courier_status ?: $parcel->stdf_delivery_status ?: 'pending')
                                    <span class="bdcm-pill {{ in_array($logCourierStatus, ['failed', 'error', 'cancelled', 'returned'], true) ? 'bdcm-pill-red' : 'bdcm-pill-green' }}">
                                        {{ str_replace('_', ' ', $logCourierStatus) }}
                                    </span>
                                </td>
                                <td data-label="Error">{{ $parcel->error ? \Illuminate\Support\Str::limit($parcel->error, 100) : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9">No courier logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                <div class="mt-3">{{ $parcels->links() }}</div>
            </div>
        </div>
    </div>
@endsection
