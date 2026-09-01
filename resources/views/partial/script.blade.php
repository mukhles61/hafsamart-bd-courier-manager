
<script>
function updateDeliveryStatus(orderId, buttonElement) {
    var button = $(buttonElement);
    var statusTextElement = $('#status-text-' + orderId);
        if (button.val() === "cancelled") {
            alert("The product was cancelled.");
        }

    statusTextElement.text('Checking...');
    button.find('i').addClass('fa-spin');

    // Make the AJAX request to update the delivery status
    $.ajax({
        url: '{{ route("steadfast.delivery-status") }}', 
        method: 'POST',
        data: {
            id: orderId,
            _token: '{{ csrf_token() }}' 
        },
        success: function(response) {
            if (response.status) {
                statusTextElement.text(response.delivery_status);
                location.reload();
            } else {
                // Show error in the status text
                statusTextElement.text('Error: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            console.log('Something went wrong: ' + error);
            statusTextElement.text('Error updating status');
        },
        complete: function() {
            // Remove the loading spinner
            button.find('i').removeClass('fa-spin');
        }
    });
}



function showError(id, buttonElement) {
        // Send the order ID via AJAX POST request
        $.ajax({
            url: '{{ route("steadfast.show-error") }}', 
            method: 'POST',
            data: {
                id: id,
                _token: '{{ csrf_token() }}' 
            },
            success: function(response) {
              
                openErrorModal( response.message );
            },
            error: function(xhr, status, error) {
                console.log('Something went wrong: ' + error);
            }
        });
    }

    function openErrorModal(errorMessage) {
    // Create a modal if it doesn't exist
    if ($('#errorModal').length == 0) {
        $('body').append(`
            <div id="errorModal" class="modal">
                <div class="modal-content">
                    <span class="close-button">&times;</span>
                    <div class="modal-body">
                        <pre class="error-message"></pre>
                    </div>
                </div>
            </div>
        `);
    }

    // If errorMessage is a valid JSON, pretty print it
    let formattedMessage;
    try {
        // Parse and pretty print the JSON if it's a valid JSON string
        const parsedJson = JSON.parse(errorMessage);
        formattedMessage = JSON.stringify(parsedJson, null, 4); // Pretty print with 4 spaces
    } catch (e) {
        // If not JSON, just display the error message as-is
        formattedMessage = errorMessage;
    }

    // Set the formatted error message in the modal
    $('.modal-body .error-message').text(formattedMessage);

    // Display the modal with animation
    $('#errorModal').fadeIn();

    // Close the modal when clicking on the close button or outside the modal
    $('.close-button').on('click', function () {
        $('#errorModal').fadeOut();
    });

    // Optional: Close the modal if clicking outside the content
    $(document).on('click', function (event) {
        if ($(event.target).is('#errorModal')) {
            $('#errorModal').fadeOut();
        }

       
    });
}

window.showError = showError;

function handleSteadfastOrderResponse(response, onSuccess, onFailure) {
    const isSuccess = !!(response && response.status);
    const message = response && response.message ? response.message : 'Unexpected response from Steadfast.';

    if (isSuccess) {
        Botble.showSuccess(message);
        if (typeof onSuccess === 'function') {
            onSuccess();
        }
        return;
    }

    Botble.showError(message);
    if (typeof onFailure === 'function') {
        onFailure();
    }
}



var bdcmPendingCourierSend = {
    id: null,
    button: null,
    mode: 'single'
};

function openCourierSendModal(id, buttonElement) {
    bdcmPendingCourierSend.id = id;
    bdcmPendingCourierSend.button = buttonElement;
    bdcmPendingCourierSend.mode = 'single';
    $('#bdcmSendCourierOrderId').val(id);
    $('#bdcmSendCourierModal').modal('show');
}

function openBulkCourierSendModal() {
    var selectedCount = $('input[name="id[]"]:checked').length;

    if (selectedCount === 0) {
        Botble.showError('Please select at least one order to send to courier.');
        return;
    }

    bdcmPendingCourierSend.id = null;
    bdcmPendingCourierSend.button = $('#bdcmBulkSendCourier');
    bdcmPendingCourierSend.mode = 'bulk';
    $('#bdcmSendCourierOrderId').val('');
    $('#bdcmSendCourierModal').modal('show');
}

// This keeps the existing SteadFast send path reusable after courier selection.
function sendAmount(id, buttonElement, courier) {
    // Get the amount for the order
    var amount = $('#amount_' + id).val();
    var button = $(buttonElement); // Get the button element that was clicked
    courier = courier || 'steadfast';

    // Add a loading icon and disable the button
    button.html('<i class="fa fa-spinner fa-spin"></i> Sending...').attr('disabled', true);

    // Send the order ID and amount via AJAX POST request
    $.ajax({
        url: '{{ route('steadfast.create-order') }}', // Your route for sending a single order
        method: 'POST',
        data: {
            ids: [id],
            amounts: [amount],
            courier: courier,
            _token: '{{ csrf_token() }}' // CSRF token for security
        },
        success: function(response) {
            handleSteadfastOrderResponse(response, function () {
                button.html('Success').removeClass('btn-primary').addClass('btn-success-to-steadfast').attr('disabled', true);
                Botble.showSuccess(response.message || 'Order sent to courier successfully.');
                setTimeout(function () {
                    location.reload();
                }, 800);
            }, function () {
                button.html('Send').attr('disabled', false);
            });
        },
        error: function(xhr, status, error) {
            console.log('Something went wrong: ' + error);
            var errorMessage = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Something went wrong while sending the order.';
            Botble.showError(errorMessage);
            // Re-enable the button and restore text
            button.html('Send').attr('disabled', false);
        }
    });
}

function showBulkChange(){


            var ids = [];
            $('input[name="id[]"]:checked').each(function() {
                ids.push($(this).val());
            });

            // Check if any orders are selected and a status is chosen
            if (ids.length === 0) {
                alert('Please select at least one order.');
                return;
            }



            $('.modal-bulk-changed-items').modal('show');
}




$(document).ready(function () {

    var bdcmTimelinePayloads = [];

    function timelineTone(status) {
        switch (String(status || '').toLowerCase()) {
            case 'delivered':
            case 'sms_sent':
                return { icon: 'fa fa-check', className: 'bdcm-status-green' };
            case 'failed':
            case 'returned':
            case 'cancelled':
                return { icon: 'fa fa-times', className: 'bdcm-status-red' };
            case 'out_for_delivery':
            case 'on_hold':
                return { icon: 'fa fa-truck', className: 'bdcm-status-orange' };
            case 'in_transit':
            case 'sent_to_courier':
            case 'sms_queued':
                return { icon: 'fa fa-paper-plane', className: 'bdcm-status-blue' };
            case 'picked':
            case 'hub_received':
                return { icon: 'fa fa-box', className: 'bdcm-status-purple' };
            case 'partial_delivered':
                return { icon: 'fa fa-adjust', className: 'bdcm-status-amber' };
            default:
                return { icon: 'fa fa-history', className: 'bdcm-status-slate' };
        }
    }

    function renderTimelineItem(item, index) {
        var tone = timelineTone(item.normalized_status || item.event_key);
        var statusLabel = item.normalized_status ? String(item.normalized_status).replace(/_/g, ' ') : '-';
        var payloadButton = item.payload_json
            ? '<button type="button" class="bdcm-timeline-payload" data-payload-index="' + index + '">View Payload</button>'
            : '';

        return '<div class="bdcm-timeline-item">'
            + '<span class="bdcm-timeline-icon"><i class="' + tone.icon + '"></i></span>'
            + '<div class="bdcm-timeline-card">'
            + '<div class="bdcm-timeline-head">'
            + '<div><div class="bdcm-timeline-title">' + escapeHtml(item.title || '-') + '</div>'
            + '<div class="bdcm-timeline-description">' + escapeHtml(item.description || '') + '</div></div>'
            + '<div class="bdcm-timeline-time">' + escapeHtml(item.occurred_at || '-') + '<br><span class="text-muted">' + escapeHtml(item.occurred_at_human || '') + '</span></div>'
            + '</div>'
            + '<div class="bdcm-timeline-meta">'
            + '<span class="bdcm-timeline-chip"><i class="fa fa-truck"></i>' + escapeHtml(item.courier || '-') + '</span>'
            + '<span class="bdcm-timeline-chip"><i class="fa fa-barcode"></i>' + escapeHtml(item.tracking_id || '-') + '</span>'
            + '<span class="bdcm-timeline-chip"><i class="fa fa-bolt"></i>' + escapeHtml(item.source || '-') + '</span>'
            + '<span class="bdcm-status-badge ' + tone.className + '">' + escapeHtml(statusLabel) + '</span>'
            + (item.raw_status ? '<span class="bdcm-timeline-chip" title="Raw courier status"><i class="fa fa-code"></i>' + escapeHtml(item.raw_status) + '</span>' : '')
            + payloadButton
            + '</div>'
            + '</div>'
            + '</div>';
    }

    $('#bdcmTimelineModal').on('show.bs.modal', function (event) {
        var trigger = $(event.relatedTarget);
        var timelineUrl = trigger.data('timeline-url');

        bdcmTimelinePayloads = [];
        $('#bdcmTimelineOrderCode').text(trigger.data('order-code') || '');
        $('#bdcmTimelineLoading').show();
        $('#bdcmTimelineContent').hide();
        $('#bdcmTimelineList').html('');

        if (!timelineUrl) {
            $('#bdcmTimelineLoading').hide();
            $('#bdcmTimelineContent').show();
            $('#bdcmTimelineList').html('<div class="bdcm-timeline-empty">Timeline URL is missing.</div>');
            return;
        }

        $.ajax({
            url: timelineUrl,
            method: 'GET',
            success: function (response) {
                if (!response.status || !response.data) {
                    $('#bdcmTimelineList').html('<div class="bdcm-timeline-empty">Timeline could not be loaded.</div>');
                    return;
                }

                var data = response.data;
                var order = data.order || {};
                var courier = data.courier || {};
                var timeline = data.timeline || [];

                $('#bdcmTimelineOrderCode').text(order.code || '');
                $('#bdcmTimelineCustomer').text(order.customer || '-');
                $('#bdcmTimelinePhone').text(order.phone || '-');
                $('#bdcmTimelineCourier').text(courier.name || '-');
                $('#bdcmTimelineTracking').text(courier.tracking_id || '-');
                $('#bdcmTimelineFullOrderLink').attr('href', order.edit_url || '#');

                if (!timeline.length) {
                    $('#bdcmTimelineList').html('<div class="bdcm-timeline-empty">No courier timeline events yet. New send, sync, webhook, and SMS activity will appear here.</div>');
                    return;
                }

                bdcmTimelinePayloads = timeline.map(function (item) {
                    return item.payload_json || '';
                });

                $('#bdcmTimelineList').html(timeline.map(function (item, index) {
                    return renderTimelineItem(item, index);
                }).join(''));
            },
            error: function () {
                $('#bdcmTimelineList').html('<div class="bdcm-timeline-empty">Timeline request failed.</div>');
            },
            complete: function () {
                $('#bdcmTimelineLoading').hide();
                $('#bdcmTimelineContent').show();
            }
        });
    });

    $(document).on('click', '.bdcm-timeline-payload', function () {
        var payload = bdcmTimelinePayloads[$(this).data('payload-index')] || '';

        try {
            payload = JSON.stringify(JSON.parse(payload), null, 2);
        } catch (e) {
            // Keep the original payload when it is not valid JSON.
        }

        $('#bdcmTimelinePayloadPre').text(payload || 'No payload available.');
        $('#bdcmTimelinePayloadModal').modal('show');
    });

    $('#bdcmOrderQuickViewModal').on('show.bs.modal', function (event) {
        var trigger = $(event.relatedTarget);
        var quickUrl = trigger.data('quick-url');

        $('#bdcmQuickOrderCode').text(trigger.data('order-code') || '');
        $('#bdcmQuickFullOrderLink').attr('href', trigger.data('order-url') || '#');
        $('#bdcmQuickLoading').show();
        $('#bdcmQuickContent').hide();
        $('#bdcmQuickProducts').html('');

        function fillFallback() {
            $('#bdcmQuickCustomer').text(trigger.data('customer') || '-');
            $('#bdcmQuickPhone').text(trigger.data('phone') || '-');
            $('#bdcmQuickAddress').text(trigger.data('address') || '-');
            $('#bdcmQuickDate').text(trigger.data('date') || '-');
            $('#bdcmQuickStatus').text(trigger.data('status') || '-');
            $('#bdcmQuickCourier').text(trigger.data('courier') || '-');
            $('#bdcmQuickDelivery').text(trigger.data('delivery') || '-');
            $('#bdcmQuickConsignment').text(trigger.data('consignment') || '-');
            $('#bdcmQuickTotal').text(trigger.data('total') || '-');
            $('#bdcmQuickPayment').text('-');
            $('#bdcmQuickShipping').text('-');
            $('#bdcmQuickProducts').html('<div class="bdcm-order-modal-field">Product details could not be loaded.</div>');
        }

        if (!quickUrl) {
            fillFallback();
            $('#bdcmQuickLoading').hide();
            $('#bdcmQuickContent').show();
            return;
        }

        $.ajax({
            url: quickUrl,
            method: 'GET',
            success: function (response) {
                if (!response.status || !response.data) {
                    fillFallback();
                    return;
                }

                var data = response.data;
                $('#bdcmQuickOrderCode').text(data.code || '');
                $('#bdcmQuickFullOrderLink').attr('href', data.edit_url || '#');
                $('#bdcmQuickCustomer').text((data.customer && data.customer.name) || '-');
                $('#bdcmQuickPhone').text((data.customer && data.customer.phone) || '-');
                $('#bdcmQuickAddress').text((data.customer && data.customer.address) || '-');
                $('#bdcmQuickDate').text((data.order && data.order.created_at) || '-');
                $('#bdcmQuickStatus').text((data.order && data.order.status) || '-');
                $('#bdcmQuickCourier').text((data.courier && data.courier.name) || '-');
                $('#bdcmQuickDelivery').text((data.courier && data.courier.delivery_status) || '-');
                $('#bdcmQuickConsignment').text((data.courier && data.courier.consignment_id) || '-');
                $('#bdcmQuickTotal').text((data.order && data.order.total) || '-');
                $('#bdcmQuickPayment').text(((data.payment && data.payment.method) || '-') + ' / ' + ((data.payment && data.payment.status) || '-'));
                $('#bdcmQuickShipping').text(((data.shipping && data.shipping.method) || '-') + ' / COD ' + ((data.shipping && data.shipping.cod_amount) || '-'));

                var productsHtml = '';
                (data.products || []).forEach(function (product) {
                    productsHtml += '<div class="bdcm-order-product">'
                        + '<img src="' + escapeHtml(product.image || '') + '" alt="">'
                        + '<div><div class="bdcm-order-product-name">' + escapeHtml(product.name || '-') + '</div>'
                        + '<div class="bdcm-order-product-meta">SKU: ' + escapeHtml(product.sku || '-') + ' | Qty: ' + escapeHtml(product.quantity || 0) + ' | Price: ' + escapeHtml(product.price || '-') + '</div></div>'
                        + '<div class="bdcm-order-total-box">' + escapeHtml(product.total || '-') + '</div>'
                        + '</div>';
                });

                $('#bdcmQuickProducts').html(productsHtml || '<div class="bdcm-order-modal-field">No products found.</div>');
            },
            error: function () {
                fillFallback();
            },
            complete: function () {
                $('#bdcmQuickLoading').hide();
                $('#bdcmQuickContent').show();
            }
        });
    });

    $(document).on('click', '.bdcm-courier-option:not(.is-disabled)', function () {
        var courier = $(this).data('courier');

        $('#bdcmSendCourierModal').modal('hide');

        if (bdcmPendingCourierSend.mode === 'bulk') {
            sendBulkCourier(courier);
            return;
        }

        if (!bdcmPendingCourierSend.id || !bdcmPendingCourierSend.button) {
            Botble.showError('Please select an order first.');
            return;
        }

        sendAmount(bdcmPendingCourierSend.id, bdcmPendingCourierSend.button, courier);
    });


    function updateSelectedActionsBar() {
        var selectedCount = $('input[name="id[]"]:checked').length;

        $('#bdcmSelectedCount').text(selectedCount);
        $('#bdcmSelectedActions').toggleClass('is-visible', selectedCount > 0);
    }

    $('.table-check-all').on('change', function () {
        var isChecked = $(this).is(':checked'); // Check if "Select All" is checked
        $('input[name="id[]"]').prop('checked', isChecked); // Select or deselect all checkboxes
        updateSelectedActionsBar();
    });

    $(document).on('change', 'input[name="id[]"]', function () {
        var totalRows = $('input[name="id[]"]').length;
        var selectedRows = $('input[name="id[]"]:checked').length;

        $('.table-check-all').prop('checked', totalRows > 0 && totalRows === selectedRows);
        updateSelectedActionsBar();
    });

    $('#bdcmBulkSendCourier').on('click', function () {
        openBulkCourierSendModal();
    });

    $('#bdcmBulkFraudCheck').on('click', function () {
        $('#bulkCourierCheck').trigger('click');
    });

    $('#bdcmBulkPrintLabel').on('click', function () {
        bulkprint(this);
    }).attr('data-type', 'label');

    $('#bdcmBulkPrintInvoice').on('click', function () {
        bulkprint(this);
    });

    $(document).on('click', '.bdcm-coupon-print-link', function (event) {
        event.preventDefault();
        openBdcmCouponPrintModal({
            mode: 'single',
            orderId: $(this).data('order-id'),
            context: $(this).data('print-context'),
            printUrl: $(this).attr('href')
        });
    });

    updateSelectedActionsBar();

    // Handle "Send to Steadfast" bulk action
    function sendBulkCourier(courier) {
        var ids = [];
        var amounts = [];
        var button = $(bdcmPendingCourierSend.button);
        courier = courier || 'steadfast';

        // Loop through only selected checkboxes
        $('input[name="id[]"]:checked').each(function () {
            var id = $(this).val(); // Get the ID of the selected order
            var amount = $('#amount_' + id).val(); // Get the corresponding amount for the selected order
            ids.push(id); // Push the ID to the array
            amounts.push(amount); // Push the amount to the array
        });

        console.log(JSON.stringify(ids));
        console.log(JSON.stringify(amounts));

        // If no checkboxes are selected, show an alert and exit
        if (ids.length === 0) {
            Botble.showError('Please select at least one order to send to courier.');
            return;
        }

        button.attr('disabled', true).data('original-html', button.html()).html('<i class="fa fa-spinner fa-spin"></i> Sending');

        // Send the selected IDs and amounts via AJAX POST request
        $.ajax({
            url: '{{ route('steadfast.create-order') }}', // Your route for bulk orders
            method: 'POST',
            data: {
                ids: ids,
                amounts: amounts,
                courier: courier,
                _token: '{{ csrf_token() }}' // CSRF token for security
            },
            success: function(response) {
                handleSteadfastOrderResponse(response, function () {
                    setTimeout(function () {
                        location.reload();
                    }, 800);
                });
            },
            error: function(xhr, status, error) {
                console.log('Something went wrong: ' + error);
                var errorMessage = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Something went wrong while sending the selected orders.';
                Botble.showError(errorMessage);
            },
            complete: function () {
                button.attr('disabled', false).html(button.data('original-html') || '<i class="fa fa-shipping-fast"></i> Send Courier');
            }
        });
    }

    $('#bulkSendToSteadfast').on('click', function () {
        openBulkCourierSendModal();
    });

    $('#bulkCourierCheck').on('click', function () {
        var phoneNumbers = [];

        // Loop through only selected checkboxes and collect phone numbers
        $('input[name="id[]"]:checked').each(function () {
            var phone = $(this).data('phone'); // Get the phone number of the selected order
            if (phone) {
                phoneNumbers.push(phone); // Push the phone number to the array
            }
        });

        // Log the phone numbers for verification
        console.log("Selected phone numbers:", phoneNumbers);

        // If no checkboxes are selected, show an alert and exit
        if (phoneNumbers.length === 0) {
            alert('Please select at least one order for fraud check');
            return;
        }

        // Open the modal
        $('#searchModal').modal('show');

        // Populate the input field with selected phone numbers joined by a comma
        $('#searchInput').val(phoneNumbers.join(', '));

        // Set CMS and API checkbox values based on desired logic
        let cmsChecked = true; // Default CMS checked
        let apiChecked = true; // Default API unchecked

        // Apply checkbox states
        $('#checkBox1').prop('checked', cmsChecked);
        $('#checkBox2').prop('checked', apiChecked);

        // Fetch order data upon modal display
        fetchOrderData(phoneNumbers, cmsChecked ? 1 : 0, apiChecked ? 1 : 0);
    });




// Open modal when button is clicked
$('#openModalBtn').on('click', function () {
    $('#searchModal').modal('show');
});

        // Search input functionality (just for demonstration)
        $('#searchInput').on('input', function () {
            let searchTerm = $(this).val().toLowerCase();
            $('#resultsList li').each(function () {
                let listItem = $(this).text().toLowerCase();
                if (listItem.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
});


var bdcmCouponPrintState = {
    mode: 'single',
    context: 'invoice',
    orderId: null,
    printUrl: null,
    bulkElement: null,
    bulkOrderIds: [],
    bulkResolved: false,
    bulkAssignmentIds: {},
    coupons: [],
    presets: [],
    default_preset_id: null,
    settings: {},
    existingAssignment: null,
    couponManuallyChanged: false,
    initializingCouponModal: false
};

function openBdcmCouponPrintModal(options) {
    bdcmCouponPrintState = Object.assign(bdcmCouponPrintState, options || {});
    $('.bdcm-coupon-bulk-only').toggleClass('d-none', bdcmCouponPrintState.mode !== 'bulk');
    $('.bdcm-coupon-existing').addClass('d-none');
    $('.bdcm-coupon-modal-summary').addClass('d-none').empty();

    $.ajax({
        url: '{{ route('steadfast.coupons.print.options') }}',
        method: 'GET',
        data: {
            order_id: bdcmCouponPrintState.orderId,
            context: bdcmCouponPrintState.context
        },
        success: function (response) {
            if (!response.status || !response.settings || !bdcmSettingEnabled(response.settings.enabled)) {
                continueBdcmPrintWithoutCoupon();
                return;
            }

            bdcmCouponPrintState.coupons = response.coupons || [];
            bdcmCouponPrintState.presets = response.presets || [];
            bdcmCouponPrintState.default_preset_id = response.default_preset_id || null;
            bdcmCouponPrintState.settings = response.settings || {};
            bdcmCouponPrintState.existingAssignment = response.existing_assignment || null;

            var popupSetting = bdcmCouponPrintState.context === 'label'
                ? response.settings.show_coupon_label_print_popup
                : response.settings.show_coupon_invoice_print_popup;

            if (!bdcmSettingEnabled(popupSetting)) {
                continueBdcmPrintWithoutCoupon();
                return;
            }

            var couponSelect = $('#bdcmCouponId').empty().append($('<option/>').val('').text('Select coupon'));
            bdcmCouponPrintState.coupons.forEach(function (coupon) {
                couponSelect.append($('<option/>').val(coupon.id).text(coupon.code + ' - ' + (coupon.discount_text || coupon.title || '')));
            });

            var presetSelect = $('#bdcmCouponPreset').empty().append($('<option/>').val('').text('Custom'));
            bdcmCouponPrintState.presets.forEach(function (preset) {
                presetSelect.append($('<option/>').val(preset.id).text(preset.name));
            });

            $('#bdcmCouponUsageLimit')
                .val(bdcmDefaultUsageLimit(response.settings))
                .attr('max', response.settings.maximum_custom_usage_limit || 1000);
            $('#bdcmCouponValidity').val(response.settings.default_validity_days || 30);
            $('#bdcmCouponDuplicateRule').val(response.settings.default_bulk_duplicate_rule || 'use_existing');
            $('#bdcmCouponPrintWithout').toggle(bdcmSettingEnabled(response.settings.allow_print_without_coupon));

            var defaultPreset = bdcmDefaultPreset();
            if (defaultPreset) {
                $('#bdcmCouponPreset').val(defaultPreset.id).trigger('change');
            }

            bdcmCouponPrintState.couponManuallyChanged = false;
            applyBdcmCouponSelectionForDuplicateRule(true);
            updateBdcmExistingCouponPanel();
            updateBdcmCouponPreview(response.preview || '');
            updateBdcmCouponPrimaryButton();
            $('#bdcmCouponPrintModal').modal('show');
        },
        error: function () {
            if (bdcmSettingEnabled(bdcmCouponPrintState.settings.continue_printing_on_coupon_failure) || bdcmSettingEnabled(bdcmCouponPrintState.settings.allow_print_without_coupon)) {
                continueBdcmPrintWithoutCoupon();
                return;
            }

            Botble.showError('Unable to load buyer coupon options.');
        }
    });
}

function bdcmSettingEnabled(value) {
    return value === true || value === 1 || value === '1' || value === 'true';
}

function selectedBdcmCouponValidityDays() {
    var days = parseInt($('#bdcmCouponValidity').val(), 10);

    return days > 0 ? days : 30;
}

function bdcmPositiveInteger(value, fallbackValue) {
    var number = parseInt(value, 10);

    return number > 0 ? number : fallbackValue;
}

function bdcmUsageLimitFromType(usageType, customUsageLimit) {
    if (String(usageType || '1') === 'custom') {
        return bdcmPositiveInteger(customUsageLimit, 1);
    }

    return bdcmPositiveInteger(usageType, 1);
}

function bdcmDefaultUsageLimit(settings) {
    settings = settings || {};

    return bdcmUsageLimitFromType(settings.default_usage_type || '1', settings.default_custom_usage_limit || 1);
}

function selectedBdcmCouponUsageLimit() {
    return bdcmPositiveInteger($('#bdcmCouponUsageLimit').val(), 1);
}

function bdcmFindCouponById(id) {
    if (!id) {
        return null;
    }

    return bdcmCouponPrintState.coupons.find(function (coupon) {
        return String(coupon.id) === String(id);
    }) || null;
}

function bdcmDefaultPreset() {
    // Settings default_preset_id takes priority, then fall back to the is_default column.
    var defaultPresetId = bdcmCouponPrintState.default_preset_id;
    if (defaultPresetId) {
        var byId = bdcmCouponPrintState.presets.find(function (preset) {
            return String(preset.id) === String(defaultPresetId);
        });
        if (byId) {
            return byId;
        }
    }

    return bdcmCouponPrintState.presets.find(function (preset) {
        return bdcmSettingEnabled(preset.is_default);
    }) || null;
}

function bdcmSelectCouponIfAvailable(id) {
    if (!id || !bdcmFindCouponById(id)) {
        return false;
    }

    bdcmCouponPrintState.initializingCouponModal = true;
    $('#bdcmCouponId').val(id);
    bdcmCouponPrintState.initializingCouponModal = false;

    return true;
}

function bdcmFallbackCouponId(preferExisting) {
    var existing = bdcmCouponPrintState.existingAssignment;
    var defaultPreset = bdcmDefaultPreset();

    if (bdcmFindCouponById(bdcmCouponPrintState.settings.default_coupon_id)) {
        return bdcmCouponPrintState.settings.default_coupon_id;
    }

    if (defaultPreset && bdcmFindCouponById(defaultPreset.botble_coupon_id)) {
        return defaultPreset.botble_coupon_id;
    }

    if (preferExisting && existing && bdcmFindCouponById(existing.botble_coupon_id)) {
        return existing.botble_coupon_id;
    }

    return null;
}

function applyBdcmCouponSelectionForDuplicateRule(forceSelection) {
    var existing = bdcmCouponPrintState.existingAssignment;
    var duplicateRule = $('#bdcmCouponDuplicateRule').val() || 'use_existing';
    var targetCouponId = null;

    if (existing && (duplicateRule === 'use_existing' || duplicateRule === 'skip')) {
        targetCouponId = bdcmFindCouponById(existing.botble_coupon_id)
            ? existing.botble_coupon_id
            : bdcmFallbackCouponId(false);

        if (targetCouponId) {
            bdcmSelectCouponIfAvailable(targetCouponId);
        } else {
            $('#bdcmCouponId').val('');
        }

        return;
    }

    if (existing && duplicateRule === 'cancel_existing') {
        if (!bdcmCouponPrintState.couponManuallyChanged || forceSelection) {
            targetCouponId = bdcmFallbackCouponId(true);

            if (targetCouponId) {
                bdcmSelectCouponIfAvailable(targetCouponId);
            } else {
                $('#bdcmCouponId').val('');
            }
        }

        return;
    }

    if (!existing && (!bdcmCouponPrintState.couponManuallyChanged || forceSelection)) {
        targetCouponId = bdcmFallbackCouponId(false);

        if (targetCouponId) {
            bdcmSelectCouponIfAvailable(targetCouponId);
        } else {
            $('#bdcmCouponId').val('');
        }
    }
}

function bdcmExistingCouponUnavailableWarning() {
    var existing = bdcmCouponPrintState.existingAssignment;

    if (!existing || bdcmFindCouponById(existing.botble_coupon_id)) {
        return '';
    }

    return '<br><span class="text-danger">Existing assignment coupon not found or unavailable.</span>';
}

function bdcmCouponPrimaryButtonText() {
    var existing = bdcmCouponPrintState.existingAssignment;
    var duplicateRule = $('#bdcmCouponDuplicateRule').val() || 'use_existing';

    if (!existing) {
        return 'Generate Coupon & Print';
    }

    if (duplicateRule === 'skip') {
        return 'Print Without New Coupon';
    }

    if (duplicateRule === 'cancel_existing') {
        return 'Replace Coupon & Print';
    }

    return 'Print With Existing Coupon';
}

function updateBdcmCouponPrimaryButton() {
    $('#bdcmCouponGeneratePrint').text(bdcmCouponPrimaryButtonText());
}

function updateBdcmExistingCouponPanel() {
    var existing = bdcmCouponPrintState.existingAssignment;

    if (!existing) {
        $('.bdcm-coupon-existing').addClass('d-none');
        $('#bdcmCouponExistingText').empty();
        return;
    }

    var duplicateRule = $('#bdcmCouponDuplicateRule').val() || 'use_existing';
    var actionText = duplicateRule === 'cancel_existing'
        ? 'Action: Existing coupon will be cancelled and replaced.<br>New validity: ' + selectedBdcmCouponValidityDays() + ' day(s)'
        : duplicateRule === 'skip'
            ? 'Action: No new coupon will be generated for this order.'
            : 'Action: Existing coupon will be reused.<br>Remaining: ' + existing.remaining_days + ' day(s)';

    $('#bdcmCouponExistingText').html(
        'Coupon: <strong>' + escapeHtml(existing.coupon_code) + '</strong><br>' +
        'Status: ' + escapeHtml(existing.status) + '<br>' +
        'Usage: ' + escapeHtml(existing.usage) + '<br>' +
        'Valid until: ' + escapeHtml(existing.valid_until || '-') + '<br>' +
        'Remaining: ' + escapeHtml(existing.remaining_days) + ' day(s)<br>' +
        actionText +
        bdcmExistingCouponUnavailableWarning()
    );
    $('.bdcm-coupon-existing').removeClass('d-none');
}

function updateBdcmCouponPreview(fallbackHtml) {
    var existing = bdcmCouponPrintState.existingAssignment;
    var duplicateRule = $('#bdcmCouponDuplicateRule').val() || 'use_existing';
    var previewSkipsExisting = existing && duplicateRule === 'skip';
    var previewUsesExisting = existing && duplicateRule === 'use_existing';
    var previewReplacesExisting = existing && duplicateRule === 'cancel_existing';

    if (previewSkipsExisting) {
        $('#bdcmCouponPreview').html(
            '<strong>Existing coupon assignment found</strong><br>' +
            '<strong>Coupon:</strong> ' + escapeHtml(existing.coupon_code || '-') + '<br>' +
            '<strong>Status:</strong> ' + escapeHtml(existing.status || '-') + '<br>' +
            '<strong>Usage:</strong> ' + escapeHtml(existing.usage || '-') + '<br>' +
            '<strong>Valid until:</strong> ' + escapeHtml(existing.valid_until || '-') + '<br>' +
            '<strong>Remaining:</strong> ' + escapeHtml(existing.remaining_days) + ' day(s)<br>' +
            '<strong>Action:</strong> No new coupon will be generated for this order.' +
            bdcmExistingCouponUnavailableWarning()
        );
        return;
    }

    var selectedCoupon = bdcmCouponPrintState.coupons.find(function (coupon) {
        if (previewUsesExisting) {
            return String(coupon.id) === String(existing.botble_coupon_id);
        }

        return String(coupon.id) === String($('#bdcmCouponId').val());
    });

    if (!selectedCoupon && !previewUsesExisting) {
        $('#bdcmCouponPreview').html(fallbackHtml || 'No coupon selected.');
        return;
    }

    var validityDays = previewUsesExisting ? existing.remaining_days : selectedBdcmCouponValidityDays();
    var usageText = previewUsesExisting ? existing.usage : selectedBdcmCouponUsageLimit() + ' time(s)';
    var showCouponCode = bdcmSettingEnabled(bdcmCouponPrintState.settings.show_coupon_code_on_print);
    $('#bdcmCouponPreview').html(
        (previewUsesExisting ? '<strong>Existing coupon assignment found</strong><br>' : '') +
        (previewReplacesExisting ? '<strong>Existing coupon assignment found</strong><br>' : '') +
        ((showCouponCode || previewUsesExisting || previewReplacesExisting) ? '<strong>Coupon:</strong> ' + escapeHtml(previewUsesExisting ? existing.coupon_code : selectedCoupon.code) + '<br>' : '') +
        '<strong>Discount:</strong> ' + escapeHtml((selectedCoupon && selectedCoupon.discount_text) || '-') + '<br>' +
        '<strong>Usage:</strong> ' + escapeHtml(usageText) + '<br>' +
        '<strong>Validity:</strong> ' + escapeHtml(validityDays) + ' day(s)' + (previewUsesExisting ? ' remaining' : '') + '<br>' +
        (previewUsesExisting ? '<strong>Valid until:</strong> ' + escapeHtml(existing.valid_until || '-') + '<br>' : '') +
        (previewReplacesExisting ? '<strong>Action:</strong> Existing coupon will be cancelled and replaced.<br>' : '') +
        '<strong>Minimum order:</strong> ' + escapeHtml((selectedCoupon && selectedCoupon.minimum_order_amount) || '-') + '<br>' +
        '<strong>Scope:</strong> ' + escapeHtml((selectedCoupon && selectedCoupon.coupon_scope) || '-')
    );
}

$(document).on('change', '#bdcmCouponPreset', function () {
    var preset = bdcmCouponPrintState.presets.find(function (item) {
        return String(item.id) === String($('#bdcmCouponPreset').val());
    });

    if (preset) {
        $('#bdcmCouponId').val(preset.botble_coupon_id);
        $('#bdcmCouponUsageLimit').val(bdcmUsageLimitFromType(preset.usage_type, preset.custom_usage_limit));
        $('#bdcmCouponValidity').val(preset.validity_days);
    }

    var overrideAllowed = bdcmSettingEnabled(bdcmCouponPrintState.settings.allow_override_at_print_time);
    $('#bdcmCouponId, #bdcmCouponUsageLimit, #bdcmCouponValidity').prop('disabled', preset && !overrideAllowed);
    if (preset && !bdcmCouponPrintState.initializingCouponModal) {
        bdcmCouponPrintState.couponManuallyChanged = false;
    }
    applyBdcmCouponSelectionForDuplicateRule(false);
    updateBdcmExistingCouponPanel();
    updateBdcmCouponPreview();
    updateBdcmCouponPrimaryButton();
});

$(document).on('change', '#bdcmCouponId', function () {
    if (!bdcmCouponPrintState.initializingCouponModal) {
        bdcmCouponPrintState.couponManuallyChanged = true;
    }

    if (
        bdcmCouponPrintState.existingAssignment
        && ['use_existing', 'skip'].indexOf($('#bdcmCouponDuplicateRule').val() || 'use_existing') !== -1
    ) {
        applyBdcmCouponSelectionForDuplicateRule(true);
    }

    updateBdcmCouponPreview();
});

$(document).on('change input', '#bdcmCouponUsageLimit, #bdcmCouponValidity', function () {
    updateBdcmExistingCouponPanel();
    updateBdcmCouponPreview();
    updateBdcmCouponPrimaryButton();
});

$(document).on('change', '#bdcmCouponDuplicateRule', function () {
    applyBdcmCouponSelectionForDuplicateRule(false);
    updateBdcmExistingCouponPanel();
    updateBdcmCouponPreview();
    updateBdcmCouponPrimaryButton();
});

$(document).on('click', '#bdcmCouponPrintWithout', function () {
    $('#bdcmCouponPrintModal').modal('hide');
    continueBdcmPrintWithoutCoupon();
});

$(document).on('click', '#bdcmCouponGeneratePrint', function () {
    if (bdcmCouponPrintState.mode === 'bulk') {
        $.ajax({
            url: '{{ route('steadfast.coupons.print.bulk-assign') }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                order_ids: bdcmCouponPrintState.bulkOrderIds,
                botble_coupon_id: $('#bdcmCouponId').val(),
                usage_type: 'custom',
                custom_usage_limit: selectedBdcmCouponUsageLimit(),
                validity_days: $('#bdcmCouponValidity').val(),
                duplicate_rule: $('#bdcmCouponDuplicateRule').val(),
                print_context: bdcmCouponPrintState.context === 'label' ? 'bulk_label' : 'bulk_invoice'
            },
            success: function (response) {
                bdcmCouponPrintState.bulkResolved = true;
                bdcmCouponPrintState.bulkAssignmentIds = response.summary.assignments || {};
                $('.bdcm-coupon-modal-summary').removeClass('d-none').html(
                    'Total selected orders: ' + response.summary.total + '<br>' +
                    'Coupon assigned count: ' + response.summary.assigned + '<br>' +
                    'Existing coupon reused count: ' + response.summary.reused + '<br>' +
                    'Skipped already assigned count: ' + response.summary.skipped_duplicate + '<br>' +
                    'Reassigned count: ' + response.summary.reassigned + '<br>' +
                    'Skipped invalid/missing phone count: ' + response.summary.invalid_phone + '<br>' +
                    'Printed count: ' + response.summary.printed + '<br>' +
                    'Failed count: ' + response.summary.failed
                );
                setTimeout(function () {
                    $('#bdcmCouponPrintModal').modal('hide');
                    bulkprint(bdcmCouponPrintState.bulkElement);
                }, 600);
            },
            error: function (xhr) {
                Botble.showError((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to assign buyer coupons.');
            }
        });
        return;
    }

    $.ajax({
        url: '{{ route('steadfast.coupons.print.assign') }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            order_id: bdcmCouponPrintState.orderId,
            botble_coupon_id: $('#bdcmCouponId').val(),
            usage_type: 'custom',
            custom_usage_limit: selectedBdcmCouponUsageLimit(),
            validity_days: $('#bdcmCouponValidity').val(),
            duplicate_rule: $('#bdcmCouponDuplicateRule').val(),
            print_context: bdcmCouponPrintState.context
        },
        success: function (response) {
            $('#bdcmCouponPrintModal').modal('hide');
            window.open(response.print_url, '_blank');
        },
        error: function (xhr) {
            Botble.showError((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to assign buyer coupon.');
        }
    });
});

function continueBdcmPrintWithoutCoupon() {
    if (bdcmCouponPrintState.mode === 'bulk') {
        bdcmCouponPrintState.bulkResolved = true;
        bdcmCouponPrintState.bulkAssignmentIds = {};
        bulkprint(bdcmCouponPrintState.bulkElement, true);
        return;
    }

    window.open(bdcmCouponPrintState.printUrl + (bdcmCouponPrintState.printUrl.indexOf('?') === -1 ? '?coupon=0' : '&coupon=0'), '_blank');
}



function bulkprint(element) {

        
// Collect selected order IDs
var selectedOrderIds = [];
var invalidOrders = [];

 // Check if the button has a data-type attribute and store its value in `type`
 var type = $(element).data('type') ? $(element).data('type') : null;




 $('input[name="id[]"]:checked').each(function () {
     var checkbox = $(this);
     var consignmentId = String(checkbox.data('consignment-id') || '').trim();
     var isSent = String(checkbox.data('is-sent')) === '1';

     selectedOrderIds.push(checkbox.val());

     if (!isSent || !consignmentId) {
         invalidOrders.push(checkbox.data('order-code') || checkbox.val());
     }
 });

 // Check if any orders are selected
 if (selectedOrderIds.length === 0) {
     alert('Please select at least one order for printing.');
     return;
 }

 if (invalidOrders.length > 0) {
     const orderPreview = invalidOrders.slice(0, 3).join(', ');
     const moreCount = invalidOrders.length - 3;
     const suffix = moreCount > 0 ? ` and ${moreCount} more` : '';

     Botble.showError(`Please send order first before printing invoice or label. Invalid orders: ${orderPreview}${suffix}.`);
     return;
 }

 if (!bdcmCouponPrintState.bulkResolved) {
     openBdcmCouponPrintModal({
         mode: 'bulk',
         context: type === 'label' ? 'label' : 'invoice',
         bulkElement: element,
         bulkOrderIds: selectedOrderIds
     });
     return;
 }

 // AJAX request to fetch and render bulk invoices
 $.ajax({
     url: '{{ route("steadfast.bulk-print-invoice") }}', // Update this to match your route name
     method: 'POST',
     contentType: 'application/json',
     data: JSON.stringify({
         ids: selectedOrderIds, // Pass the selected order IDs
         type: type,
         coupon: Object.keys(bdcmCouponPrintState.bulkAssignmentIds || {}).length ? 1 : 0,
         coupon_assignment_ids: bdcmCouponPrintState.bulkAssignmentIds || {},
         _token: '{{ csrf_token() }}' // CSRF token for security
     }),
     success: function (response) {
         if (response.status) {
             // Open the rendered HTML in a new print window
             var printWindow = window.open('', '_blank');
             printWindow.document.open();
             printWindow.document.write(response.html); // Inject HTML from the response
             printWindow.document.close();
             printWindow.print(); // Trigger print dialog

             
             // Check if type is "label" and apply custom styles for 10x15 cm paper
             if (type === "label") {
                    var style = `
                        <style>
                            @page {
                                size: 10cm 15cm;
                                margin: 0;
                            }
                            body {
                                margin: 0;
                                padding: 0;
                            }
                        </style>
                    `;
                    printWindow.document.head.insertAdjacentHTML('beforeend', style);
                }

                printWindow.print(); // Trigger print dialog
         } else {
             // Display an error message if the request was unsuccessful
             alert(response.message);
         }
     },
     error: function (xhr, status, error) {
         console.error('Error during AJAX request:', error);
         alert('Failed to fetch invoices for printing. Please try again.');
     },
     complete: function () {
         bdcmCouponPrintState.bulkResolved = false;
         bdcmCouponPrintState.bulkAssignmentIds = {};
     }
 });

}




function courierCheck(number){
    $('#searchModal').modal('show');
    let phoneNumber = number;
    let cmsChecked = 1;
    let apiChecked = 1;


    // Set the phone number in the input field
    $('#searchInput').val(phoneNumber);

    // Set both fraud sources as checked
    $('#checkBox1').prop('checked', true);
    $('#checkBox2').prop('checked', true);


   
    fetchOrderData(phoneNumber, cmsChecked, apiChecked);

}



// Function to show the loading icon while making the AJAX request
function showLoadingIcon() {
    $('.result-section').html(`
        <div class="loading-spinner text-center">
           
        </div>
    `);
}

// Function to hide the loading icon
function hideLoadingIcon() {
    $('.loading-spinner').remove();
}

// Function to calculate and update the progress bar
function updateProgressBar(cmsSuccessRatio, apiSuccessRatio, phoneNumber) {
    const averageSuccessRatio = (cmsSuccessRatio + apiSuccessRatio) / 2;
    const cancelRatio = 100 - averageSuccessRatio;

    const progressBarSuccess = $(`#rsResult-${phoneNumber} .progress-bar.bg-success`);
    const progressBarCancel = $(`#rsResult-${phoneNumber} .progress-bar.bg-danger`);

    // Update the success progress bar
    progressBarSuccess.css('width', `${averageSuccessRatio}%`);
    progressBarSuccess.attr('aria-valuenow', averageSuccessRatio);
    progressBarSuccess.text(`${averageSuccessRatio.toFixed(2)}% success`);

    // Update the cancel progress bar
    progressBarCancel.css('width', `${cancelRatio}%`);
    progressBarCancel.attr('aria-valuenow', cancelRatio);
    progressBarCancel.text(`${cancelRatio.toFixed(2)}% Cancel`);

    // Make the progress bar visible
    $(`#rsResult-${phoneNumber} .progress`).show();
}

function escapeHtml(value) {
    return $('<div>').text(value ?? '').html();
}

function formatRatio(value) {
    const number = Number(value);
    if (Number.isNaN(number)) {
        return '0%';
    }

    return `${number.toFixed(2).replace(/\.00$/, '')}%`;
}

function formatDateTime(value) {
    if (!value) {
        return 'Unknown date';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return escapeHtml(value);
    }

    return date.toLocaleString([], {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function buildResultId(phoneNumber) {
    return `rsResult-${String(phoneNumber || '').replace(/[^a-zA-Z0-9_-]/g, '-')}`;
}

function renderSummaryBadges(summary, isApi = false) {
    if (!summary) {
        return '';
    }

    const totalParcel = summary.total_parcel ?? summary.overall_total_orders ?? 0;
    const successParcel = summary.success_parcel ?? summary.overall_completed_orders ?? 0;
    const cancelledParcel = summary.cancelled_parcel ?? summary.overall_canceled_orders ?? 0;
    const successRatio = summary.success_ratio ?? 0;

    const successRateBanner = isApi
        ? `
            <div class="fraud-success-rate-banner">
                <div class="fraud-success-rate-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4z"></path>
                        <path d="M9.5 12l1.7 1.7 3.3-3.7"></path>
                    </svg>
                </div>
                <div class="fraud-success-rate-content">
                    <div class="fraud-success-rate-title">High Success Rate: ${formatRatio(successRatio)}</div>
                    <div class="fraud-success-rate-text">This customer appears safe based on previous records.</div>
                </div>
            </div>`
        : '';

    return `
        <div class="fraud-summary">
            <span class="fraud-summary-chip fraud-summary-chip-total">Total parcels: ${totalParcel}</span>
            <span class="fraud-summary-chip fraud-summary-chip-success">Success parcels: ${successParcel}</span>
            <span class="fraud-summary-chip fraud-summary-chip-cancel">Cancel parcels: ${cancelledParcel}</span>
        </div>
        ${successRateBanner}`;
}

function renderCmsSection(cmsData) {
    if (!cmsData) {
        return '';
    }

    let rows = '';

    (cmsData.orders || []).forEach(order => {
        rows += `<tr>
            <td>${escapeHtml(order.shipping_company_name)}</td>
            <td>${escapeHtml(order.total_orders)}</td>
            <td>${escapeHtml(order.completed_orders)}</td>
            <td>${escapeHtml(order.canceled_orders)}</td>
        </tr>`;
    });

    if (!rows) {
        rows = '<tr><td colspan="4" class="text-center text-muted">No CMS history found</td></tr>';
    }

    return `
        <div class="p-2 pb-3 cms-section fraud-section-card">
            <h3 class="p-0 m-0">From CMS</h3>
            <div class="fraud-table-wrap">
                <table class="table fraud-table">
                    <thead>
                        <tr>
                            <th>Courier Name</th>
                            <th>Total</th>
                            <th>Success</th>
                            <th>Cancel</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
            ${renderSummaryBadges(cmsData.overall_stats || {})}
        </div>`;
}

function renderApiSection(apiData) {
    if (!apiData) {
        return '';
    }

    if (apiData.error) {
        return `
            <div class="p-2 mt-3 pb-3 api-section fraud-section-card">
                <h3 class="p-0 m-0">From API</h3>
                <div class="alert alert-danger mb-0" role="alert">
                    ${escapeHtml(apiData.error)}
                </div>
            </div>`;
    }

    let courierRows = '';

    (apiData.couriers || []).forEach(courier => {
        const logoHtml = courier.logo
            ? `<img src="${escapeHtml(courier.logo)}" alt="${escapeHtml(courier.name)} logo" class="fraud-courier-logo fraud-courier-logo-horizontal">`
            : `<span class="fraud-courier-fallback-name">${escapeHtml(courier.name)}</span>`;

        courierRows += `<tr>
            <td>
                <div class="fraud-courier-cell fraud-courier-cell-api">
                    ${logoHtml}
                </div>
            </td>
            <td>${escapeHtml(courier.total_parcel)}</td>
            <td>${escapeHtml(courier.success_parcel)}</td>
            <td>${escapeHtml(courier.cancelled_parcel)}</td>
            <td>${formatRatio(courier.success_ratio)}</td>
        </tr>`;
    });

    if (!courierRows) {
        courierRows = '<tr><td colspan="5" class="text-center text-muted">No API courier history found</td></tr>';
    }

    let reportsHtml = `
        <div class="fraud-reports">
            <div class="fraud-reports-header">
                <h4 class="m-0">Fraud Reports</h4>
            </div>
            <div class="fraud-empty-state">No reports found</div>
        </div>`;

    if ((apiData.reports || []).length) {
        let reportCards = '';

        apiData.reports.forEach(report => {
            const reportLogo = report.courier_logo
                ? `<img src="${escapeHtml(report.courier_logo)}" alt="${escapeHtml(report.courier_name)} logo" class="fraud-report-logo">`
                : '';

            reportCards += `
                <article class="fraud-report-card">
                    <div class="fraud-report-top">
                        <div>
                            <h5 class="m-0">${escapeHtml(report.name || 'Unknown')}</h5>
                            <div class="fraud-report-date">${formatDateTime(report.created_at)}</div>
                        </div>
                        <div class="fraud-report-courier">
                            ${reportLogo}
                            <span>${escapeHtml(report.courier_name || 'Unknown courier')}</span>
                        </div>
                    </div>
                    <p class="fraud-report-details">${escapeHtml(report.details || 'No details provided')}</p>
                </article>`;
        });

        reportsHtml = `
            <div class="fraud-reports">
                <div class="fraud-reports-header">
                    <h4 class="m-0">Fraud Reports</h4>
                </div>
                <div class="fraud-reports-grid">${reportCards}</div>
            </div>`;
    }

    return `
        <div class="p-2 mt-3 pb-3 api-section fraud-section-card">
            <h3 class="p-0 m-0">From API</h3>
            <div class="fraud-table-wrap">
                <table class="table fraud-table fraud-table-api">
                    <thead>
                        <tr>
                            <th>Courier</th>
                            <th>Total</th>
                            <th>Success</th>
                            <th>Cancel</th>
                            <th>Ratio</th>
                        </tr>
                    </thead>
                    <tbody>${courierRows}</tbody>
                </table>
            </div>
            ${renderSummaryBadges(apiData.summary || {}, true)}
            ${reportsHtml}
        </div>`;
}

function populateResults(data) {
    $('.result-section').empty();

    data.forEach(phoneData => {
        const phoneNumber = phoneData.phone;
        const phoneDataContent = phoneData.data;
        const resultId = buildResultId(phoneNumber);

        const cmsHtml = renderCmsSection(phoneDataContent.cms);
        const apiHtml = renderApiSection(phoneDataContent.api);

        const resultHtml = `
            <div class="p-3 fraud-result-card" id="${resultId}">
                <div class="fraud-result-header px-2">
                    <h3 class="d-flex">Phone Number: <span class="px-2">${escapeHtml(phoneNumber)}</span></h3>
                </div>
                ${cmsHtml}
                ${apiHtml}
            </div>`;

        $('.result-section').append(resultHtml);
    });

    hideLoadingIcon();
}

function fetchOrderData(phoneNumber, cmsChecked, apiChecked) {
    showLoadingIcon();

    $.ajax({
        url: '{{route('steadfast.fake-order-check')}}',  // Your endpoint here
        method: 'get',
        data: {
            number: phoneNumber,
            cms: cmsChecked ? 1 : 0,  // Pass 1 if checked, else 0
            api: apiChecked ? 1 : 0   // Pass 1 if checked, else 0
        },
        success: function(response) {
            if (response.status) {
                populateResults(response.data);
            } else {
                alert('Error fetching data');
                hideLoadingIcon();
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
        let errorMsg = '';

        // Check if the server returned a JSON response with error details
        if (jqXHR.responseJSON && jqXHR.responseJSON.message) {
            errorMsg = jqXHR.responseJSON.message;
        } else if (textStatus) {
            errorMsg = textStatus;
        } else {
            errorMsg = 'An unexpected error occurred.';
        }

        alert('Failed to fetch data: ' + errorMsg + ' (Error: ' + errorThrown + ')');
        hideLoadingIcon();
    }
    });
}

$('#searchModal').on('hidden.bs.modal', function () {
    $('#searchInput').val(''); // Clear the input field value
    $('#checkBox1').prop('checked', false); // Uncheck the CMS checkbox
    $('#checkBox2').prop('checked', false); // Uncheck the API checkbox
    $('.result-section').empty();  // Clear all result data
});


// Handle search and checkbox functionality
$('#searchBtn').on('click', function() {
    let phoneNumber = $('#searchInput').val();
    let cmsChecked = $('#checkBox1').is(':checked');
    let apiChecked = $('#checkBox2').is(':checked');

    // If neither checkbox is checked, show an alert
    if (!cmsChecked && !apiChecked) {
        alert('Please select at least one option (CMS or API).');
        return;  // Exit the function to prevent API call
    }

    fetchOrderData(phoneNumber, cmsChecked, apiChecked);
});

   



   



</script>


<script>
 function loadCourierBalances() {
    const button = $('#balanceButton');
    const steadfastBalance = $('[data-balance-value="steadfast"]');

    steadfastBalance.text('Loading...');
    button.addClass('loading');

    $.ajax({
      url: '{{route('steadfast.check-amount')}}',
      type: 'get',
      dataType: 'json',
      success: function (response) {
        const balance = response.current_balance ?? response.balance ?? response.data?.current_balance ?? response.data?.balance;

        if (response.status === 200 && balance !== null && balance !== undefined && balance !== '') {
          const numericBalance = Number(balance);
          const formattedBalance = Number.isFinite(numericBalance) ? '\u09F3 ' + numericBalance.toFixed(2) : '\u09F3 ' + balance;
          steadfastBalance.text(formattedBalance);
        } else {
          steadfastBalance.text('Error');
          Botble.showError(response.message || 'Balance data was not returned.');
        }
      },
      error: function (xhr, status, error) {
        steadfastBalance.text('Error');
        Botble.showError('Error retrieving balance: ' + error);
      },
      complete: function () {
        button.removeClass('loading');
      }
    });
  }

 $('#balanceButton').on('click', function (event) {
    event.stopPropagation();
    $('#bdcmBalanceDropdown').toggleClass('is-open');
    $(this).attr('aria-expanded', $('#bdcmBalanceDropdown').hasClass('is-open') ? 'true' : 'false');

    if ($('#bdcmBalanceDropdown').hasClass('is-open') && $('[data-balance-value="steadfast"]').text().trim() === 'Refresh') {
        loadCourierBalances();
    }
  });

 $('#bdcmRefreshBalances').on('click', function (event) {
    event.stopPropagation();
    loadCourierBalances();
  });

 $(document).on('click', function (event) {
    if (!$(event.target).closest('.bdcm-balance-wrap').length) {
        $('#bdcmBalanceDropdown').removeClass('is-open');
        $('#balanceButton').attr('aria-expanded', 'false');
    }
  });
</script>



<script>
function showDropdown(button) {
    // Prevent the main dropdown from closing when clicking the submenu
    event.stopPropagation(); // Stops the click event from propagating to parent elements

    // Use jQuery to select the sibling .dropdown-menu and show it
    $(button).siblings('.dropdown-menu').show(); // This will set the display property to 'block'
}

         // When the reLoad button is clicked
    $('#reLoadButton').on('click', function() {
        location.reload(); // Reload the current page
    });

</script>

<script>
(function () {
    var bdcmDiscountState = {
        orderId: null,
        url: null,
        subTotal: 0,
        shipping: 0,
        currentDiscount: 0,
        row: null,
        // Courier-lock override -- same two-step UX as the native
        // order-edit discount panel: isSent + canOverride come from the
        // trigger button's data-attributes; overrideConfirmed only flips
        // after the user accepts the confirm() dialog, and is what gets
        // sent as override_lock. Reset every time the modal opens so each
        // dispatched-order edit needs its own explicit confirmation.
        isSent: false,
        canOverride: false,
        overrideConfirmed: false
    };

    // Enable/disable the discount inputs + submit as one unit. Used to keep
    // a dispatched order's fields locked until "Unlock editing" is confirmed.
    function bdcmSetDiscountFormEnabled(enabled) {
        $('#bdcmDiscountAmount, #bdcmDesiredTotal, #bdcmShippingAmount, #bdcmDiscountSubmit')
            .prop('disabled', !enabled);
    }

    function bdcmParseNumber(value) {
        var number = parseFloat(value);
        return isNaN(number) ? 0 : number;
    }

    function bdcmRound2(value) {
        return Math.round((bdcmParseNumber(value) + Number.EPSILON) * 100) / 100;
    }

    function bdcmFormatDisplay(value) {
        return bdcmParseNumber(value).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Single source of truth for the preview AND the submitted values, so we always
    // send both discount + shipping (each read straight from its own number input).
    function bdcmRecalcPreview() {
        var shipping = bdcmRound2($('#bdcmShippingAmount').val());
        var discount = bdcmRound2($('#bdcmDiscountAmount').val());

        var maxDiscount = bdcmRound2(bdcmDiscountState.subTotal + shipping);
        if (discount > maxDiscount) {
            discount = maxDiscount;
        }
        if (discount < 0) {
            discount = 0;
        }

        var newTotal = bdcmRound2(bdcmDiscountState.subTotal + shipping - discount);
        if (newTotal < 0) {
            newTotal = 0;
        }

        $('#bdcmDiscountShipping').text('৳ ' + shipping.toFixed(2));
        $('#bdcmDiscountCurrent').text('− ৳ ' + discount.toFixed(2));
        $('#bdcmDiscountNewTotal').text('৳ ' + newTotal.toFixed(2));
        // Don't stomp the desired-total field while the admin is actively typing into
        // it -- this function also runs from #bdcmDesiredTotal's own input handler,
        // and rewriting its value mid-keystroke (e.g. "1" -> "1.00") corrupts typing
        // of any multi-character/decimal amount.
        if (document.activeElement !== document.getElementById('bdcmDesiredTotal')) {
            $('#bdcmDesiredTotal').val(newTotal.toFixed(2));
        }

        return { shipping: shipping, discount: discount, total: newTotal };
    }

    // Reverse direction: admin enters the total they want to actually charge
    // instead of the discount directly (e.g. subtotal 1800, wants to charge
    // 1450 -- discount becomes 350). Recomputes discount and writes it into
    // #bdcmDiscountAmount, which stays the single value actually submitted --
    // nothing new on the backend, same as typing the discount directly.
    $(document).on('input', '#bdcmDesiredTotal', function () {
        var shipping = bdcmRound2($('#bdcmShippingAmount').val());
        var desiredTotal = bdcmRound2($('#bdcmDesiredTotal').val());
        var discount = bdcmRound2(bdcmDiscountState.subTotal + shipping - desiredTotal);

        if (discount < 0) {
            discount = 0;
        }

        $('#bdcmDiscountAmount').val(discount > 0 ? discount.toFixed(2) : '');
        bdcmRecalcPreview();
    });

    // Populate and open the discount modal — mirrors openCourierSendModal pattern.
    $(document).on('click', '.bdcm-discount-btn', function () {
        var isSent = String($(this).data('is-sent')) === '1';
        var canOverride = String($(this).data('can-override')) === '1';

        // Without the override permission a dispatched order stays hard-blocked
        // here exactly as before -- same message, no modal, no unlock path.
        if (isSent && !canOverride) {
            Botble.showError('এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে, ডিসকাউন্ট পরিবর্তন করা যাবে না।');
            return;
        }

        bdcmDiscountState.isSent = isSent;
        bdcmDiscountState.canOverride = canOverride;
        bdcmDiscountState.overrideConfirmed = false;

        bdcmDiscountState.orderId = $(this).data('order-id');
        bdcmDiscountState.url = $(this).data('adjust-url');
        bdcmDiscountState.subTotal = bdcmRound2($(this).data('sub-total'));
        bdcmDiscountState.shipping = bdcmRound2($(this).data('shipping'));
        bdcmDiscountState.currentDiscount = bdcmRound2($(this).data('discount'));
        bdcmDiscountState.row = $(this).closest('tr');

        $('#bdcmDiscountOrderId').val(bdcmDiscountState.orderId);
        $('#bdcmDiscountAmount').val(bdcmDiscountState.currentDiscount > 0 ? bdcmDiscountState.currentDiscount.toFixed(2) : '');
        $('#bdcmShippingAmount').val(bdcmDiscountState.shipping.toFixed(2));
        $('#bdcmDiscountError').addClass('d-none').text('');

        $('#bdcmDiscountSubTotal').text('৳ ' + bdcmDiscountState.subTotal.toFixed(2));

        var adjustedBy = $(this).data('adjusted-by');
        var adjustedAt = $(this).data('adjusted-at');
        if (adjustedBy) {
            $('#bdcmDiscountLastAdjusted').removeClass('d-none')
                .text('সর্বশেষ আপডেট করেছেন: ' + adjustedBy + (adjustedAt ? ' — ' + adjustedAt : ''));
        } else {
            $('#bdcmDiscountLastAdjusted').addClass('d-none').text('');
        }

        bdcmRecalcPreview();
        // bdcmRecalcPreview() pre-fills desired-total with the current computed
        // total -- clear it back to empty right after so the field starts blank
        // on open, letting the admin type a value without an existing 0.00/total
        // getting in the way.
        $('#bdcmDesiredTotal').val('');

        // Dispatched order + override permission: show the lock banner and keep
        // the form disabled until "Unlock editing" is confirmed. Otherwise the
        // modal opens normally with the banner hidden.
        var $lockNotice = $('#bdcmDiscountLockNotice');
        var $unlockBtn = $('#bdcmDiscountUnlockBtn');
        if (isSent) {
            $lockNotice.removeClass('d-none');
            $unlockBtn.prop('disabled', false).html('<i class="fa fa-unlock me-1"></i>Unlock editing');
            bdcmSetDiscountFormEnabled(false);
        } else {
            $lockNotice.addClass('d-none');
            bdcmSetDiscountFormEnabled(true);
        }

        $('#bdcmDiscountModal').modal('show');
    });

    // "Unlock editing" -- identical confirm() text and behaviour to the native
    // order-edit panels (orders/discount-panel.blade.php,
    // orders/product-manager.blade.php). Arms override_lock for this one edit.
    $(document).on('click', '#bdcmDiscountUnlockBtn', function () {
        if (!confirm('This order was already sent to courier. Editing products now may cause a mismatch with what the courier has. Continue?')) {
            return;
        }
        bdcmDiscountState.overrideConfirmed = true;
        $(this).prop('disabled', true).text('Editing unlocked');
        bdcmSetDiscountFormEnabled(true);
    });

    $(document).on('input', '#bdcmDiscountAmount, #bdcmShippingAmount', bdcmRecalcPreview);

    // Submit — combined action sends both discount + shipping in one call (no race).
    $(document).on('click', '#bdcmDiscountSubmit', function () {
        var button = $(this);
        var errorBox = $('#bdcmDiscountError').addClass('d-none').text('');

        // Client-side mirror of the server's two-factor gate: a dispatched
        // order can only be submitted once "Unlock editing" has been
        // confirmed. The authoritative check is still permission +
        // override_lock=1 in OrderDiscountController::adjust().
        if (bdcmDiscountState.isSent && !bdcmDiscountState.overrideConfirmed) {
            errorBox.removeClass('d-none').text('এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে।');
            return;
        }

        var values = bdcmRecalcPreview();

        button.attr('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> আপডেট হচ্ছে...');

        $.ajax({
            url: bdcmDiscountState.url,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                action_type: 'combined',
                discount_amount: values.discount,
                shipping_amount: values.shipping,
                override_lock: bdcmDiscountState.overrideConfirmed ? 1 : 0
            },
            success: function (response) {
                if (!response || !response.success) {
                    errorBox.removeClass('d-none').text((response && response.message) || 'আপডেট ব্যর্থ হয়েছে।');
                    return;
                }

                var newAmount = bdcmParseNumber(response.data.amount);

                // Update the Total cell (display) without reloading the page.
                if (bdcmDiscountState.row && bdcmDiscountState.row.length) {
                    bdcmDiscountState.row.find('td').last().text(bdcmFormatDisplay(newAmount));

                    // Sync the trigger button's data so reopening the modal shows
                    // the saved values instead of the page-load ones.
                    bdcmDiscountState.row.find('.bdcm-discount-btn')
                        .data('discount', bdcmParseNumber(response.data.discount_amount))
                        .data('shipping', bdcmParseNumber(response.data.shipping_amount))
                        .data('adjusted-by', response.data.adjusted_by || '')
                        .data('adjusted-at', response.data.adjusted_at || '');

                    // Flash green so the change is visible.
                    (function (row) {
                        row.addClass('table-success');
                        setTimeout(function () { row.removeClass('table-success'); }, 1500);
                    })(bdcmDiscountState.row);
                }

                // Keep the courier-send hidden amount in sync (raw value, no thousands separator).
                $('#amount_' + bdcmDiscountState.orderId).val(newAmount.toFixed(2));

                if (response.data.adjusted_by) {
                    var line = 'সর্বশেষ আপডেট করেছেন: ' + response.data.adjusted_by + (response.data.adjusted_at ? ' — ' + response.data.adjusted_at : '');
                    $('#bdcmDiscountLastAdjusted').removeClass('d-none').text(line);
                }

                Botble.showSuccess(response.message || 'ডিসকাউন্ট সফলভাবে আপডেট হয়েছে।');
                $('#bdcmDiscountModal').modal('hide');
            },
            error: function (xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'আপডেট ব্যর্থ হয়েছে।';
                errorBox.removeClass('d-none').text(message);
            },
            complete: function () {
                button.attr('disabled', false).text('আপডেট করুন');
            }
        });
    });
})();
</script>

<script>
(function() {
    var csrf = $('meta[name="csrf-token"]').attr('content') || '';
    var currentOrderId = null;
    var confirmUrl = null;
    var confirmPaymentUrl = null;
    var cancelUrl = null;

    // Status badge colors
    function statusBadge(status) {
        var map = {
            'pending':    ['bg-warning-lt text-warning', 'Pending'],
            'processing': ['bg-info-lt text-info', 'Processing'],
            'confirmed':  ['bg-success-lt text-success', 'Confirmed'],
            'canceled':   ['bg-danger-lt text-danger', 'Cancelled'],
            'completed':  ['bg-success-lt text-success', 'Completed'],
        };
        var s = map[status] || ['bg-secondary-lt text-secondary', status];
        return '<span class="badge ' + s[0] + '">' + s[1] + '</span>';
    }

    // Name shown on the "by X" line of a freshly-cancelled row (mirrors the
    // blade, which reads it from the cancel_order history's user).
    var bdcmActionAdminName = @json(auth()->user()?->name ?: 'Admin');

    // Rebuilds the Delivery Status cell's inner markup for the one transition a
    // modal action can cause, matching what dataTable/index.blade.php would
    // render on a full reload -- so no reload is needed to see the new status.
    function bdcmRenderStatusCell(state, opts) {
        opts = opts || {};

        if (state === 'canceled') {
            var reason = opts.reason ? String(opts.reason).trim() : '';
            var by = opts.by ? String(opts.by) : 'Admin';
            return '' +
                '<div class="text-center">' +
                    '<span class="badge bg-danger-lt text-danger bdcm-cancel-badge" style="cursor:pointer;" title="ক্লিক করুন বিস্তারিত দেখতে">' +
                        '<i class="fa fa-times" style="font-size:11px;"></i> বাতিল' +
                    '</span>' +
                    '<div class="bdcm-cancel-detail mt-1" style="display:none; white-space:normal; max-width:140px;">' +
                        (reason ? '<div style="font-size:11px; color:#dc2626;">' + escapeHtml(reason) + '</div>' : '') +
                        '<div style="font-size:10px; color:#6b7280;">by ' + escapeHtml(by) + '</div>' +
                    '</div>' +
                '</div>';
        }

        // 'confirmed' -- non-sent order whose status just went pending -> processing.
        return '' +
            '<span class="status-icon">' +
                '<span class="status-text bdcm-status-badge bdcm-status-blue" id="status-text-' + opts.orderId + '" title="Botble order status">' +
                    '<i class="fa fa-shield-alt"></i> Confirmed' +
                '</span>' +
            '</span>';
    }

    // Push the new status onto the visible row (status cell + the data-* the
    // action / quick-view modals read), without a page reload.
    function bdcmUpdateRowAfterAction(orderId, action, extra) {
        extra = extra || {};

        var $btn = $('.bdcm-order-action-btn[data-order-id="' + orderId + '"]');
        var $row = $btn.closest('tr');
        if (! $row.length) {
            return;
        }

        var $cell = $row.find('.bdcm-order-status-cell');
        var isSent = String($cell.data('is-sent') || $btn.data('is-sent')) === '1';
        var $quick = $row.find('.bdcm-order-quick-link');

        if (action === 'cancel') {
            $btn.attr('data-order-status', 'canceled');
            $quick.attr('data-status', 'canceled');
            if (! isSent) {
                $quick.attr('data-delivery', 'canceled');
            }
            // The cancelled badge replaces the status cell regardless of whether
            // the parcel was already sent -- the blade's $isCancelled branch is
            // sent-independent.
            if ($cell.length) {
                $cell.html(bdcmRenderStatusCell('canceled', { reason: extra.reason, by: bdcmActionAdminName }));
            }
            return;
        }

        // action === 'confirm' (confirm order) or 'confirm-payment'
        if (action === 'confirm-payment') {
            $btn.attr('data-payment-status', 'completed');
            // core only bumps pending -> processing here; reflect that only when
            // the cell is currently showing the pending badge.
            var wasPending = $cell.find('.bdcm-status-amber').length > 0;
            if (! wasPending) {
                return;
            }
        }

        $btn.attr('data-order-status', 'processing');
        $quick.attr('data-status', 'processing');
        if (! isSent) {
            $quick.attr('data-delivery', 'confirmed');
        }

        // A sent order's status cell shows the courier status -- confirming
        // doesn't change that, so only the non-sent cell is rewritten.
        if ($cell.length && ! isSent) {
            $cell.html(bdcmRenderStatusCell('confirmed', { orderId: orderId }));
        }
    }

    // Toggle cancel reason detail on badge click
    $(document).on('click', '.bdcm-cancel-badge', function() {
        $(this).closest('div').find('.bdcm-cancel-detail').toggle();
    });

    // Open modal
    $(document).on('click', '.bdcm-order-action-btn', function() {
        var btn = $(this);
        currentOrderId = btn.data('order-id');
        confirmUrl = btn.data('confirm-url');
        confirmPaymentUrl = btn.data('confirm-payment-url');
        cancelUrl = btn.data('cancel-url');

        $('#bdcm-action-order-code').text(btn.data('order-code'));
        $('#bdcm-action-customer').text(btn.data('customer'));
        $('#bdcm-action-phone').text(btn.data('phone'));
        $('#bdcm-action-order-status').html(statusBadge(btn.data('order-status')));
        $('#bdcm-action-payment-status').html(statusBadge(btn.data('payment-status')));

        // Reset
        $('#bdcm-cancel-form').hide();
        $('#bdcm-action-result').hide().html('');
        $('#bdcm-cancel-reason').val('');
        $('#bdcm-cancel-desc').val('');
        $('#bdcm-cancel-desc-wrap').hide();

        var modal = new bootstrap.Modal(document.getElementById('bdcmOrderActionModal'));
        modal.show();
    });

    // Cancel reason → show description if OTHER
    $(document).on('change', '#bdcm-cancel-reason', function() {
        if ($(this).val() === 'other') {
            $('#bdcm-cancel-desc-wrap').show();
        } else {
            $('#bdcm-cancel-desc-wrap').hide();
            $('#bdcm-cancel-desc').val('');
        }
    });

    // Toggle cancel form
    $('#bdcm-btn-cancel-toggle').on('click', function() {
        $('#bdcm-cancel-form').toggle();
    });

    $('#bdcm-btn-cancel-abort').on('click', function() {
        $('#bdcm-cancel-form').hide();
        $('#bdcm-cancel-reason').val('');
        $('#bdcm-cancel-desc').val('');
        $('#bdcm-cancel-desc-wrap').hide();
    });

    function showResult(success, msg) {
        var cls = success ? 'alert alert-success' : 'alert alert-danger';
        $('#bdcm-action-result').html('<div class="' + cls + ' py-2 px-3 mb-0" style="font-size:13px;">' + msg + '</div>').show();
    }

    function ajaxAction(url, data, onSuccess) {
        $.ajax({
            method: 'POST',
            url: url,
            data: Object.assign({ _token: csrf }, data),
            headers: { 'Accept': 'application/json' },
            success: function(res) {
                if (!res.error) {
                    Botble.showSuccess(res.message || 'সফল হয়েছে।');
                    showResult(true, res.message || 'সফল হয়েছে।');
                    if (onSuccess) onSuccess(res);
                } else {
                    Botble.showError(res.message || 'কিছু একটা সমস্যা হয়েছে।');
                    showResult(false, res.message || 'কিছু একটা সমস্যা হয়েছে।');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'কিছু একটা সমস্যা হয়েছে।';
                Botble.showError(msg);
                showResult(false, msg);
            }
        });
    }

    // Confirm order
    $('#bdcm-btn-confirm-order').on('click', function() {
        var orderId = currentOrderId;
        ajaxAction(confirmUrl, { order_id: orderId }, function() {
            // Update status badge in modal + the row in the table behind it.
            $('#bdcm-action-order-status').html(statusBadge('confirmed'));
            bdcmUpdateRowAfterAction(orderId, 'confirm');
        });
    });

    // Confirm payment
    $('#bdcm-btn-confirm-payment').on('click', function() {
        var orderId = currentOrderId;
        ajaxAction(confirmPaymentUrl, {}, function() {
            $('#bdcm-action-payment-status').html(statusBadge('completed'));
            bdcmUpdateRowAfterAction(orderId, 'confirm-payment');
        });
    });

    // Cancel order — confirm
    $('#bdcm-btn-cancel-confirm').on('click', function() {
        var reason = $('#bdcm-cancel-reason').val();
        if (!reason) {
            showResult(false, 'বাতিলের কারণ বেছে নিন।');
            return;
        }
        var data = {};
        var reasonLabel;
        if (reason.indexOf('custom:') === 0) {
            // Custom reason → submit as 'other' with the reason text as description
            var customText = $('#bdcm-cancel-reason option:selected').data('custom');
            data.cancellation_reason = 'other';
            data.cancellation_reason_description = customText;
            reasonLabel = customText;
        } else if (reason === 'other') {
            var desc = $('#bdcm-cancel-desc').val().trim();
            if (!desc) { showResult(false, 'বিস্তারিত লিখুন।'); return; }
            data.cancellation_reason = 'other';
            data.cancellation_reason_description = desc;
            reasonLabel = desc;
        } else {
            data.cancellation_reason = reason;
            reasonLabel = $('#bdcm-cancel-reason option:selected').text().trim();
        }
        var orderId = currentOrderId;
        ajaxAction(cancelUrl, data, function() {
            $('#bdcm-action-order-status').html(statusBadge('canceled'));
            $('#bdcm-cancel-form').hide();
            bdcmUpdateRowAfterAction(orderId, 'cancel', { reason: reasonLabel });
        });
    });
})();
</script>

