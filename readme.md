# BD Courier Manager

## Overview
BD Courier Manager provides Bangladesh courier, tracking, SMS automation, SMS campaigns, reports, and multi-courier management for Botble/Shofy.

## Key Features
- **Multi-courier Management:** Manage SteadFast, Pathao, RedX, and CarryBee from one plugin.
- **Real-time Shipment Tracking:** Keep courier status, internal tracking, and public tracking up to date.
- **Automated Order Status Updates:** Normalize courier delivery statuses for order workflows.
- **CMS Parcel Sending:** Send parcels from any CMS with ease and efficiency.
- **Fraud Check Feature:** Detect fraudulent orders with advanced fraud detection.
- **SMS Automation and Campaigns:** Send status SMS, campaign SMS, and tracking OTP messages.
- **Invoice and Shipping Label Print:** Print courier-aware invoices and labels.

## Installation
1. Upload the plugin files to your eCommerce platform.
2. Activate the plugin through your admin dashboard.
3. Configure your API credentials in the settings section.

## Configuration
1. Navigate to **BD Courier Manager > Couriers**.
2. Configure only the courier credentials you will use.
3. Enable or disable tracking, SMS, fraud check, and reporting settings based on your workflow.

### CarryBee Environment Example

Store real CarryBee credentials in `.env` or masked admin settings only. Do not commit real secrets.

```env
CARRYBEE_ENV=sandbox
CARRYBEE_SANDBOX_BASE_URL=https://sandbox.carrybee.com
CARRYBEE_PRODUCTION_BASE_URL=
CARRYBEE_CLIENT_ID=
CARRYBEE_CLIENT_SECRET=
CARRYBEE_CLIENT_CONTEXT=
CARRYBEE_WEBHOOK_SECRET=
CARRYBEE_STORE_ID=
CARRYBEE_TEST_ENDPOINT_PATH=/api/v2/cities
CARRYBEE_CREATE_ORDER_ENDPOINT_PATH=/api/v2/orders
CARRYBEE_STATUS_ENDPOINT_PATH=/api/v2/orders/{tracking}/details
CARRYBEE_STORES_ENDPOINT_PATH=/api/v2/stores
CARRYBEE_ADDRESS_DETAILS_ENDPOINT_PATH=/api/v2/address-details
```

CarryBee webhook URL:

```text
https://yourdomain.com/courier/webhooks/carrybee
```

## Support
For support, contact Hafsa Mart Official.

## License
This plugin is licensed under the MIT License. See the LICENSE file for details.
