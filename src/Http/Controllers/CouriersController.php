<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Khairulkabir\Steadfast\Services\CourierManager;

class CouriersController extends BaseController
{
    public function index(CourierManager $courierManager)
    {
        $this->pageTitle('Couriers');

        return view('plugins/steadfast::couriers.index', [
            'drivers' => $courierManager->drivers(),
        ]);
    }
}
