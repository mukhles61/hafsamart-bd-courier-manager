<?php

namespace Khairulkabir\Steadfast\Supports;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PDFHelper;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Picqer\Barcode\BarcodeGeneratorSVG;

use Botble\Ecommerce\Facades\EcommerceHelper as EcommerceHelperFacade;
use Botble\Ecommerce\Models\Order;
use Botble\Media\Facades\RvMedia;
use Illuminate\Support\Facades\DB;

use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;
use Khairulkabir\Steadfast\Support\CourierDisplay;
use Khairulkabir\Steadfast\Support\PrintAddressFormatter;

class PrintPDFHelper
{
   

   
    public function getDataForInvoiceTemplate(Order $order): array
    {
        // Fetch company details
        $companyDetails = $this->getCompanyDetails();

        // Fetch customer details from the order
        $customerDetails = $this->getCustomerDetails($order);

        // Fetch order details, including products and other information
        $orderDetails = $this->getOrderDetails($order);

        // Combine all the details into one array for the template
        return array_merge($companyDetails, $customerDetails, $orderDetails);
    }

    /**
     * Get company details.
     *
     * @return array
     */
    protected function getCompanyDetails(): array
    {
        // Fetch the Steadfast configuration from the database
        $steadfastConfig = SteadfastsConfig::first();

        // Check if Steadfast settings are enabled and configured to use as invoice info
        if ($steadfastConfig && $steadfastConfig->enable_disable && $steadfastConfig->use_as_invoice_info) {
            // Fetch details from SteadfastsConfig
            $logo = $steadfastConfig->business_logo;
            $companyName = $steadfastConfig->business_name;
            $companyAddress = $steadfastConfig->business_address;
            $companyPhone = $steadfastConfig->business_number;
            $companyEmail = $steadfastConfig->business_email;
            $terms_Conditions = $steadfastConfig->terms_conditions;
        } else {
            // Fallback to eCommerce settings if SteadfastsConfig is not enabled or not set for invoicing
            $logo = get_ecommerce_setting('company_logo_for_invoicing') ?: (theme_option('logo_in_invoices') ?: theme_option('logo'));
            $companyName = get_ecommerce_setting('company_name_for_invoicing') ?: get_ecommerce_setting('store_name');
            $companyAddress = $this->getCompanyAddress();
            $companyPhone = get_ecommerce_setting('company_phone_for_invoicing') ?: get_ecommerce_setting('store_phone');
            $companyEmail = get_ecommerce_setting('company_email_for_invoicing') ?: get_ecommerce_setting('store_email');
            $terms_Conditions = '';
        }

        // Tax ID is always fetched from eCommerce settings
        $companyTaxId = get_ecommerce_setting('company_tax_id_for_invoicing') ?: get_ecommerce_setting('store_vat_number');
        $printSettings = app(BuyerCouponSettings::class)->all();
        $invoiceLogo = (string) ($printSettings['invoice_header_logo'] ?? '');
        $labelIcon = (string) ($printSettings['label_header_icon'] ?? '');

        return [
            'company_logo' => $logo,
            'company_logo_full_path' => RvMedia::getRealPath($logo),
            'company_name' => $companyName,
            'company_address' => $companyAddress,
            'company_phone' => $companyPhone,
            'company_email' => $companyEmail,
            'company_tax_id' => $companyTaxId,
            'terms_Conditions'=> $terms_Conditions,
            'print_brand_name' => $printSettings['print_brand_name'] ?: ($printSettings['shop_name'] ?? $companyName ?: 'Hafsa Mart Official'),
            'print_website_url' => $printSettings['print_website_url'] ?: ($printSettings['website_url'] ?? 'hafsamart.com'),
            'print_phone' => $printSettings['print_phone'] ?: ($companyPhone ?: '01707931900'),
            'print_address' => $printSettings['print_address'] ?: ($companyAddress ?: 'Sardarpara, Jamalpur Sadar'),
            'invoice_header_logo' => $invoiceLogo,
            'invoice_header_logo_url' => $invoiceLogo ? RvMedia::getImageUrl($invoiceLogo) : '',
            'label_header_icon' => $labelIcon,
            'label_header_icon_url' => $labelIcon ? RvMedia::getImageUrl($labelIcon) : '',
            'show_invoice_logo' => filter_var($printSettings['show_invoice_logo'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'show_label_icons' => filter_var($printSettings['show_label_icons'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'label_paper_size' => in_array(($printSettings['label_paper_size'] ?? '100x150'), ['100x150', 'a6', '80x120'], true)
                ? $printSettings['label_paper_size']
                : '100x150',
        ];
    }


    /** 
     * Get customer details.
     *
     * @param Order $order
     * @return array
     */
    protected function getCustomerDetails(Order $order): array
    {
        $address = $order->shippingAddress;

        // Use billing address if enabled
        if (EcommerceHelperFacade::isBillingAddressEnabled() && $order->billingAddress->id) {
            $address = $order->billingAddress;
        }

        $customerPrintAddressLines = PrintAddressFormatter::lineParts(
            $address->address,
            $address->city_name,
            $address->state_name,
            $address->zip_code
        );

        return [
            'customer_name' => $address->name,
            'customer_email' => $address->email,
            'customer_phone' => $address->phone,
            'customer_address' => $address->address,
            'customer_city' => $address->city_name,
            'customer_state' => $address->state_name,
            'customer_country' => $address->country_name,
            'customer_zip_code' => $address->zip_code,
            'customer_print_address_lines' => $customerPrintAddressLines,
            'customer_print_address' => PrintAddressFormatter::fromAddressParts(
                $address->address,
                $address->city_name,
                $address->state_name,
                $address->zip_code
            ),
        ];
    }

    /**
     * Get order details, including products and payment information.
     *
     * @param Order $order
     * @return array
     */
    protected function getOrderDetails(Order $order): array
    {
        // Fetch products from ec_order_product and join with ec_products for description
        $orderProducts = DB::table('ec_order_product')
            ->where('order_id', $order->id)
            ->join('ec_products', 'ec_order_product.product_id', '=', 'ec_products.id')
            ->select(
                'ec_order_product.qty',
                'ec_order_product.weight',
                'ec_order_product.product_name as order_product_name',
                'ec_order_product.options',
                'ec_order_product.product_options',
                'ec_products.name as product_name',
                'ec_products.description',
                'ec_order_product.price'
            )
            ->get()
            ->map(function ($product) {
                $product->product_name = $product->order_product_name ?: $product->product_name;
                $meta = $this->productSizeColorMeta($product->options, $product->product_options);
                $product->product_size = $meta['size'];
                $product->product_color = $meta['color'];
                $product->product_meta_line = collect([
                    $meta['size'] ? 'Size: ' . $meta['size'] : null,
                    $meta['color'] ? 'Color: ' . $meta['color'] : null,
                ])->filter()->implode('   |   ');

                return $product;
            });

        $totalQuantity = $orderProducts->sum('qty');

        // Fetch courier consignment details from the related parcel model.
        $steadfastDetails = DB::table('steadfasts')->where('order_id', $order->id)->first();
        $courierDriver = CourierDisplay::code($steadfastDetails->courier_driver ?? ($steadfastDetails?->steadfast_is_sent ? 'steadfast' : null));
        $courierName = CourierDisplay::name($courierDriver);
        $consignmentId = $this->courierTrackingId($steadfastDetails);
        $trackingCode = $consignmentId;
        $courierAmount = $steadfastDetails->steadfast_amount ?? 'N/A';

        $qrCode = '';
        $barcodeImage = '';

        if ($steadfastDetails && $consignmentId !== 'N/A') {
           // Generate QR Code
           $renderer = new ImageRenderer(
                new RendererStyle(400),
                new SvgImageBackEnd()
            );

            $writer = new Writer($renderer);
            $qrCode = $writer->writeString($consignmentId);
            $barcodeValue = trim($consignmentId);

            // picqer/php-barcode-generator is required by this plugin's own
            // composer.json (merged into root via wikimedia/composer-merge-plugin)
            // but root `composer install` has never actually pulled it in on
            // every server this plugin runs on -- guard so a missing package
            // just skips the barcode image instead of a fatal on the label PDF.
            if (class_exists(BarcodeGeneratorSVG::class)) {
                $barcodeGenerator = new BarcodeGeneratorSVG();
                $barcodeHeight = strlen($barcodeValue) >= 18 ? 100 : 58;
                $barcodeSvg = $barcodeGenerator->getBarcode($barcodeValue, $barcodeGenerator::TYPE_CODE_128, 1.4, $barcodeHeight);
                $barcodeImage = str_replace(
                    '<svg ',
                    '<svg class="bdcm-label-barcode-svg" role="img" aria-label="Barcode ' . e($barcodeValue) . '" data-bdcm-barcode-value="' . e($barcodeValue) . '" data-bdcm-barcode-length="' . strlen($barcodeValue) . '" data-bdcm-barcode-height="' . $barcodeHeight . '" ',
                    $barcodeSvg
                );
            }
        }

       





        return [
            'order_id' => $order->id,
            'order_code' => $order->code,
            'order_date' => $order->created_at->format('Y-m-d'),
            'order_status' => $order->status,
            'order_payment_method' => $order->payment->payment_channel->label(),
            'order_payment_status' => $order->payment->status->label(),
            'order_products' => $orderProducts, // Pass products data to the view
            'total_quantity' => $totalQuantity,
            // Use the stored, already-correct order total (reflects discount adjustments)
            // instead of recomputing from line items, which ignored discount + shipping.
            'total_amount' => (float) $order->amount,
            'discount_amount' => (float) $order->discount_amount,
            'tax_amount' => $order->tax_amount,
            'shipping_amount' => $order->shipping_amount,
            'order_note' => $order->description,
            'sub_total' => $order->sub_total,
            'courier_driver' => $courierDriver,
            'courier_name' => $courierName,
            'courier_logo_url' => CourierDisplay::logoUrl($courierDriver),
            'courier_consignment_id' => $consignmentId,
            'courier_tracking_code' => $trackingCode,
            'courier_amount' => $courierAmount,
            'steadfast_consignment_id' => $consignmentId,
            'created_at' => $steadfastDetails->created_at ?? null,
            'steadfast_amount' => $courierAmount,
            'steadfast_is_sent' => $steadfastDetails->steadfast_is_sent ?? false,
            'tracking_code' => $trackingCode,
            'qr_code_image' =>  $qrCode,  // SVG QR code
            'barcode_image' => $barcodeImage // Base64-encoded barcode image
        ];
    }

    protected function courierTrackingId(?object $parcel): string
    {
        $trackingId = $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id;

        return filled($trackingId) ? (string) $trackingId : 'N/A';
    }

    protected function productSizeColorMeta(mixed $options, mixed $productOptions): array
    {
        $meta = ['size' => '', 'color' => ''];
        $decodedOptions = is_array($options) ? $options : (json_decode((string) $options, true) ?: []);
        $decodedProductOptions = is_array($productOptions) ? $productOptions : (json_decode((string) $productOptions, true) ?: []);

        $attributes = (string) data_get($decodedOptions, 'attributes', '');
        if ($attributes !== '') {
            foreach (preg_split('/[,|]+/u', $attributes) ?: [] as $part) {
                if (str_contains($part, ':')) {
                    [$label, $value] = array_map('trim', explode(':', $part, 2));
                    $this->assignSizeColorMeta($meta, $label, $value);
                }
            }
        }

        foreach ((array) data_get($decodedOptions, 'options.optionInfo', []) as $key => $label) {
            $value = data_get($decodedOptions, "options.optionCartValue.$key.0.option_value");
            $this->assignSizeColorMeta($meta, (string) $label, (string) $value);
        }

        foreach ((array) $decodedProductOptions as $option) {
            $this->assignSizeColorMeta($meta, (string) ($option['label'] ?? ''), (string) ($option['value'] ?? ''));
        }

        return $meta;
    }

    protected function assignSizeColorMeta(array &$meta, string $label, string $value): void
    {
        $label = mb_strtolower(trim($label));
        $value = trim($value);

        if ($value === '') {
            return;
        }

        if (! $meta['size'] && preg_match('/size|dimension|মাত্রা|সাইজ/u', $label)) {
            $meta['size'] = $value;
        }

        if (! $meta['color'] && preg_match('/color|colour|রং|কালার/u', $label)) {
            $meta['color'] = $value;
        }
    }

    /**
     * Get the company address for invoicing.
     *
     * @return string
     */
    public function getCompanyAddress(): string
    {
        $country = EcommerceHelperFacade::getCountryNameById($this->getCompanyCountry());
        $state = $this->getCompanyState();
        $city = $this->getCompanyCity();
        $companyAddress = get_ecommerce_setting('company_address_for_invoicing');

        if (! $companyAddress) {
            $companyAddress = implode(', ', array_filter([
                get_ecommerce_setting('company_address_for_invoicing', get_ecommerce_setting('store_address')),
                $city,
                $state,
                $country,
            ]));
        }

        return $companyAddress;
    }

    // Helper methods for company details

    public function getCompanyCountry(): ?string
    {
        return get_ecommerce_setting('company_country_for_invoicing', get_ecommerce_setting('store_country'));
    }

    public function getCompanyState(): ?string
    {
        return get_ecommerce_setting('company_state_for_invoicing', get_ecommerce_setting('store_state'));
    }

    public function getCompanyCity(): ?string
    {
        return get_ecommerce_setting('company_city_for_invoicing', get_ecommerce_setting('store_city'));
    }
}
