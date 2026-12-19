<?php

namespace Modules\KumbrePanel\Widgets;

use App\Services\WidgetService;

class OldestItemsWidget extends WidgetService
{
    protected $vueComponent = 'nsKumbreOldest';

    protected string $layout = '1x3';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '1x3', '1x4' ];

    public function __construct()
    {
        $this->name = 'Prendas más antiguas';
        $this->description = 'Las prendas disponibles que llevan más días en la tienda.';
        $this->permission = 'kumbre.see.oldest-items-widget';
    }
}
