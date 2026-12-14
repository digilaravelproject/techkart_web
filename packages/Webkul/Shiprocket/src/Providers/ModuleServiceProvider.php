<?php

namespace Webkul\Shiprocket\Providers;

use Konekt\Concord\BaseModuleServiceProvider;
use Webkul\Shiprocket\Models\ShiprocketOrder;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Models.
     *
     * @var array
     */
    protected $models = [
        ShiprocketOrder::class,
    ];
}
