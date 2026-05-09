<?php

namespace Khairulkabir\Steadfast;

use Illuminate\Support\Facades\Schema;
use Botble\PluginManagement\Abstracts\PluginOperationAbstract;

class Plugin extends PluginOperationAbstract
{
    public static function remove(): void
    {
        Schema::dropIfExists('Steadfasts');
        Schema::dropIfExists('Steadfasts_translations');
        Schema::dropIfExists('steadfasts_configs');
    }
    public static function activate(): void
    {
        //
    }

    public static function deactivate(): void
    {
        //
    }
}
