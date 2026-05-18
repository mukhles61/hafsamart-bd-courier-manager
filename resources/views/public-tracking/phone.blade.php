@extends('plugins/steadfast::public-tracking.layout')

@section('title', 'Track Your Orders')

@section('content')
    <section class="bdcm-card bdcm-auth-card">
        <div class="bdcm-illustration" aria-hidden="true">
            <div class="bdcm-phone-art"><div class="bdcm-pin"><span></span></div></div>
            <div class="bdcm-truck"></div>
        </div>

        <div class="bdcm-form-area">
            <div class="bdcm-icon-bubble">⌕</div>
            <h1 class="bdcm-title">Track Your Orders</h1>
            <p class="bdcm-subtitle">Enter your mobile number to get started.</p>

            @if (isset($errors) && $errors->any())
                <div class="bdcm-alert">{{ $errors->first() }}</div>
            @endif

            @if (session('success_msg'))
                <div class="bdcm-alert success">{{ session('success_msg') }}</div>
            @endif

            <form method="POST" action="{{ route('steadfast.public-tracking.send-otp') }}">
                @csrf
                <input
                    class="bdcm-input"
                    name="phone"
                    value="{{ old('phone') }}"
                    inputmode="numeric"
                    autocomplete="tel"
                    placeholder="017XXXXXXXX"
                    required
                >
                <button class="bdcm-button" style="width: 100%; margin-top: 16px;" type="submit">Send OTP</button>
            </form>

            <div class="bdcm-note">
                <span>▣</span>
                <span>We will send a 4-digit verification code via SMS to confirm your number.</span>
            </div>
        </div>
    </section>
@endsection
