<?php

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\NsRestrictAnyMiddleware;
use App\Http\Middleware\NsRestrictMiddleware;
use Illuminate\Support\Facades\Route;

/**
 * Every route serves the data of a dashboard widget, therefore it requires
 * the same permission the widget requires to be displayed.
 */
Route::middleware( NsRestrictMiddleware::arguments( 'read.dashboard' ) )->group( function () {
    Route::get( 'dashboard/day', [ DashboardController::class, 'getCards' ] )->middleware( NsRestrictAnyMiddleware::class . ':nexopos.see.sale-card-widget,nexopos.see.incomplete-sale-card-widget,nexopos.see.expense-card-widget' );
    Route::get( 'dashboard/best-customers', [ DashboardController::class, 'getBestCustomers' ] )->middleware( NsRestrictMiddleware::arguments( 'nexopos.see.best-customers-widget' ) );
    Route::get( 'dashboard/best-cashiers', [ DashboardController::class, 'getBestCashiers' ] )->middleware( NsRestrictMiddleware::arguments( 'nexopos.see.best-cashier-widget' ) );
    Route::get( 'dashboard/recent-orders', [ DashboardController::class, 'getRecentsOrders' ] )->middleware( NsRestrictMiddleware::arguments( 'nexopos.see.orders-summary-widget' ) );
    Route::get( 'dashboard/weeks', [ DashboardController::class, 'getWeekReports' ] )->middleware( NsRestrictMiddleware::arguments( 'nexopos.see.orders-chart-widget' ) );
} );
