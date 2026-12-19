<?php

namespace Modules\KumbrePanel\Widgets;

use App\Services\WidgetService;

class RecentSalesWidget extends WidgetService
{
    protected $vueComponent = 'nsKumbreSales';

    protected string $layout = '2x2';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '2x2', '2x3' ];

    public function __construct()
    {
        $this->name = 'Últimas ventas';
        $this->description = 'Las últimas prendas vendidas, con su foto.';
        $this->permission = 'kumbre.see.recent-sales-widget';
    }
}
