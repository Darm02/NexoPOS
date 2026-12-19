<?php

use App\Http\Middleware\NsRestrictMiddleware;
use Illuminate\Support\Facades\Route;
use Modules\StoreBranding\Http\Controllers\WidgetsController;

Route::prefix( 'store-branding' )->middleware( 'auth:sanctum' )->group( function () {
    Route::get( 'inventory', [ WidgetsController::class, 'inventory' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'storebranding.see.inventory-widget' ) );
    Route::get( 'oldest-items', [ WidgetsController::class, 'oldestItems' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'storebranding.see.oldest-items-widget' ) );
    Route::get( 'recent-sales', [ WidgetsController::class, 'recentSales' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'storebranding.see.recent-sales-widget' ) );
    Route::get( 'out-of-stock', [ WidgetsController::class, 'outOfStock' ] )
        ->middleware( NsRestrictMiddleware::arguments( 'storebranding.see.out-of-stock-widget' ) );
} );
