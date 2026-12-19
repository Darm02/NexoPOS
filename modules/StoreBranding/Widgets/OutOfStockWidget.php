<?php

namespace Modules\StoreBranding\Widgets;

use App\Services\WidgetService;

class OutOfStockWidget extends WidgetService
{
    protected $vueComponent = 'nsBrandingOutOfStock';

    protected string $layout = '1x2';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '1x3', '2x2' ];

    public function __construct()
    {
        $this->name = __m( 'Out of stock', 'StoreBranding' );
        $this->description = __m( 'Items without stock.', 'StoreBranding' );
        $this->permission = 'storebranding.see.out-of-stock-widget';
    }
}
