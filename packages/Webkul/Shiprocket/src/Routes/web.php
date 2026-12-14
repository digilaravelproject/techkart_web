<?php

use Illuminate\Support\Facades\Route;
use Webkul\Shiprocket\Http\Controllers\WebhookController;

Route::post('shiprocket/webhook', [WebhookController::class, 'handle'])
    ->name('shiprocket.webhook');
