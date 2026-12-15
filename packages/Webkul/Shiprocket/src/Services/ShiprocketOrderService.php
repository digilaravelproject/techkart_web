<?php

namespace Webkul\Shiprocket\Services;

use RuntimeException;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Repositories\ShipmentRepository;
use Webkul\Shiprocket\Contracts\ShiprocketOrder;
use Webkul\Shiprocket\Repositories\ShiprocketOrderRepository;

class ShiprocketOrderService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ShiprocketClient $client,
        protected ShiprocketOrderRepository $shiprocketOrderRepository,
        protected ShipmentRepository $shipmentRepository
    ) {}

    /**
     * Create an order in Shiprocket and store local record.
     */
    public function createOrder(Order $order): ShiprocketOrder
    {
        $existing = $this->shiprocketOrderRepository->findOneWhere(['order_id' => $order->id]);

        if ($existing?->shiprocket_order_id) {
            return $existing;
        }

        $response = $this->client->createOrder($this->buildOrderPayload($order));

        if (empty($response['order_id'])) {
            throw new RuntimeException($response['message'] ?? 'Shiprocket did not return an order_id.');
        }

        return $this->shiprocketOrderRepository->updateOrCreate(
            ['order_id' => $order->id],
            [
                'shiprocket_order_id'    => $response['order_id'] ?? null,
                'shiprocket_shipment_id' => $response['shipment_id'] ?? null,
                'status'                 => $response['status'] ?? 'NEW',
            ]
        );
    }

    /**
     * Assign AWB to an existing Shiprocket shipment.
     */
    public function assignAwb(ShiprocketOrder $shiprocketOrder, ?int $courierId = null): ShiprocketOrder
    {
        $response = $this->client->assignAwb((string) $shiprocketOrder->shiprocket_shipment_id, $courierId);
        $data = $response['response']['data'] ?? [];

        $shiprocketOrder->update([
            'awb_code'     => $data['awb_code'] ?? $shiprocketOrder->awb_code,
            'courier_name' => $data['courier_name'] ?? $shiprocketOrder->courier_name,
            'status'       => 'AWB_ASSIGNED',
        ]);

        $this->createBagistoShipment($shiprocketOrder->fresh());

        return $shiprocketOrder->fresh();
    }

    /**
     * Create a Bagisto shipment record when AWB is assigned.
     */
    protected function createBagistoShipment(ShiprocketOrder $shiprocketOrder): void
    {
        $order = $shiprocketOrder->order;

        if (! $order || ! $order->canShip() || ! $shiprocketOrder->awb_code) {
            return;
        }

        $items = [];

        foreach ($order->items as $item) {
            if ($item->qty_to_ship > 0) {
                $items[$item->id] = [
                    1 => $item->qty_to_ship,
                ];
            }
        }

        if (empty($items)) {
            return;
        }

        $this->shipmentRepository->create([
            'order_id' => $order->id,
            'shipment' => [
                'carrier_title' => 'Shiprocket'.($shiprocketOrder->courier_name ? ' - '.$shiprocketOrder->courier_name : ''),
                'track_number'  => $shiprocketOrder->awb_code,
                'source'        => 1,
                'items'         => $items,
            ],
        ]);
    }

    /**
     * Generate shipping label URL.
     */
    public function generateLabel(ShiprocketOrder $shiprocketOrder): ShiprocketOrder
    {
        $response = $this->client->generateLabel([(int) $shiprocketOrder->shiprocket_shipment_id]);

        $shiprocketOrder->update([
            'label_url' => $response['label_url'] ?? $shiprocketOrder->label_url,
        ]);

        return $shiprocketOrder->fresh();
    }

    /**
     * Request pickup for the shipment.
     */
    public function requestPickup(ShiprocketOrder $shiprocketOrder): ShiprocketOrder
    {
        $this->client->requestPickup([(int) $shiprocketOrder->shiprocket_shipment_id]);

        $shiprocketOrder->update([
            'status' => 'PICKUP_SCHEDULED',
        ]);

        return $shiprocketOrder->fresh();
    }

    /**
     * Cancel Shiprocket order.
     */
    public function cancelShipment(ShiprocketOrder $shiprocketOrder): ShiprocketOrder
    {
        $this->client->cancelOrders([(int) $shiprocketOrder->shiprocket_order_id]);

        $shiprocketOrder->update([
            'status' => 'CANCELLED',
        ]);

        return $shiprocketOrder->fresh();
    }

    /**
     * Refresh tracking data from Shiprocket.
     */
    public function refreshTracking(ShiprocketOrder $shiprocketOrder): ShiprocketOrder
    {
        if (! $shiprocketOrder->awb_code) {
            return $shiprocketOrder;
        }

        $response = $this->client->trackByAwb($shiprocketOrder->awb_code);
        $tracking = $response['tracking_data'] ?? [];

        $shiprocketOrder->update([
            'status'        => $tracking['shipment_track'][0]['current_status'] ?? $shiprocketOrder->status,
            'tracking_data' => $tracking,
        ]);

        return $shiprocketOrder->fresh();
    }

    /**
     * Build Shiprocket adhoc order payload from Bagisto order.
     */
    protected function buildOrderPayload(Order $order): array
    {
        $billing = $order->billing_address;
        $shipping = $order->shipping_address ?: $billing;

        $items = [];
        $totalWeight = 0.0;
        $defaultWeight = (float) (core()->getConfigData('sales.carriers.shiprocket.default_weight') ?: 0.5);

        foreach ($order->items as $item) {
            $weight = (float) ($item->weight ?: $defaultWeight);
            $totalWeight += $weight * $item->qty_ordered;

            $items[] = [
                'name'          => $item->name,
                'sku'           => $item->sku,
                'units'         => $item->qty_ordered,
                'selling_price' => (float) $item->price,
            ];
        }

        return [
            'order_id'              => $order->increment_id,
            'order_date'            => $order->created_at->format('Y-m-d H:i'),
            'pickup_location'       => core()->getConfigData('sales.carriers.shiprocket.pickup_location') ?: 'Primary',
            'billing_customer_name' => $billing->first_name,
            'billing_last_name'     => $billing->last_name,
            'billing_address'       => $billing->address,
            'billing_city'          => $billing->city,
            'billing_pincode'       => $billing->postcode,
            'billing_state'         => $billing->state,
            'billing_country'       => $billing->country,
            'billing_email'         => $order->customer_email,
            'billing_phone'         => $billing->phone,
            'shipping_is_billing'   => $shipping->id === $billing->id,
            'shipping_customer_name'=> $shipping->first_name,
            'shipping_last_name'    => $shipping->last_name,
            'shipping_address'      => $shipping->address,
            'shipping_city'         => $shipping->city,
            'shipping_pincode'      => $shipping->postcode,
            'shipping_state'        => $shipping->state,
            'shipping_country'      => $shipping->country,
            'shipping_email'        => $order->customer_email,
            'shipping_phone'        => $shipping->phone,
            'order_items'           => $items,
            'payment_method'        => $order->payment->method === 'cashondelivery' ? 'COD' : 'Prepaid',
            'sub_total'             => (float) $order->sub_total,
            'length'                => (float) (core()->getConfigData('sales.carriers.shiprocket.default_length') ?: 10),
            'breadth'               => (float) (core()->getConfigData('sales.carriers.shiprocket.default_breadth') ?: 10),
            'height'                => (float) (core()->getConfigData('sales.carriers.shiprocket.default_height') ?: 10),
            'weight'                => max($totalWeight, 0.1),
        ];
    }
}
