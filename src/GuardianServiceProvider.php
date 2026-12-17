<?php

namespace AgencyFirewall\LaravelGuardian;

use AgencyFirewall\LaravelGuardian\Console\TestCommand;
use AgencyFirewall\LaravelGuardian\Livewire\Guard;
use AgencyFirewall\LaravelGuardian\Livewire\ResponseListener;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class GuardianServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agency-firewall.php', 'agency-firewall');

        $this->app->singleton(Reporter::class, fn ($app) => new Reporter(
            (string) $app['config']->get('agency-firewall.socket'),
            (bool) $app['config']->get('agency-firewall.enabled'),
        ));

        $this->app->bind(Guard::class, fn ($app) => new Guard(
            $app->make(Reporter::class),
            (bool) $app['config']->get('agency-firewall.refuse'),
        ));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/agency-firewall.php' => config_path('agency-firewall.php'),
        ], 'agency-firewall-config');

        if ($this->app->runningInConsole()) {
            $this->commands([TestCommand::class]);
        }

        if (! config('agency-firewall.enabled')) {
            return;
        }

        $this->app->make(Router::class)->pushMiddlewareToGroup('web', Guard::class);
        Event::listen(RequestHandled::class, [ResponseListener::class, 'handle']);
    }
}
