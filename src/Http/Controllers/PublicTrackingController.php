<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Services\Tracking\PublicTrackingService;

class PublicTrackingController extends BaseController
{
    public function index(PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        if ($phone = $tracking->verifiedPhone()) {
            return redirect()->route('steadfast.public-tracking.orders');
        }

        return $this->renderTrackingView('phone', [
            'config' => $tracking->config(),
        ]);
    }

    public function sendOtp(Request $request, PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $result = $tracking->issueOtp($request->input('phone'), $request);

        if (! ($result['ok'] ?? false)) {
            return back()->withInput()->withErrors(['phone' => $result['message'] ?? 'OTP could not be sent.']);
        }

        return redirect()->route('steadfast.public-tracking.verify')->with('success_msg', $result['message']);
    }

    public function verify(PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        $phone = session('bdcm_tracking_pending_phone');

        if (! $phone) {
            return redirect()->route('steadfast.public-tracking.index');
        }

        return $this->renderTrackingView('verify', [
            'config' => $tracking->config(),
            'phone' => $phone,
            'maskedPhone' => $tracking->maskPhone($phone),
            'cooldownUntil' => optional(session('bdcm_tracking_otp_id') ? \Khairulkabir\Steadfast\Models\CourierTrackingOtp::query()->find(session('bdcm_tracking_otp_id')) : null)->resend_available_at,
        ]);
    }

    public function verifyOtp(Request $request, PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        $request->validate([
            'otp' => ['required', 'digits:4'],
        ]);

        $result = $tracking->verifyOtp((string) $request->input('otp'));

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors(['otp' => $result['message'] ?? 'OTP verification failed.']);
        }

        return redirect()->route('steadfast.public-tracking.orders')->with('success_msg', 'Mobile number verified.');
    }

    public function editNumber(PublicTrackingService $tracking)
    {
        $tracking->clearSession();

        return redirect()->route('steadfast.public-tracking.index');
    }

    public function orders(PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        $phone = $tracking->verifiedPhone();

        if (! $phone) {
            return redirect()->route('steadfast.public-tracking.index');
        }

        return $this->renderTrackingView('orders', [
            'config' => $tracking->config(),
            'phone' => $phone,
            'maskedPhone' => $tracking->maskPhone($phone),
            'orders' => $tracking->ordersForPhone($phone),
            'tracking' => $tracking,
        ]);
    }

    public function show(int $order, PublicTrackingService $tracking)
    {
        if (! $this->isEnabled($tracking)) {
            abort(404);
        }

        $phone = $tracking->verifiedPhone();

        if (! $phone) {
            return redirect()->route('steadfast.public-tracking.index');
        }

        $orderModel = $tracking->orderForVerifiedPhone($order, $phone);

        if (! $orderModel) {
            abort(404);
        }

        return $this->renderTrackingView('show', [
            'config' => $tracking->config(),
            'phone' => $phone,
            'maskedPhone' => $tracking->maskPhone($phone),
            'order' => $orderModel,
            'timeline' => $tracking->timelineForOrder($orderModel),
            'tracking' => $tracking,
        ]);
    }

    protected function isEnabled(PublicTrackingService $tracking): bool
    {
        if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return false;
        }

        return (bool) ($tracking->config()->public_tracking_enabled ?? true);
    }

    protected function renderTrackingView(string $view, array $data)
    {
        $title = match ($view) {
            'verify' => 'Verify Order Tracking OTP',
            'orders' => 'Your Tracked Orders',
            'show' => 'Order Tracking',
            default => 'Track Your Order',
        };

        SeoHelper::setTitle(sprintf('%s - Hafsa Mart Official', $title));
        Theme::layout('full-width');
        Theme::breadcrumb()->add($title, route('steadfast.public-tracking.index'));

        return Theme::scope(
            "bd-courier-manager.public-tracking.{$view}",
            $data,
            "plugins/steadfast::public-tracking.{$view}"
        )->render();
    }
}
