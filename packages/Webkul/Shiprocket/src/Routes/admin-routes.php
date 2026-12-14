<?php

use Illuminate\Support\Facades\Route;
use Webkul\Shiprocket\Http\Controllers\Admin\ShiprocketController;

Route::group([
    'middleware' => ['web', 'admin'],
    'prefix'     => config('app.admin_url').'/shiprocket',
], function () {
    Route::get('orders', [ShiprocketController::class, 'index'])
        ->name('admin.shiprocket.orders.index');

    Route::post('orders/{order_id}/create', [ShiprocketController::class, 'createOrder'])
        ->name('admin.shiprocket.orders.create');

    Route::post('orders/{order_id}/awb', [ShiprocketController::class, 'assignAwb'])
        ->name('admin.shiprocket.orders.awb');

    Route::post('orders/{order_id}/label', [ShiprocketController::class, 'generateLabel'])
        ->name('admin.shiprocket.orders.label');

    Route::post('orders/{order_id}/pickup', [ShiprocketController::class, 'requestPickup'])
        ->name('admin.shiprocket.orders.pickup');

    Route::post('orders/{order_id}/cancel', [ShiprocketController::class, 'cancelShipment'])
        ->name('admin.shiprocket.orders.cancel');

    Route::post('orders/{order_id}/track', [ShiprocketController::class, 'refreshTracking'])
        ->name('admin.shiprocket.orders.track');
});
