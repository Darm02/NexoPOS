<?php require base_path( 'modules/StoreBranding/Resources/data.php' ); ?>
<?php
$scale = min( 200, max( 70, (int) $option( 'ns_invoice_receipt_font_scale', 100 ) ) );
$logo = $option( 'ns_invoice_receipt_logo' ) ?: $option( 'ns_store_rectangle_logo' );
$columns = array_filter( [ $option( 'ns_invoice_receipt_column_a' ) ? 'ns_invoice_receipt_column_a' : null, $option( 'ns_invoice_receipt_column_b' ) ? 'ns_invoice_receipt_column_b' : null ] );
?>
{!! $styleOpen !!}
    @page { margin: 3mm; }
    .sb-ticket { background: #fff; color: #000; width: 80mm; max-width: 100%; margin: 0 auto; padding: 10px; font-size: 12px; line-height: 1.4; zoom: {{ $scale }}%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sb-ticket * { color: inherit; }
    .sb-center { text-align: center; }
    .sb-center img { max-width: 90%; max-height: 52px; margin: 0 auto 4px; display: block; }
    .sb-cut { border-top: 1px dashed #000; margin: 8px 0; }
    .sb-ticket table { width: 100%; border-collapse: collapse; }
    .sb-ticket td { padding: 2px 0; vertical-align: top; }
    .sb-ticket td:last-child { text-align: right; white-space: nowrap; padding-left: 8px; }
    .sb-total td { border-top: 1px solid #000; font-size: 14px; font-weight: 700; padding-top: 4px; }
    .sb-note td { font-size: 11px; }
    .sb-payments { border-top: 1px dashed #000; margin-top: 6px; }
{!! $styleClose !!}
<div class="sb-ticket" v-pre>
    <div class="sb-center">
        @if ( $logo )
        <img src="{{ $logo }}" alt="{{ $option( 'ns_store_name' ) }}">
        @else
        <strong>{{ $option( 'ns_store_name' ) }}</strong>
        @endif
        @foreach ( $storeLines as $storeLine )
        <div>{{ $storeLine }}</div>
        @endforeach
    </div>
    <div class="sb-cut"></div>
    <div>{{ $documentTitle }} {{ __m( 'No.', 'StoreBranding' ) }} {{ $order->code }}</div>
    <div>{{ ns()->date->getFormatted( $order->created_at ) }}</div>
    <div>{{ __m( 'Customer', 'StoreBranding' ) }}: {{ $customer ?: __m( 'Walk-in customer', 'StoreBranding' ) }}</div>
    <div>{{ __m( 'Served by', 'StoreBranding' ) }}: {{ $cashier }}</div>
    @foreach ( $columns as $column )
    <div>{!! nl2br( e( $ordersService->orderTemplateMapping( $column, $order ) ) ) !!}</div>
    @endforeach
    <div class="sb-cut"></div>
    <table>
        @foreach ( $lines as $line )
        <tr>
            <td>
                {{ $line->name }}<br>
                {{ implode( ' · ', array_filter( [ $line->unit->name ?? null, $skus[ $line->product_id ] ?? null ] ) ) }}<br>
                {{ (float) $line->quantity }} × {{ $money( $line->unit_price ) }}
                @if ( $line->discount > 0 )<br>{{ __m( 'Discount already applied', 'StoreBranding' ) }}: {{ $money( $line->discount ) }}@endif
            </td>
            <td>{{ $money( $line->total_price ) }}</td>
        </tr>
        @endforeach
    </table>
    <div class="sb-cut"></div>
    @include( 'StoreBranding::_totals' )
    <div class="sb-cut"></div>
    <div class="sb-center">
        @if ( $order->note_visibility === 'visible' && $order->note )
        <p>{{ __m( 'Note', 'StoreBranding' ) }}: {{ $order->note }}</p>
        @endif
        @if ( $option( 'ns_invoice_receipt_footer' ) )
        <p>{!! nl2br( e( $option( 'ns_invoice_receipt_footer' ) ) ) !!}</p>
        @endif
        @if ( $legalNote )
        <p><strong>{!! nl2br( e( $legalNote ) ) !!}</strong></p>
        @endif
    </div>
</div>
@includeWhen( request()->query( 'autoprint' ) === 'true', '/pages/dashboard/orders/templates/_autoprint' )
