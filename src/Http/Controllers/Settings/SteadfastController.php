<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Settings;

use Botble\Base\Forms\FormBuilder;
use Khairulkabir\Steadfast\Forms\Settings\SteadfastForm;
use Khairulkabir\Steadfast\Http\Requests\Settings\SteadfastRequest;
use Botble\Setting\Http\Controllers\SettingController;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;

class SteadfastController extends SettingController
{
    public function edit(FormBuilder $formBuilder)
    {
        $this->pageTitle('BD Courier Manager Settings');

        return $formBuilder->create(SteadfastForm::class)->renderForm();
    }

    public function update(SteadfastRequest $request)
    {
        $validatedData = $request->validated();

        $message= "update successfully";

        $config = SteadfastsConfig::firstOrNew(['id' => 1]); // Assuming there's only one config row
        $oldData = $config->getAttributes();


        $config->fill($validatedData)->save();

        $logger = app(CourierActivityLogger::class);
        $logger->log('update_tracking_page_settings', 'settings', $config, $logger->changedFields($oldData, $config->fresh()->getAttributes()));

        session()->flash('success', $message);
       return redirect()->back();
    }
}
