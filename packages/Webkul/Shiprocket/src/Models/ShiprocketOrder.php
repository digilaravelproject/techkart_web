<?php

namespace Webkul\Shiprocket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;
use Webkul\Shiprocket\Contracts\ShiprocketOrder as ShiprocketOrderContract;

class ShiprocketOrder extends Model implements ShiprocketOrderContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'order_id',
        'shiprocket_order_id',
        'shiprocket_shipment_id',
        'awb_code',
        'courier_name',
        'label_url',
        'manifest_url',
        'status',
        'tracking_data',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'tracking_data' => 'array',
    ];

    /**
     * Get the order that owns the Shiprocket record.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderProxy::modelClass());
    }
}
