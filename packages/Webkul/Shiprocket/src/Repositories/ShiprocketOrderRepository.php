<?php

namespace Webkul\Shiprocket\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Shiprocket\Contracts\ShiprocketOrder;

class ShiprocketOrderRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ShiprocketOrder::class;
    }
}
