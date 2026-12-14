<x-admin::layouts>
    <x-slot:title>
        @lang('shiprocket::app.admin.orders.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <p class="text-xl font-bold text-gray-800 dark:text-white">
            @lang('shiprocket::app.admin.orders.title')
        </p>

        <a
            href="{{ route('admin.configuration.index', ['slug' => 'sales', 'slug2' => 'carriers']) }}"
            class="secondary-button"
        >
            Configure Shiprocket
        </a>
    </div>

    <div class="mt-4 overflow-x-auto rounded bg-white p-4 shadow dark:bg-gray-900">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
            <thead class="border-b text-xs uppercase text-gray-700 dark:border-gray-800 dark:text-gray-200">
                <tr>
                    <th class="px-4 py-3">Order ID</th>
                    <th class="px-4 py-3">@lang('shiprocket::app.admin.orders.shiprocket-order-id')</th>
                    <th class="px-4 py-3">@lang('shiprocket::app.admin.orders.awb-code')</th>
                    <th class="px-4 py-3">@lang('shiprocket::app.admin.orders.courier-name')</th>
                    <th class="px-4 py-3">@lang('shiprocket::app.admin.orders.status')</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shiprocketOrders as $record)
                    <tr class="border-b dark:border-gray-800">
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-white">
                            #{{ $record->order?->increment_id ?? $record->order_id }}
                        </td>
                        <td class="px-4 py-3">{{ $record->shiprocket_order_id ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $record->awb_code ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $record->courier_name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $record->status }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.sales.orders.view', $record->order_id) }}" class="text-blue-600 hover:underline">
                                View Order
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                            @lang('shiprocket::app.admin.orders.not-synced')
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $shiprocketOrders->links() }}
        </div>
    </div>
</x-admin::layouts>
