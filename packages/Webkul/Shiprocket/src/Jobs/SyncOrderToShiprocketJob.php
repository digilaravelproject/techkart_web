<?php

namespace Webkul\Shiprocket\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shiprocket\Services\ShiprocketOrderService;

class SyncOrderToShiprocketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var array<int>
     */
    public array $backoff = [10, 60, 300];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $orderId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        OrderRepository $orderRepository,
        ShiprocketOrderService $orderService
    ): void {
        $order = $orderRepository->find($this->orderId);

        if (! $order) {
            return;
        }

        try {
            $orderService->createOrder($order);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Shiprocket sync failed for order ID '.$this->orderId.': '.$e->getMessage());
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        \Illuminate\Support\Facades\Log::error('Shiprocket sync job failed for order ID '.$this->orderId.': '.$exception->getMessage());
    }
}
