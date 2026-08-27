{{--
  Two admin-facing order notes, shown on the order view/edit screen. Injected
  via ecommerce_order_detail_top (see SteadfastServiceProvider). Stored on
  ec_order_metadata -- no schema change.

    - অ্যাডমিন নোট  : internal only. Never sent to a courier, never printed on
                      the invoice or shipping label.
    - কুরিয়ার নোট  : sent to the courier in the parcel payload so the delivery
                      person sees it -- but still never printed on our invoice
                      or shipping label. Frozen once the parcel has been handed
                      to the courier.
--}}
@php
    $adminNote = steadfast_order_admin_note($order);
    $courierNote = steadfast_order_courier_note($order);
    $courierLocked = (bool) optional(
        \Illuminate\Support\Facades\DB::table('steadfasts')->where('order_id', $order->id)->first()
    )->steadfast_is_sent;
@endphp
<div class="card mt-3 mb-3" id="bdcm-order-notes"
     data-save-url="{{ route('steadfast.orders.notes', $order->id) }}"
     data-courier-locked="{{ $courierLocked ? '1' : '0' }}">
    <div class="bdcm-notes-toggle"
         style="padding:12px 16px; display:flex; align-items:center; justify-content:space-between; cursor:pointer; user-select:none;">
        <div class="d-flex align-items-center gap-3">
            <div style="width:32px; height:32px; background:var(--tblr-primary-lt); border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <x-core::icon name="ti ti-note" class="text-primary" style="font-size:16px;" />
            </div>
            <div>
                <div class="fw-semibold" style="font-size:13px;">অর্ডার নোট</div>
                <div class="text-muted" style="font-size:11px;">অ্যাডমিন নোট (শুধু ভেতরের জন্য) ও কুরিয়ার নোট (কুরিয়ারে যাবে)</div>
            </div>
        </div>
        <x-core::icon name="ti ti-chevron-down" class="bdcm-notes-chevron text-muted" style="font-size:16px; transition:transform 0.2s;" />
    </div>

    <div class="bdcm-notes-body" style="display:none; border-top:1px solid #e6e8ec; padding:16px;">
        <div class="mb-3">
            <label class="form-label" style="font-size:12px;">
                <x-core::icon name="ti ti-lock" style="font-size:12px;" />
                অ্যাডমিন নোট <span class="text-muted">— শুধু অ্যাডমিন প্যানেলে দেখা যাবে</span>
            </label>
            <textarea id="bdcm-admin-note" class="form-control form-control-sm" rows="2"
                      placeholder="ভেতরের ব্যবহারের নোট — ইনভয়েস বা কুরিয়ারে যাবে না">{{ $adminNote }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label" style="font-size:12px;">
                <x-core::icon name="ti ti-truck-delivery" style="font-size:12px;" />
                কুরিয়ার নোট <span class="text-muted">— কুরিয়ারের কাছে যাবে, তবে ইনভয়েস/লেবেলে ছাপা হবে না</span>
            </label>
            <textarea id="bdcm-courier-note" class="form-control form-control-sm" rows="2"
                      placeholder="ডেলিভারি ম্যানের জন্য নির্দেশনা"
                      @if($courierLocked) disabled @endif>{{ $courierNote }}</textarea>
            @if($courierLocked)
                <div class="text-muted mt-1" style="font-size:11px;">
                    অর্ডারটি কুরিয়ারে পাঠানো হয়ে গেছে — কুরিয়ার নোট আর পরিবর্তন করা যাবে না।
                </div>
            @endif
        </div>

        <div id="bdcm-notes-error" class="alert alert-danger py-2 px-3" style="display:none; font-size:12px;"></div>

        <button type="button" class="btn btn-primary btn-sm" id="bdcm-notes-save" style="font-size:12px;">
            <x-core::icon name="ti ti-device-floppy" class="me-1" />নোট সংরক্ষণ করুন
        </button>
    </div>
</div>

<script>
(function () {
    var panel = document.getElementById('bdcm-order-notes');
    if (! panel) {
        return;
    }

    panel.querySelector('.bdcm-notes-toggle').addEventListener('click', function () {
        var body = panel.querySelector('.bdcm-notes-body');
        var chevron = panel.querySelector('.bdcm-notes-chevron');
        var open = body.style.display !== 'none';
        body.style.display = open ? 'none' : 'block';
        chevron.style.transform = open ? '' : 'rotate(180deg)';
    });

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var saveBtn = document.getElementById('bdcm-notes-save');
    var errorBox = document.getElementById('bdcm-notes-error');
    var adminNote = document.getElementById('bdcm-admin-note');
    var courierNote = document.getElementById('bdcm-courier-note');

    saveBtn.addEventListener('click', function () {
        errorBox.style.display = 'none';
        saveBtn.disabled = true;

        $.ajax({
            method: 'POST',
            url: panel.dataset.saveUrl,
            data: {
                _token: csrf,
                admin_note: adminNote.value,
                courier_note: courierNote ? courierNote.value : ''
            },
            success: function (res) {
                saveBtn.disabled = false;
                if (res && res.success) {
                    Botble.showSuccess(res.message);
                } else {
                    Botble.showError((res && res.message) || 'সমস্যা হয়েছে।');
                }
            },
            error: function (xhr) {
                saveBtn.disabled = false;
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'সমস্যা হয়েছে।';
                errorBox.textContent = msg;
                errorBox.style.display = 'block';
            }
        });
    });
})();
</script>
