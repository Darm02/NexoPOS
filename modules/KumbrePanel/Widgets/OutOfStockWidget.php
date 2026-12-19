<?php

namespace Modules\KumbrePanel\Widgets;

use App\Services\WidgetService;

class OutOfStockWidget extends WidgetService
{
    protected $vueComponent = 'nsKumbreOutOfStock';

    protected string $layout = '1x2';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '1x3', '2x2' ];

    public function __construct()
    {
        $this->name = 'Sin stock';
        $this->description = 'Prendas agotadas, para retirarlas o reponerlas.';
        $this->permission = 'kumbre.see.out-of-stock-widget';
    }
}
