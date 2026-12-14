<?php

namespace Webkul\Shiprocket\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Shiprocket\Listeners\OrderCreatedListener;

class ShiprocketServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'shiprocket');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'shiprocket');

        $this->loadRoutesFrom(__DIR__.'/../Routes/admin-routes.php');

        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        Event::listen('checkout.order.save.after', [OrderCreatedListener::class, 'handle']);

        Event::listen('bagisto.admin.sales.order.right_component.after', function ($viewRenderEventManager) {
            $viewRenderEventManager->addTemplate('shiprocket::admin.orders.shiprocket-panel');
        });
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/system.php',
            'core'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/carriers.php',
            'carriers'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/shiprocket.php',
            'shiprocket'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/menu.php',
            'menu.admin'
        );
    }
}
