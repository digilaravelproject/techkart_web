<?php

namespace Webkul\Shiprocket\Carriers;

use Throwable;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;
use Webkul\Shiprocket\Services\ShiprocketClient;

class Shiprocket extends AbstractShipping
{
    /**
     * Shipping method carrier code.
     *
     * @var string
     */
    protected $code = 'shiprocket';

    /**
     * Calculate rate for Shiprocket when live rates are enabled.
     *
     * @return CartShippingRate|false
     */
    public function calculate()
    {
        if (! $this->isAvailable()) {
            return false;
        }

        if (! $this->getConfigData('live_rates')) {
            return $this->getDefaultRate();
        }

        $cart = Cart::getCart();
        $shippingAddress = $cart?->shipping_address;

        if (! $shippingAddress?->postcode) {
            return $this->getDefaultRate();
        }

        try {
            $weight = $this->getTotalWeight($cart);
            $pickupPostcode = core()->getConfigData('sales.shipping.origin.zipcode') ?: '400104';

            $response = app(ShiprocketClient::class)->checkServiceability([
                'pickup_postcode'   => $pickupPostcode,
                'delivery_postcode' => $shippingAddress->postcode,
                'weight'            => $weight,
                'cod'               => 0,
            ]);

            $couriers = $response['data']['available_courier_companies'] ?? [];

            if (empty($couriers)) {
                return $this->getDefaultRate();
            }

            usort($couriers, fn ($a, $b) => ($a['rate'] ?? 0) <=> ($b['rate'] ?? 0));
            $cheapest = $couriers[0];

            $cartShippingRate = new CartShippingRate;
            $cartShippingRate->carrier = $this->getCode();
            $cartShippingRate->carrier_title = $this->getConfigData('title');
            $cartShippingRate->method = $this->getMethod();
            $cartShippingRate->method_title = $cheapest['courier_name'] ?? $this->getConfigData('title');
            $cartShippingRate->method_description = $this->getConfigData('description')
                .(! empty($cheapest['etd']) ? " (Est: {$cheapest['etd']})" : '');
            $cartShippingRate->price = core()->convertPrice($cheapest['rate'] ?? 0);
            $cartShippingRate->base_price = $cheapest['rate'] ?? 0;

            return $cartShippingRate;
        } catch (Throwable) {
            return $this->getDefaultRate();
        }
    }

    /**
     * Get default fallback shipping rate when live rates are off or unavailable.
     */
    protected function getDefaultRate(): CartShippingRate
    {
        $cartShippingRate = new CartShippingRate;
        $cartShippingRate->carrier = $this->getCode();
        $cartShippingRate->carrier_title = $this->getConfigData('title');
        $cartShippingRate->method = $this->getMethod();
        $cartShippingRate->method_title = $this->getConfigData('title');
        $cartShippingRate->method_description = $this->getConfigData('description');
        $cartShippingRate->price = 0;
        $cartShippingRate->base_price = 0;

        return $cartShippingRate;
    }

    /**
     * Calculate total cart weight in kg.
     */
    protected function getTotalWeight($cart): float
    {
        $defaultWeight = (float) ($this->getConfigData('default_weight') ?: 0.5);
        $totalWeight = 0.0;

        foreach ($cart->items as $item) {
            $itemWeight = (float) ($item->weight ?: $defaultWeight);
            $totalWeight += $itemWeight * $item->quantity;
        }

        return max($totalWeight, 0.1);
    }
}
