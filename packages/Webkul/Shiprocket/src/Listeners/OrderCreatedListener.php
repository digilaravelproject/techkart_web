<?php

namespace Webkul\Shiprocket\Listeners;

use Webkul\Sales\Contracts\Order;
use Webkul\Shiprocket\Jobs\SyncOrderToShiprocketJob;

class OrderCreatedListener
{
    /**
     * Automatically dispatch queued job to push order to Shiprocket when auto-sync is enabled.
     */
    public function handle(Order $order): void
    {
        $isActive = (bool) core()->getConfigData('sales.carriers.shiprocket.active');
        $syncMode = core()->getConfigData('sales.carriers.shiprocket.order_sync_mode') ?: 'manual';

        if (! $isActive || $syncMode !== 'auto') {
            return;
        }

        SyncOrderToShiprocketJob::dispatch($order->id);
    }
}
