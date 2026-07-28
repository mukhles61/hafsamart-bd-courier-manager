<?php

namespace Khairulkabir\Steadfast\LicenseManager\Http\Requests;

use Botble\Support\Http\Requests\Request;

class LicenseActivateRequest extends Request
{
    public function rules(): array
    {
        return [
            'license_code' => ['required', 'string', 'max:255'],
        ];
    }
}
