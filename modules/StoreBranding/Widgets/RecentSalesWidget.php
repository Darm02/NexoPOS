<?php

namespace Modules\StoreBranding\Widgets;

use App\Services\WidgetService;

class RecentSalesWidget extends WidgetService
{
    protected $vueComponent = 'nsBrandingSales';

    protected string $layout = '2x2';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '2x2', '2x3' ];

    public function __construct()
    {
        $this->name = __m( 'Latest sales', 'StoreBranding' );
        $this->description = __m( 'The latest items sold, with their picture.', 'StoreBranding' );
        $this->permission = 'storebranding.see.recent-sales-widget';
    }
}
