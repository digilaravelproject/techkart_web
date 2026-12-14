<?php

namespace Webkul\Shiprocket\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ShiprocketClient
{
    /**
     * Shiprocket API base URL.
     */
    protected const BASE_URL = 'https://apiv2.shiprocket.in/v1/external';

    /**
     * Get cached or fresh Shiprocket API token.
     */
    public function getToken(): string
    {
        $email = core()->getConfigData('sales.carriers.shiprocket.email');
        $password = core()->getConfigData('sales.carriers.shiprocket.password');

        if (! $email || ! $password) {
            throw new RuntimeException('Shiprocket API credentials are not configured.');
        }

        $cacheKey = 'shiprocket_api_token_'.md5($email);
        $ttlDays = (int) config('shiprocket.token_ttl_days', 8);

        return Cache::remember($cacheKey, now()->addDays($ttlDays), function () use ($email, $password) {
            $response = Http::timeout((int) config('shiprocket.timeout', 15))
                ->post(config('shiprocket.base_url', self::BASE_URL).'/auth/login', [
                'email'    => $email,
                'password' => $password,
            ]);

            if (! $response->successful() || ! $response->json('token')) {
                throw new RuntimeException($response->json('message') ?? 'Failed to authenticate with Shiprocket.');
            }

            return $response->json('token');
        });
    }

    /**
     * Check courier serviceability and live rates.
     */
    public function checkServiceability(array $params): array
    {
        return $this->request('get', '/courier/serviceability/', $params);
    }

    /**
     * Create an adhoc order in Shiprocket.
     */
    public function createOrder(array $payload): array
    {
        return $this->request('post', '/orders/create/adhoc', $payload);
    }

    /**
     * Assign AWB to a shipment.
     */
    public function assignAwb(string $shipmentId, ?int $courierId = null): array
    {
        $payload = ['shipment_id' => $shipmentId];

        if ($courierId) {
            $payload['courier_id'] = $courierId;
        }

        return $this->request('post', '/courier/assign/awb', $payload);
    }

    /**
     * Generate shipping label for shipment IDs.
     */
    public function generateLabel(array $shipmentIds): array
    {
        return $this->request('post', '/courier/generate/label', [
            'shipment_id' => $shipmentIds,
        ]);
    }

    /**
     * Request pickup for shipment IDs.
     */
    public function requestPickup(array $shipmentIds): array
    {
        return $this->request('post', '/courier/generate/pickup', [
            'shipment_id' => $shipmentIds,
        ]);
    }

    /**
     * Cancel Shiprocket orders.
     */
    public function cancelOrders(array $shiprocketOrderIds): array
    {
        return $this->request('post', '/orders/cancel', [
            'ids' => $shiprocketOrderIds,
        ]);
    }

    /**
     * Track shipment by AWB code.
     */
    public function trackByAwb(string $awbCode): array
    {
        return $this->request('get', "/courier/track/awb/{$awbCode}");
    }

    /**
     * Execute an authenticated request to Shiprocket API.
     */
    protected function request(string $method, string $endpoint, array $data = []): array
    {
        $response = Http::withToken($this->getToken())
            ->timeout((int) config('shiprocket.timeout', 15))
            ->acceptJson()
            ->{$method}(config('shiprocket.base_url', self::BASE_URL).$endpoint, $data);

        if (! $response->successful()) {
            $message = $response->json('message') ?? $response->body();

            throw new RuntimeException($message);
        }

        return $response->json() ?? [];
    }
}
