<?php

namespace Webkul\Shiprocket\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Shiprocket\Repositories\ShiprocketOrderRepository;

class WebhookController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ShiprocketOrderRepository $shiprocketOrderRepository
    ) {}

    /**
     * Handle incoming Shiprocket tracking webhook.
     */
    public function handle(Request $request): JsonResponse
    {
        try {
            $awb = $request->input('awb');
            $currentStatus = $request->input('current_status');

            if (! $awb) {
                return response()->json(['message' => 'AWB is required'], 422);
            }

            $shiprocketOrder = $this->shiprocketOrderRepository->findOneWhere(['awb_code' => $awb]);

            if (! $shiprocketOrder) {
                return response()->json(['message' => 'Order not found'], 404);
            }

            $shiprocketOrder->update([
                'status'        => $currentStatus ?? $shiprocketOrder->status,
                'tracking_data' => $request->all(),
            ]);

            return response()->json(['message' => 'Webhook processed']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Shiprocket webhook error: '.$e->getMessage());

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
