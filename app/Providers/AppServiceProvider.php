<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewLogViewer', function ($user = null) {
            return $user && $user->role === 'Super Admin';
        });

        \App\Models\Workspace::observe(\App\Observers\AuditObserver::class);
        \App\Models\Collection::observe(\App\Observers\AuditObserver::class);
        \App\Models\Collection::observe(\App\Observers\CollectionObserver::class);
        \App\Models\Request::observe(\App\Observers\AuditObserver::class);
        \App\Models\Request::observe(\App\Observers\RequestObserver::class);
        \App\Models\Environment::observe(\App\Observers\AuditObserver::class);
        \App\Models\MockServer::observe(\App\Observers\MockServerObserver::class);
        \App\Models\MockEndpoint::observe(\App\Observers\MockEndpointObserver::class);
        \App\Models\MockResponse::observe(\App\Observers\MockResponseObserver::class);
    }
}
