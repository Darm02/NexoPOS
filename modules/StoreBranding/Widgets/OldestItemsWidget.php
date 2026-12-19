<?php

namespace Modules\StoreBranding\Widgets;

use App\Services\WidgetService;

class OldestItemsWidget extends WidgetService
{
    protected $vueComponent = 'nsBrandingOldest';

    protected string $layout = '1x3';

    protected string $layoutPolicy = 'restricted';

    protected array $supportedLayouts = [ '1x2', '1x3', '1x4' ];

    public function __construct()
    {
        $this->name = __m( 'Oldest items', 'StoreBranding' );
        $this->description = __m( 'Available items that have been in the store the longest.', 'StoreBranding' );
        $this->permission = 'storebranding.see.oldest-items-widget';
    }
}
