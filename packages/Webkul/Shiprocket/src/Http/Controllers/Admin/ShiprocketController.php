<?php

namespace Webkul\Shiprocket\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Throwable;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shiprocket\Repositories\ShiprocketOrderRepository;
use Webkul\Shiprocket\Services\ShiprocketOrderService;

class ShiprocketController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected ShiprocketOrderRepository $shiprocketOrderRepository,
        protected ShiprocketOrderService $orderService
    ) {}

    /**
     * Display a listing of Shiprocket orders.
     */
    public function index()
    {
        $shiprocketOrders = $this->shiprocketOrderRepository
            ->with('order')
            ->orderByDesc('id')
            ->paginate(20);

        return view('shiprocket::admin.orders.index', compact('shiprocketOrders'));
    }

    /**
     * Create Shiprocket order manually.
     */
    public function createOrder(int $orderId): RedirectResponse
    {
        try {
            $order = $this->orderRepository->findOrFail($orderId);
            $this->orderService->createOrder($order);

            session()->flash('success', trans('shiprocket::app.admin.orders.order-created'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }

    /**
     * Assign AWB to Shiprocket shipment.
     */
    public function assignAwb(int $orderId): RedirectResponse
    {
        try {
            $shiprocketOrder = $this->shiprocketOrderRepository->findOneByFieldOrFail('order_id', $orderId);
            $this->orderService->assignAwb($shiprocketOrder);

            session()->flash('success', trans('shiprocket::app.admin.orders.awb-assigned'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }

    /**
     * Generate shipping label.
     */
    public function generateLabel(int $orderId): RedirectResponse
    {
        try {
            $shiprocketOrder = $this->shiprocketOrderRepository->findOneByFieldOrFail('order_id', $orderId);
            $this->orderService->generateLabel($shiprocketOrder);

            session()->flash('success', trans('shiprocket::app.admin.orders.label-generated'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }

    /**
     * Request pickup for shipment.
     */
    public function requestPickup(int $orderId): RedirectResponse
    {
        try {
            $shiprocketOrder = $this->shiprocketOrderRepository->findOneByFieldOrFail('order_id', $orderId);
            $this->orderService->requestPickup($shiprocketOrder);

            session()->flash('success', trans('shiprocket::app.admin.orders.pickup-requested'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }

    /**
     * Cancel Shiprocket shipment.
     */
    public function cancelShipment(int $orderId): RedirectResponse
    {
        try {
            $shiprocketOrder = $this->shiprocketOrderRepository->findOneByFieldOrFail('order_id', $orderId);
            $this->orderService->cancelShipment($shiprocketOrder);

            session()->flash('success', trans('shiprocket::app.admin.orders.shipment-cancelled'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }

    /**
     * Refresh tracking status.
     */
    public function refreshTracking(int $orderId): RedirectResponse
    {
        try {
            $shiprocketOrder = $this->shiprocketOrderRepository->findOneByFieldOrFail('order_id', $orderId);
            $this->orderService->refreshTracking($shiprocketOrder);

            session()->flash('success', trans('shiprocket::app.admin.orders.tracking-updated'));
        } catch (Throwable $e) {
            session()->flash('error', trans('shiprocket::app.admin.orders.error', ['message' => $e->getMessage()]));
        }

        return redirect()->back();
    }
}
