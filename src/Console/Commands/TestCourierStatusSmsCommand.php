<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\Ecommerce\Models\Order;
use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Sms\CourierSmsTemplateRenderer;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Support\OrderContact;

class TestCourierStatusSmsCommand extends Command
{
    protected $signature = 'courier:test-status-sms
        {order : Ecommerce order code or database ID}
        {status : Normalized courier status}
        {--dry-run : Resolve the order and render the SMS without sending it}';

    protected $description = 'Local-only debug command to test courier status SMS without calling courier APIs.';

    public function handle(
        CourierStatusSmsService $smsService,
        CourierSmsTemplateRenderer $renderer
    ): int {
        if (! app()->environment('local')) {
            $this->error('This debug command can only run when APP_ENV=local.');

            return self::FAILURE;
        }

        $statusKey = (string) $this->argument('status');
        $status = CourierStatusEnum::tryFrom($statusKey);
        $allowedStatuses = [
            CourierStatusEnum::Pending->value,
            CourierStatusEnum::Confirmed->value,
            CourierStatusEnum::SentToCourier->value,
            CourierStatusEnum::Picked->value,
            CourierStatusEnum::HubReceived->value,
            CourierStatusEnum::InTransit->value,
            CourierStatusEnum::OutForDelivery->value,
            CourierStatusEnum::Delivered->value,
            CourierStatusEnum::PartialDelivered->value,
            CourierStatusEnum::Returned->value,
            CourierStatusEnum::Failed->value,
            CourierStatusEnum::OnHold->value,
            CourierStatusEnum::Cancelled->value,
        ];

        if (! $status || ! in_array($status->value, $allowedStatuses, true)) {
            $this->error(sprintf('Invalid normalized status [%s].', $statusKey));
            $this->line('Allowed statuses: ' . implode(', ', $allowedStatuses));

            return self::FAILURE;
        }

        $orderReference = (string) $this->argument('order');
        $order = $this->findOrder($orderReference);

        if (! $order) {
            $this->error(sprintf('Order [%s] was not found.', $orderReference));

            return self::FAILURE;
        }

        $parcel = Steadfast::query()->firstOrNew(
            ['order_id' => $order->getKey()],
            [
                'steadfast_amount' => $order->amount,
                'steadfast_is_sent' => false,
                'stdf_delivery_status' => CourierStatusEnum::Pending->value,
                'raw_courier_status' => CourierStatusEnum::Pending->value,
                'courier_status' => CourierStatusEnum::Pending->value,
            ]
        );

        $oldStatus = $parcel->courier_status ?: $parcel->stdf_delivery_status ?: CourierStatusEnum::Pending->value;
        $parcel->stdf_delivery_status = $status->value;
        $parcel->raw_courier_status = $status->value;
        $parcel->courier_status = $status->value;

        $template = CourierSmsTemplate::query()
            ->where('status_key', $status->value)
            ->first();

        if (! $template) {
            $this->error(sprintf('No courier SMS template exists for status [%s].', $status->value));

            return self::FAILURE;
        }

        if (! $template->is_enabled) {
            $this->warn(sprintf('Template [%s] exists but is disabled. No SMS was sent.', $template->title));

            return self::SUCCESS;
        }

        $phone = OrderContact::phone($order);
        $message = $renderer->renderForOrder(
            template: $template,
            order: $order,
            parcel: $parcel,
            status: $status->value,
            courierName: 'SteadFast'
        );

        $this->info('Simulating courier status SMS locally. No SteadFast API call will be made.');
        $this->table(
            ['Field', 'Value'],
            [
                ['Order ID', $order->getKey()],
                ['Order Code', $order->code],
                ['Input Matched', $order->code === $this->normalizeOrderCode($orderReference) ? 'order code' : 'database ID'],
                ['Phone', $phone ?: '(missing)'],
                ['Old Status', $oldStatus],
                ['New Status', $status->value],
                ['Template Used', sprintf('#%s %s', $template->getKey(), $template->title)],
                ['Message', $message],
            ]
        );

        if ($this->option('dry-run')) {
            $this->warn('Dry run only. No SMS was sent and no courier SMS log was created.');

            return self::SUCCESS;
        }

        $parcel->save();

        $log = $smsService->sendForStatus(
            order: $order,
            parcel: $parcel,
            status: $status,
            rawStatus: $status->value,
            force: true
        );

        if (! $log) {
            $this->warn('No courier SMS log was created.');

            return self::SUCCESS;
        }

        $log->refresh();

        $this->table(
            ['Field', 'Value'],
            [
                ['Courier SMS Log ID', $log->getKey()],
                ['SMS Gateway Log ID', $log->sms_gateways_log_id ?: '-'],
                ['Send Result', $log->status],
                ['Response', $log->response ?: '-'],
            ]
        );

        return $log->status === 'failed' ? self::FAILURE : self::SUCCESS;
    }

    protected function findOrder(string $orderReference): ?Order
    {
        $query = Order::query()->with(['shippingAddress', 'billingAddress', 'user']);
        $code = $this->normalizeOrderCode($orderReference);

        $order = (clone $query)->where('code', $code)->first();

        if ($order) {
            return $order;
        }

        if (ctype_digit($orderReference)) {
            return $query->find($orderReference);
        }

        return null;
    }

    protected function normalizeOrderCode(string $orderReference): string
    {
        $orderReference = trim($orderReference);

        return str_starts_with($orderReference, '#') ? $orderReference : '#' . $orderReference;
    }
}
