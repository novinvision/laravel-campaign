<?php

namespace NovinVision\LaravelCampaign;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class LaravelCampaignServiceProvider extends ServiceProvider
{
    public function register()
    {
    }

    public function boot()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/campaign.php', 'campaign');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->publishes([
            __DIR__ . '/../config/campaign.php' => config_path('campaign.php'),
        ], 'laravel-campaign');

        RateLimiter::for('campaign', function (object $job) {
            return Limit::perMinute(config('campaign.max_notification_per_minutes', 1000));
        });
    }
}
