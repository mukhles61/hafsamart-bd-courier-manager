<div class="modal fade" id="bdcmCouponPrintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bdcm-coupon-modal">
            <div class="modal-header">
                <h5 class="modal-title">Print Coupon</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="bdcm-coupon-modal-summary alert alert-info d-none"></div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Add Coupon?</label>
                        <select class="form-select" id="bdcmCouponAdd">
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Preset</label>
                        <select class="form-select" id="bdcmCouponPreset"><option value="">Custom</option></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Existing Botble Coupon</label>
                        <select class="form-select" id="bdcmCouponId"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Usage For This Buyer</label>
                        <select class="form-select" id="bdcmCouponUsage">
                            <option value="1">1 Time</option>
                            <option value="2">2 Times</option>
                            <option value="custom">Custom Times</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Custom Usage Limit</label>
                        <input class="form-control" type="number" min="1" id="bdcmCouponCustomUsage">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Offer Validity Days</label>
                        <input class="form-control" type="number" min="1" id="bdcmCouponValidity">
                    </div>
                    <div class="col-md-6 bdcm-coupon-bulk-only d-none">
                        <label class="form-label">Duplicate Rule</label>
                        <select class="form-select" id="bdcmCouponDuplicateRule">
                            <option value="use_existing">Use existing coupon if already assigned</option>
                            <option value="skip">Skip coupon for already assigned orders</option>
                            <option value="cancel_existing">Cancel existing and assign new coupon</option>
                        </select>
                    </div>
                    <div class="col-md-6 bdcm-coupon-existing d-none">
                        <div class="alert alert-warning mb-0">
                            <strong>Existing coupon assignment found</strong>
                            <div id="bdcmCouponExistingText"></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Preview</label>
                        <div class="bdcm-coupon-print-preview" id="bdcmCouponPreview"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-secondary" id="bdcmCouponPrintWithout">Print Without Coupon</button>
                <button type="button" class="btn btn-primary" id="bdcmCouponGeneratePrint">Generate Coupon & Print</button>
            </div>
        </div>
    </div>
</div>

<style>
    .bdcm-coupon-modal .form-label { font-weight: 700; }
    .bdcm-coupon-print-preview {
        border: 1px dashed #9ca3af;
        border-radius: 8px;
        padding: 12px;
        min-height: 120px;
        max-height: 260px;
        overflow: auto;
        white-space: normal;
        font-family: "Noto Sans Bengali", "Hind Siliguri", "SolaimanLipi", Arial, sans-serif;
        background: #f9fafb;
    }
    @media (max-width: 575px) {
        .bdcm-coupon-modal .modal-footer { align-items: stretch; flex-direction: column; }
        .bdcm-coupon-modal .modal-footer .btn { width: 100%; }
    }
</style>
