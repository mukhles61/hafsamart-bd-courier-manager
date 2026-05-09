<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\Ecommerce\Models\Order;
use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Sms\CourierSmsTemplateRenderer;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class TestCourierStatusSmsCommand extends Command
{
    protected $signature = 'courier:test-status-sms {order_id : Ecommerce order ID} {status : Normalized courier status}';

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

        if (! $status) {
            $this->error(sprintf('Invalid normalized status [%s].', $statusKey));
            $this->line('Allowed statuses: ' . implode(', ', array_keys(CourierStatusEnum::labels())));

            return self::FAILURE;
        }

        $order = Order::query()
            ->with(['shippingAddress', 'user'])
            ->find($this->argument('order_id'));

        if (! $order) {
            $this->error(sprintf('Order [%s] was not found.', $this->argument('order_id')));

            return self::FAILURE;
        }

        $parcel = Steadfast::query()->firstOrCreate(
            ['order_id' => $order->getKey()],
            [
                'steadfast_amount' => $order->amount,
                'steadfast_is_sent' => false,
                'stdf_delivery_status' => CourierStatusEnum::Pending->value,
            ]
        );

        $oldStatus = $parcel->stdf_delivery_status ?: CourierStatusEnum::Pending->value;
        $parcel->stdf_delivery_status = $status->value;
        $parcel->save();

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

        $phone = PhoneNumber::normalize($order->shippingAddress?->phone);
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
                ['Phone', $phone ?: '(missing)'],
                ['Old Status', $oldStatus],
                ['New Status', $status->value],
                ['Template Used', sprintf('#%s %s', $template->getKey(), $template->title)],
                ['Message', $message],
            ]
        );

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

        $this->line('Waiting 35 seconds for SMS gateway processing...');
        sleep(35);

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
}
