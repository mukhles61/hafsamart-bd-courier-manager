@extends('plugins/steadfast::public-tracking.layout')

@section('title', 'Verify OTP')

@section('content')
    @php
        $otpLength = max(1, (int) ($config->tracking_otp_length ?? 4));
    @endphp

    <section class="bdcm-card bdcm-auth-card bdcm-otp-card">
        <div class="bdcm-form-area">
            <h1 class="bdcm-title">Verify OTP</h1>
            <p class="bdcm-subtitle">Enter the {{ $otpLength }}-digit code sent to your mobile.</p>
            <div class="bdcm-phone-pill">
                {{ $maskedPhone }}
                <form method="POST" action="{{ route('steadfast.public-tracking.edit-number') }}">
                    @csrf
                    <button class="bdcm-link-button" type="submit">Change Number</button>
                </form>
            </div>

            @if (isset($errors) && $errors->any())
                <div class="bdcm-alert">{{ $errors->first() }}</div>
            @endif

            @if (session('success_msg'))
                <div class="bdcm-alert success">{{ session('success_msg') }}</div>
            @endif

            <form method="POST" action="{{ route('steadfast.public-tracking.verify-otp') }}" id="bdcm-otp-form" data-otp-length="{{ $otpLength }}">
                @csrf
                <input type="hidden" name="otp" id="bdcm-otp-value">
                <div class="bdcm-otp-row">
                    @for ($i = 0; $i < $otpLength; $i++)
                        <input class="bdcm-input bdcm-otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code">
                    @endfor
                </div>
                <div class="bdcm-small-muted" style="text-align: center; margin-bottom: 20px;">
                    Resend code in <strong id="bdcm-countdown">00:60</strong>
                </div>
                <button class="bdcm-button full" type="submit" id="bdcm-otp-submit">Verify & Continue</button>
            </form>

            <form method="POST" action="{{ route('steadfast.public-tracking.send-otp') }}" style="margin-top: 18px; text-align: center;" id="bdcm-resend-form">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">
                <span class="bdcm-small-muted">Didn't receive the code?</span>
                <button class="bdcm-link-button" type="submit" id="bdcm-resend-button" disabled>Resend OTP</button>
            </form>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        (() => {
            const boxes = Array.from(document.querySelectorAll('.bdcm-otp-box'));
            const hidden = document.getElementById('bdcm-otp-value');
            const form = document.getElementById('bdcm-otp-form');
            const submitButton = document.getElementById('bdcm-otp-submit');
            const resendButton = document.getElementById('bdcm-resend-button');
            const countdown = document.getElementById('bdcm-countdown');
            const otpLength = Math.max(1, Number.parseInt(form?.dataset.otpLength || boxes.length || '4', 10));
            const cooldownUntil = @json(optional($cooldownUntil)->timestamp ?? now()->addSeconds((int) ($config->tracking_otp_resend_cooldown ?: 60))->timestamp);
            let isSubmitting = false;

            const syncHidden = () => hidden.value = boxes.map((input) => input.value).join('');

            const setSubmitting = () => {
                isSubmitting = true;
                boxes.forEach((input) => input.readOnly = true);

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.textContent = 'Verifying...';
                }
            };

            const submitIfComplete = () => {
                syncHidden();

                if (! isSubmitting && hidden.value.length === otpLength) {
                    setSubmitting();
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            };

            boxes.forEach((box, index) => {
                box.addEventListener('input', () => {
                    box.value = box.value.replace(/\D/g, '').slice(0, 1);
                    if (box.value && boxes[index + 1]) boxes[index + 1].focus();
                    submitIfComplete();
                });
                box.addEventListener('paste', (event) => {
                    event.preventDefault();
                    const digits = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, otpLength);
                    digits.split('').forEach((digit, digitIndex) => {
                        if (boxes[digitIndex]) boxes[digitIndex].value = digit;
                    });
                    boxes[Math.max(0, Math.min(digits.length, boxes.length) - 1)]?.focus();
                    submitIfComplete();
                });
                box.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && ! box.value && boxes[index - 1]) boxes[index - 1].focus();
                });
            });

            form.addEventListener('submit', (event) => {
                syncHidden();

                if (isSubmitting) {
                    return;
                }

                setSubmitting();
            });
            boxes[0]?.focus();

            const tick = () => {
                const seconds = Math.max(0, cooldownUntil - Math.floor(Date.now() / 1000));
                const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
                const secs = String(seconds % 60).padStart(2, '0');
                countdown.textContent = `${mins}:${secs}`;
                resendButton.disabled = seconds > 0;
                if (seconds > 0) requestAnimationFrame(() => setTimeout(tick, 350));
            };
            tick();
        })();
    </script>
@endsection
