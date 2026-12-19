<?php require base_path( 'modules/KumbrePanel/Resources/datos.php' ); ?>
<?php
$scale = min( 200, max( 70, (int) $option( 'ns_invoice_font_scale', 100 ) ) );
$logo = $option( 'ns_invoice_logo' ) ?: $option( 'ns_store_rectangle_logo' );
$columns = array_filter( [ $option( 'ns_invoice_column_a' ) ? 'ns_invoice_column_a' : null, $option( 'ns_invoice_column_b' ) ? 'ns_invoice_column_b' : null ] );
$showUnitPrice = $option( 'ns_invoice_show_unit_price', 'yes' ) !== 'no';
$showDiscount = $option( 'ns_invoice_show_discount', 'yes' ) !== 'no' && $lines->sum( fn( $line ) => (float) $line->discount ) > 0;
?>
<style>
    .kb-doc { background: #fff; color: #1e1e1e; max-width: 210mm; margin: 0 auto; padding: 28px; font-size: 14px; line-height: 1.45; zoom: {{ $scale }}%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .kb-doc * { color: inherit; }
    .kb-cabecera { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; border-bottom: 3px solid #1f4d3a; padding-bottom: 14px; }
    .kb-cabecera img { max-height: 64px; max-width: 260px; }
    .kb-doc h2 { color: #1f4d3a; font-size: 22px; font-weight: 700; margin: 0; text-align: right; }
    .kb-derecha { text-align: right; }
    .kb-datos { display: flex; flex-wrap: wrap; gap: 24px; margin: 16px 0; }
    .kb-datos b { display: block; font-size: 12px; color: #1f4d3a; }
    .kb-prendas { width: 100%; border-collapse: collapse; }
    .kb-prendas th { background: #f3ede2; color: #1f4d3a; font-weight: 700; padding: 8px; text-align: right; font-size: 13px; }
    .kb-prendas td { padding: 8px; border-bottom: 1px solid #d6cfc0; text-align: right; vertical-align: top; }
    .kb-prendas th:first-child, .kb-prendas td:first-child { text-align: left; }
    .kb-sku { display: block; font-size: 12px; color: #4a4a4a; }
    .kb-sumas { margin: 12px 0 0 auto; width: 100%; max-width: 380px; border-collapse: collapse; }
    .kb-sumas td { padding: 3px 8px; }
    .kb-sumas td:last-child { text-align: right; white-space: nowrap; }
    .kb-total td { border-top: 2px solid #1f4d3a; font-size: 18px; font-weight: 700; color: #1f4d3a; padding-top: 8px; }
    .kb-nota td { font-size: 12px; color: #4a4a4a; }
    .kb-pagos { border-top: 1px solid #d6cfc0; padding-top: 6px; }
    .kb-pie { margin-top: 28px; text-align: center; border-top: 1px solid #d6cfc0; padding-top: 12px; font-size: 13px; }
</style>
<div class="kb-doc">
    <div class="kb-cabecera">
        <div>
            @if ( $logo )
            <img src="{{ $logo }}" alt="{{ $option( 'ns_store_name' ) }}">
            @else
            <h2>{{ $option( 'ns_store_name' ) }}</h2>
            @endif
            @foreach ( $storeLines as $storeLine )
            <div>{{ $storeLine }}</div>
            @endforeach
        </div>
        <div class="kb-derecha">
            <h2>Comprobante de venta</h2>
            <div>N.º {{ $order->code }}</div>
            <div>{{ ns()->date->getFormatted( $order->created_at ) }}</div>
        </div>
    </div>

    <div class="kb-datos">
        <div><b>Cliente</b>{{ $customer ?: 'Cliente mostrador' }}</div>
        <div><b>Atendido por</b>{{ $cashier }}</div>
        <div><b>Entrega</b>{{ $ordersService->getTypeLabel( $order->type ) }}</div>
        <div><b>Estado del pago</b>{{ $ordersService->getPaymentLabel( $order->payment_status ) }}</div>
        @foreach ( $columns as $column )
        <div>{!! nl2br( e( $ordersService->orderTemplateMapping( $column, $order ) ) ) !!}</div>
        @endforeach
    </div>

    <table class="kb-prendas">
        <thead>
            <tr>
                <th>Prenda</th>
                <th>Cantidad</th>
                @if ( $showUnitPrice )<th>Precio unitario</th>@endif
                @if ( $showDiscount )<th>Descuento incluido</th>@endif
                <th>Importe ({{ $taxNote }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach ( $lines as $line )
            <tr>
                <td>
                    {{ $line->name }}
                    <span class="kb-sku">{{ implode( ' · ', array_filter( [ $line->unit->name ?? null, $skus[ $line->product_id ] ?? null ] ) ) }}</span>
                </td>
                <td>{{ (float) $line->quantity }}</td>
                @if ( $showUnitPrice )<td>{{ $money( $line->unit_price ) }}</td>@endif
                @if ( $showDiscount )<td>{{ $money( $line->discount ) }}</td>@endif
                <td>{{ $money( $line->total_price ) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @include( 'KumbrePanel::_sumas' )

    <div class="kb-pie">
        @if ( $order->note_visibility === 'visible' && $order->note )
        <p><strong>Nota:</strong> {{ $order->note }}</p>
        @endif
        @if ( $option( 'ns_invoice_footer' ) )
        <p>{!! nl2br( e( $option( 'ns_invoice_footer' ) ) ) !!}</p>
        @endif
        <p><strong>Documento sin validez tributaria</strong></p>
    </div>
</div>
@includeWhen( request()->query( 'autoprint' ) === 'true', '/pages/dashboard/orders/templates/_autoprint' )
