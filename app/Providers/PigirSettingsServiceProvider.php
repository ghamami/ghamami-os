<?php

namespace App\Providers;

use App\Services\AppSettings;
use Illuminate\Support\ServiceProvider;

class PigirSettingsServiceProvider extends ServiceProvider
{
    public function boot(AppSettings $settings): void
    {
        $settings->applyToConfig();
    }
}
