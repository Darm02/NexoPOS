<?php

use App\Classes\Hook;
use App\Models\Order;
use App\Models\Product;

/* Data shared by the sales receipt (A4) and the thermal ticket (80 mm). */
$lines = collect( Hook::filter( 'ns-receipt-products', $order->combinedProducts ) );
$skus = Product::whereIn( 'id', $lines->pluck( 'product_id' )->filter() )->pluck( 'sku', 'id' );
$money = fn( $value ) => (string) ns()->currency->define( $value );
$option = fn( $key, $default = null ) => ns()->option->get( $key, $default );

/* The brand color must be a hexadecimal color readable on white (WCAG AA). */
$defaultColor = '#1f2937';
$color = (string) $option( 'ns_branding_color' );
$color = preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : $defaultColor;
$luminance = collect( str_split( substr( $color, 1 ), 2 ) )
    ->map( fn( $hex ) => hexdec( $hex ) / 255 )
    ->map( fn( $c ) => $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) )
    ->zip( [ 0.2126, 0.7152, 0.0722 ] )
    ->sum( fn( $pair ) => $pair[0] * $pair[1] );
$color = 1.05 / ( $luminance + 0.05 ) >= 4.5 ? $color : $defaultColor;

$documentTitle = $option( 'ns_branding_document_title' ) ?: __m( 'Sales receipt', 'StoreBranding' );
$taxName = $option( 'ns_branding_tax_label' ) ?: __m( 'Tax', 'StoreBranding' );
$legalNote = $option( 'ns_branding_footer' );

$customer = trim( ( $order->customer->first_name ?? '' ) . ' ' . ( $order->customer->last_name ?? '' ) );
$cashier = trim( ( $order->user->first_name ?? '' ) . ' ' . ( $order->user->last_name ?? '' ) ) ?: $order->user->username;
$inclusive = $order->tax_type === 'inclusive';
$tax = (float) $order->tax_value + ( $inclusive ? 0 : (float) $order->products_tax_value );
/* The tax is only mentioned when the order has some. */
$taxNote = $tax > 0 ? sprintf( $inclusive ? __m( '%s included', 'StoreBranding' ) : __m( 'without %s', 'StoreBranding' ), $taxName ) : '';
$withNote = fn( $label ) => $taxNote === '' ? $label : $label . ' (' . $taxNote . ')';

$due = max( (float) $order->total - (float) $order->tendered, 0 );
$voided = $order->payment_status === Order::PAYMENT_VOID;
$totalLabel = $voided
    ? __m( 'Total of the voided order', 'StoreBranding' )
    : ( $due > 0 ? __m( 'Total to pay', 'StoreBranding' ) : __m( 'Total paid', 'StoreBranding' ) );
if ( $tax > 0 ) {
    $totalLabel .= ' (' . sprintf( $inclusive ? __m( '%s included', 'StoreBranding' ) : __m( 'with %s', 'StoreBranding' ), $taxName ) . ')';
}

/* The dashboard compiles the page with Vue, which drops <style> tags. */
$naked = request()->query( 'dash-visibility' ) === 'disabled';
$styleOpen = $naked ? '<style>' : '<component is="style">';
$styleClose = $naked ? '</style>' : '</component>';

$storeLines = array_filter( [
    $option( 'ns_store_additional' ),
    implode( ', ', array_filter( [ $option( 'ns_store_address' ), $option( 'ns_store_city' ) ] ) ),
    implode( ' · ', array_filter( [ $option( 'ns_store_phone' ), $option( 'ns_store_email' ) ] ) ),
] );
?>
