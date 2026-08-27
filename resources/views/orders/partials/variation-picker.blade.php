{{--
  Shared attribute / variation picker for the two admin order panels
  (orders/product-manager.blade.php + admin/guest-order-panel.blade.php).

  Both panels are plain-JS -- Botble's own <create-order> Vue variation
  picker is a compiled SFC and can't be reused directly -- so the shared
  piece is this single helper. Given a variable parent product it loads its
  sellable variations from steadfast.orders.product-variations and shows an
  inline <select> of the attribute combinations; on confirm it hands back
  { product_id, label, price } for the chosen variation.

  @once: each panel @includes this, only the first include emits the script.
--}}
@once
<script>
(function () {
    'use strict';

    var urlTemplate = @json(route('steadfast.orders.product-variations', ['product' => '__PID__']));

    function escapeHtml(value) {
        var d = document.createElement('div');
        d.textContent = value == null ? '' : String(value);
        return d.innerHTML;
    }

    // Bind a picker to `mount` (an element). Returns { open(parentId, parentName), close() }.
    window.bdcmVariationPicker = function (mount, options) {
        options = options || {};
        var onChoose = options.onChoose || function () {};
        var onCancel = options.onCancel || function () {};

        function close() {
            mount.innerHTML = '';
            mount.style.display = 'none';
        }

        function render(list, parentName) {
            if (! list.length) {
                mount.innerHTML = '<div class="text-danger" style="font-size:12px;">এই পণ্যের কোনো বিক্রয়যোগ্য ভ্যারিয়েশন পাওয়া যায়নি।</div>';
                mount.style.display = 'block';
                return;
            }

            var opts = list.map(function (v, i) {
                var label = (v.label || '').replace(/^\(|\)$/g, '') || ('ভ্যারিয়েশন ' + (i + 1));
                return '<option value="' + i + '"' + (v.in_stock ? '' : ' disabled') + '>' +
                    escapeHtml(label) + ' — ' + Number(v.price).toFixed(2) + ' TK' +
                    (v.in_stock ? '' : ' — স্টক নেই') + '</option>';
            }).join('');

            mount.innerHTML =
                '<div style="border:1px solid #cfe3d0; background:#f6fef7; border-radius:8px; padding:10px; margin-top:8px;">' +
                    '<div class="fw-semibold mb-1" style="font-size:12px;">' + escapeHtml(parentName) + ' — অপশন বাছাই করুন</div>' +
                    '<select class="form-select form-select-sm bdcm-vp-select" style="font-size:12px;">' + opts + '</select>' +
                    '<div class="d-flex gap-2 mt-2">' +
                        '<button type="button" class="btn btn-success btn-sm bdcm-vp-confirm" style="font-size:12px;">এই ভ্যারিয়েশন যোগ করুন</button>' +
                        '<button type="button" class="btn btn-outline-secondary btn-sm bdcm-vp-cancel" style="font-size:12px;">বাতিল</button>' +
                    '</div>' +
                '</div>';
            mount.style.display = 'block';

            var select = mount.querySelector('.bdcm-vp-select');

            // Preselect the default variation when it's sellable.
            list.forEach(function (v, i) {
                if (v.is_default && v.in_stock) {
                    select.value = String(i);
                }
            });

            mount.querySelector('.bdcm-vp-confirm').addEventListener('click', function () {
                var chosen = list[parseInt(select.value, 10)];
                if (! chosen || ! chosen.in_stock) {
                    return;
                }
                close();
                onChoose({ product_id: chosen.product_id, label: chosen.label || '', price: Number(chosen.price) });
            });

            mount.querySelector('.bdcm-vp-cancel').addEventListener('click', function () {
                close();
                onCancel();
            });
        }

        function open(parentProductId, parentName) {
            mount.innerHTML = '<div class="text-muted" style="font-size:12px; margin-top:8px;">ভ্যারিয়েশন লোড হচ্ছে…</div>';
            mount.style.display = 'block';

            fetch(urlTemplate.replace('__PID__', parentProductId), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (json) { render((json && json.data) || [], parentName || ''); })
                .catch(function () {
                    mount.innerHTML = '<div class="text-danger" style="font-size:12px; margin-top:8px;">ভ্যারিয়েশন লোড করা যায়নি।</div>';
                });
        }

        return { open: open, close: close };
    };
})();
</script>
@endonce
