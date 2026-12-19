<?php

namespace Modules\StoreBranding\Providers;

use App\Classes\Hook;
use App\Events\RenderFooterEvent;
use App\Services\WidgetService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\StoreBranding\Widgets\InventoryWidget;
use Modules\StoreBranding\Widgets\OldestItemsWidget;
use Modules\StoreBranding\Widgets\OutOfStockWidget;
use Modules\StoreBranding\Widgets\RecentSalesWidget;

class StoreBrandingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make( WidgetService::class )->registerWidgets( [
            InventoryWidget::class,
            OldestItemsWidget::class,
            RecentSalesWidget::class,
            OutOfStockWidget::class,
        ] );

        // Branded sales receipt (A4) and thermal ticket (80 mm).
        Hook::addFilter( 'ns-web-invoice-template', fn() => 'StoreBranding::invoice' );
        Hook::addFilter( 'ns-web-receipt-template', fn() => 'StoreBranding::receipt' );

        Hook::addFilter( 'ns-dashboard-menus', function ( $menus ) {
            if ( isset( $menus[ 'settings' ][ 'childrens' ] ) ) {
                $menus[ 'settings' ][ 'childrens' ][ 'store-branding' ] = [
                    'label' => __m( 'Branding', 'StoreBranding' ),
                    'permissions' => [ 'manage.options' ],
                    'href' => ns()->url( '/dashboard/settings/store-branding' ),
                ];
            }

            return $menus;
        }, 20 );

        Event::listen( RenderFooterEvent::class, function ( RenderFooterEvent $event ) {
            if ( $event->routeName === 'ns.dashboard.home' ) {
                $event->output->addView( 'StoreBranding::widgets' );
            }
        } );
    }
}
