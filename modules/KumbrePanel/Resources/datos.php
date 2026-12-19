<?php

use App\Classes\Hook;
use App\Models\Order;
use App\Models\Product;

/* Datos comunes del comprobante (A4) y del recibo (80 mm). */
$lines = collect( Hook::filter( 'ns-receipt-products', $order->combinedProducts ) );
$skus = Product::whereIn( 'id', $lines->pluck( 'product_id' )->filter() )->pluck( 'sku', 'id' );
$money = fn( $value ) => (string) ns()->currency->define( $value );
$option = fn( $key, $default = null ) => ns()->option->get( $key, $default );

$customer = trim( ( $order->customer->first_name ?? '' ) . ' ' . ( $order->customer->last_name ?? '' ) );
$cashier = trim( ( $order->user->first_name ?? '' ) . ' ' . ( $order->user->last_name ?? '' ) ) ?: $order->user->username;
$inclusive = $order->tax_type === 'inclusive';
$tax = (float) $order->tax_value + ( $inclusive ? 0 : (float) $order->products_tax_value );
$taxNote = $inclusive ? 'IVA incluido' : 'sin IVA';

$due = max( (float) $order->total - (float) $order->tendered, 0 );
$voided = $order->payment_status === Order::PAYMENT_VOID;
$totalLabel = $voided
    ? 'Total del pedido anulado'
    : ( $due > 0 ? 'Total a pagar' : 'Total pagado' );
$totalLabel .= $inclusive ? ' (IVA incluido)' : ' (con IVA)';

$storeLines = array_filter( [
    $option( 'ns_store_additional' ),
    implode( ', ', array_filter( [ $option( 'ns_store_address' ), $option( 'ns_store_city' ) ] ) ),
    implode( ' · ', array_filter( [ $option( 'ns_store_phone' ), $option( 'ns_store_email' ) ] ) ),
] );
?>
