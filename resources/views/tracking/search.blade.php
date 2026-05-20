@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::tracking.partials.style')

    <section class="bdcm-track">
        <main class="bdcm-track-shell">
            <div class="bdcm-track-card bdcm-track-auth">
                <div class="bdcm-track-art">
                    <div class="bdcm-track-phone">
                        <div class="bdcm-track-pin"><span></span></div>
                    </div>
                </div>

                <div style="display: grid; align-content: center;">
                    <h1 class="bdcm-track-title">Internal Tracking</h1>
                    <p class="bdcm-track-subtitle">Search customer phone number to view all orders and courier tracking. No OTP required.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <form method="GET" action="{{ route('steadfast.tracking.orders') }}">
                        <input class="bdcm-track-input" type="text" name="phone" value="{{ old('phone') }}" placeholder="017XXXXXXXX" inputmode="tel">
                        <button class="bdcm-track-button" type="submit" style="width: 100%; margin-top: 14px;">
                            <i class="ti ti-search"></i>
                            Search Orders
                        </button>
                    </form>

                    <a class="bdcm-track-button secondary" href="{{ $publicTrackingUrl }}" target="_blank" rel="noopener" style="width: 100%; margin-top: 12px;">
                        Open Public Tracking Page
                    </a>

                    <p class="bdcm-track-note">Staff can search directly. Customer-facing tracking still uses mobile OTP verification.</p>

                    @if($recentSearches->isNotEmpty())
                        <div style="margin-top: 18px;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Recent Searches</strong>
                                <form method="POST" action="{{ route('steadfast.tracking.recent.clear') }}">
                                    @csrf
                                    <button class="btn btn-link btn-sm text-danger p-0" type="submit">Clear</button>
                                </form>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($recentSearches as $item)
                                    <a class="bdcm-status gray" href="{{ route('steadfast.tracking.orders', ['phone' => $item['phone']]) }}">
                                        {{ $item['phone'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </main>
    </section>
@endsection
