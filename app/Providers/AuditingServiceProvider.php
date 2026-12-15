<?php

namespace App\Providers;

use App\Auditing\Observers\AuditableObserver;
use Illuminate\Support\ServiceProvider;

class AuditingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! config('auditing.enabled', true)) {
            return;
        }

        $observer = $this->app->make(AuditableObserver::class);

        foreach (array_keys(config('auditing.models', [])) as $modelClass) {
            if (! class_exists($modelClass)) {
                continue;
            }
            $modelClass::observe($observer);
        }
    }
}
