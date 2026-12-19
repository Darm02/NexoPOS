<?php

use App\Http\Middleware\NsRestrictMiddleware;
use Illuminate\Support\Facades\Route;
use Modules\KumbrePanel\Http\Controllers\PanelController;

Route::prefix( 'kumbre' )->middleware( 'auth:sanctum' )->group( function () {
    Route::get( 'inventory', [ PanelController::class, 'inventory' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'kumbre.see.inventory-widget' ) );
    Route::get( 'oldest-items', [ PanelController::class, 'oldestItems' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'kumbre.see.oldest-items-widget' ) );
    Route::get( 'recent-sales', [ PanelController::class, 'recentSales' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'kumbre.see.recent-sales-widget' ) );
    Route::get( 'out-of-stock', [ PanelController::class, 'outOfStock' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'kumbre.see.out-of-stock-widget' ) );
} );
