<?php require base_path( 'modules/KumbrePanel/Resources/datos.php' ); ?>
<?php
$scale = min( 200, max( 70, (int) $option( 'ns_invoice_receipt_font_scale', 100 ) ) );
$logo = $option( 'ns_invoice_receipt_logo' ) ?: $option( 'ns_store_rectangle_logo' );
$columns = array_filter( [ $option( 'ns_invoice_receipt_column_a' ) ? 'ns_invoice_receipt_column_a' : null, $option( 'ns_invoice_receipt_column_b' ) ? 'ns_invoice_receipt_column_b' : null ] );
?>
<style>
    @page { margin: 3mm; }
    .kb-recibo { background: #fff; color: #000; width: 80mm; max-width: 100%; margin: 0 auto; padding: 10px; font-size: 12px; line-height: 1.4; zoom: {{ $scale }}%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .kb-recibo * { color: inherit; }
    .kb-centro { text-align: center; }
    .kb-centro img { max-width: 90%; max-height: 52px; margin: 0 auto 4px; display: block; }
    .kb-corte { border-top: 1px dashed #000; margin: 8px 0; }
    .kb-recibo table { width: 100%; border-collapse: collapse; }
    .kb-recibo td { padding: 2px 0; vertical-align: top; }
    .kb-recibo td:last-child { text-align: right; white-space: nowrap; padding-left: 8px; }
    .kb-total td { border-top: 1px solid #000; font-size: 14px; font-weight: 700; padding-top: 4px; }
    .kb-nota td { font-size: 11px; }
    .kb-pagos { border-top: 1px dashed #000; margin-top: 6px; }
</style>
<div class="kb-recibo">
    <div class="kb-centro">
        @if ( $logo )
        <img src="{{ $logo }}" alt="{{ $option( 'ns_store_name' ) }}">
        @else
        <strong>{{ $option( 'ns_store_name' ) }}</strong>
        @endif
        @foreach ( $storeLines as $storeLine )
        <div>{{ $storeLine }}</div>
        @endforeach
    </div>
    <div class="kb-corte"></div>
    <div>Recibo de venta N.º {{ $order->code }}</div>
    <div>{{ ns()->date->getFormatted( $order->created_at ) }}</div>
    <div>Cliente: {{ $customer ?: 'Cliente mostrador' }}</div>
    <div>Atendido por: {{ $cashier }}</div>
    @foreach ( $columns as $column )
    <div>{!! nl2br( e( $ordersService->orderTemplateMapping( $column, $order ) ) ) !!}</div>
    @endforeach
    <div class="kb-corte"></div>
    <table>
        @foreach ( $lines as $line )
        <tr>
            <td>
                {{ $line->name }}<br>
                {{ implode( ' · ', array_filter( [ $line->unit->name ?? null, $skus[ $line->product_id ] ?? null ] ) ) }}<br>
                {{ (float) $line->quantity }} × {{ $money( $line->unit_price ) }}
                @if ( $line->discount > 0 )<br>Descuento ya aplicado: {{ $money( $line->discount ) }}@endif
            </td>
            <td>{{ $money( $line->total_price ) }}</td>
        </tr>
        @endforeach
    </table>
    <div class="kb-corte"></div>
    @include( 'KumbrePanel::_sumas' )
    <div class="kb-corte"></div>
    <div class="kb-centro">
        @if ( $order->note_visibility === 'visible' && $order->note )
        <p>Nota: {{ $order->note }}</p>
        @endif
        @if ( $option( 'ns_invoice_receipt_footer' ) )
        <p>{!! nl2br( e( $option( 'ns_invoice_receipt_footer' ) ) ) !!}</p>
        @endif
        <p><strong>Documento sin validez tributaria</strong></p>
    </div>
</div>
@includeWhen( request()->query( 'autoprint' ) === 'true', '/pages/dashboard/orders/templates/_autoprint' )
