<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\ACL\Models\User;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CourierActivityLog;

class ActivityLogController extends BaseController
{
    public function index(Request $request)
    {
        $this->pageTitle('BD Courier Manager Activity Logs');

        $query = CourierActivityLog::query()->with('user')->latest('id');

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        foreach (['module', 'action', 'courier'] as $field) {
            if ($value = $request->input($field)) {
                $query->where($field, $value);
            }
        }

        if ($search = $request->input('search')) {
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('order_code', 'like', "%{$search}%")
                    ->orWhere('tracking_code', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::activity-logs.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'users' => User::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'email', 'username']),
            'modules' => CourierActivityLog::query()->select('module')->distinct()->orderBy('module')->pluck('module'),
            'actions' => CourierActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'couriers' => CourierActivityLog::query()->whereNotNull('courier')->select('courier')->distinct()->orderBy('courier')->pluck('courier'),
            'filters' => $request->only(['date_from', 'date_to', 'user_id', 'module', 'action', 'courier', 'search']),
        ]);
    }
}
