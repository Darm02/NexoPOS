<?php

namespace Modules\KumbrePanel\Providers;

use App\Classes\Hook;
use App\Events\RenderFooterEvent;
use App\Services\WidgetService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\KumbrePanel\Widgets\InventoryWidget;
use Modules\KumbrePanel\Widgets\OldestItemsWidget;
use Modules\KumbrePanel\Widgets\OutOfStockWidget;
use Modules\KumbrePanel\Widgets\RecentSalesWidget;

class KumbrePanelServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make( WidgetService::class )->registerWidgets( [
            InventoryWidget::class,
            OldestItemsWidget::class,
            RecentSalesWidget::class,
            OutOfStockWidget::class,
        ] );

        // Comprobante (A4) y recibo (80 mm) con la marca de la tienda.
        Hook::addFilter( 'ns-web-invoice-template', fn() => 'KumbrePanel::comprobante' );
        Hook::addFilter( 'ns-web-receipt-template', fn() => 'KumbrePanel::recibo' );

        Event::listen( RenderFooterEvent::class, function ( RenderFooterEvent $event ) {
            if ( $event->routeName === 'ns.dashboard.home' ) {
                $event->output->addView( 'KumbrePanel::widgets' );
            }
        } );
    }
}
