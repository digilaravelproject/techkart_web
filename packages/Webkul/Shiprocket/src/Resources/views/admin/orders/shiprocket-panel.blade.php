@php
    $isActive = (bool) core()->getConfigData('sales.carriers.shiprocket.active');
@endphp

@if ($isActive)
    @php
        $shiprocketOrder = app(\Webkul\Shiprocket\Repositories\ShiprocketOrderRepository::class)
            ->findOneWhere(['order_id' => $order->id]);
    @endphp

    <div class="box-shadow rounded bg-white p-4 dark:bg-gray-900">
        <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
            @lang('shiprocket::app.admin.orders.title')
        </p>

        @if (! $shiprocketOrder || ! $shiprocketOrder->shiprocket_order_id)
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                @lang('shiprocket::app.admin.orders.not-synced')
            </p>

            <form method="POST" action="{{ route('admin.shiprocket.orders.create', $order->id) }}">
                @csrf
                <button type="submit" class="primary-button w-full">
                    @lang('shiprocket::app.admin.orders.create-order')
                </button>
            </form>
        @else
            <div class="flex flex-col gap-2 text-sm text-gray-600 dark:text-gray-300">
                <div class="flex justify-between">
                    <span>@lang('shiprocket::app.admin.orders.shiprocket-order-id'):</span>
                    <span class="font-semibold text-gray-800 dark:text-white">{{ $shiprocketOrder->shiprocket_order_id ?? '-' }}</span>
                </div>

                <div class="flex justify-between">
                    <span>@lang('shiprocket::app.admin.orders.shipment-id'):</span>
                    <span class="font-semibold text-gray-800 dark:text-white">{{ $shiprocketOrder->shiprocket_shipment_id ?? '-' }}</span>
                </div>

                <div class="flex justify-between">
                    <span>@lang('shiprocket::app.admin.orders.awb-code'):</span>
                    <span class="font-semibold text-gray-800 dark:text-white">{{ $shiprocketOrder->awb_code ?? '-' }}</span>
                </div>

                <div class="flex justify-between">
                    <span>@lang('shiprocket::app.admin.orders.courier-name'):</span>
                    <span class="font-semibold text-gray-800 dark:text-white">{{ $shiprocketOrder->courier_name ?? '-' }}</span>
                </div>

                <div class="flex justify-between">
                    <span>@lang('shiprocket::app.admin.orders.status'):</span>
                    <span class="font-semibold text-gray-800 dark:text-white">{{ $shiprocketOrder->status }}</span>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-2">
                @if (! $shiprocketOrder->awb_code && $shiprocketOrder->shiprocket_shipment_id)
                    <form method="POST" action="{{ route('admin.shiprocket.orders.awb', $order->id) }}">
                        @csrf
                        <button type="submit" class="primary-button w-full">
                            @lang('shiprocket::app.admin.orders.assign-awb')
                        </button>
                    </form>
                @endif

                @if ($shiprocketOrder->awb_code)
                    <form method="POST" action="{{ route('admin.shiprocket.orders.label', $order->id) }}">
                        @csrf
                        <button type="submit" class="secondary-button w-full">
                            @lang('shiprocket::app.admin.orders.generate-label')
                        </button>
                    </form>

                    @if ($shiprocketOrder->label_url)
                        <a href="{{ $shiprocketOrder->label_url }}" target="_blank" class="secondary-button w-full text-center">
                            Download Label PDF
                        </a>
                    @endif

                    <form method="POST" action="{{ route('admin.shiprocket.orders.pickup', $order->id) }}">
                        @csrf
                        <button type="submit" class="secondary-button w-full">
                            @lang('shiprocket::app.admin.orders.request-pickup')
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.shiprocket.orders.track', $order->id) }}">
                        @csrf
                        <button type="submit" class="secondary-button w-full">
                            @lang('shiprocket::app.admin.orders.sync-tracking')
                        </button>
                    </form>
                @endif

                @if ($shiprocketOrder->status !== 'CANCELLED' && $shiprocketOrder->shiprocket_order_id)
                    <form method="POST" action="{{ route('admin.shiprocket.orders.cancel', $order->id) }}">
                        @csrf
                        <button type="submit" class="transparent-button w-full text-red-600">
                            @lang('shiprocket::app.admin.orders.cancel-shipment')
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
@endif
