<?php

namespace Modules\KumbrePanel\Widgets;

use App\Services\WidgetService;

class InventoryWidget extends WidgetService
{
    protected $vueComponent = 'nsKumbreInventory';

    protected string $layout = '1x3';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x3', '1x4', '2x3' ];

    public function __construct()
    {
        $this->name = 'Inventario por categoría';
        $this->description = 'Prendas disponibles y su valor a precio de venta, por categoría.';
        $this->permission = 'kumbre.see.inventory-widget';
    }
}
