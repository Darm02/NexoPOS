<?php

namespace Modules\StoreBranding\Widgets;

use App\Services\WidgetService;

class InventoryWidget extends WidgetService
{
    protected $vueComponent = 'nsBrandingInventory';

    protected string $layout = '1x3';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x3', '1x4', '2x3' ];

    public function __construct()
    {
        $this->name = __m( 'Inventory by category', 'StoreBranding' );
        $this->description = __m( 'Available items and their value at sale price, by category.', 'StoreBranding' );
        $this->permission = 'storebranding.see.inventory-widget';
    }
}
