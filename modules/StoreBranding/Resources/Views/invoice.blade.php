<?php require base_path( 'modules/StoreBranding/Resources/data.php' ); ?>
<?php
$scale = min( 200, max( 70, (int) $option( 'ns_invoice_font_scale', 100 ) ) );
$logo = $option( 'ns_invoice_logo' ) ?: $option( 'ns_store_rectangle_logo' );
$columns = array_filter( [ $option( 'ns_invoice_column_a' ) ? 'ns_invoice_column_a' : null, $option( 'ns_invoice_column_b' ) ? 'ns_invoice_column_b' : null ] );
$showUnitPrice = $option( 'ns_invoice_show_unit_price', 'yes' ) !== 'no';
$showDiscount = $option( 'ns_invoice_show_discount', 'yes' ) !== 'no' && $lines->sum( fn( $line ) => (float) $line->discount ) > 0;
?>
{!! $styleOpen !!}
    .sb-doc { background: #fff; color: #1e1e1e; max-width: 210mm; margin: 0 auto; padding: 28px; font-size: 14px; line-height: 1.45; zoom: {{ $scale }}%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sb-doc * { color: inherit; }
    .sb-header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; border-bottom: 3px solid {{ $color }}; padding-bottom: 14px; }
    .sb-header img { max-height: 64px; max-width: 260px; }
    .sb-doc h2 { color: {{ $color }}; font-size: 22px; font-weight: 700; margin: 0; text-align: right; }
    .sb-right { text-align: right; }
    .sb-info { display: flex; flex-wrap: wrap; gap: 24px; margin: 16px 0; }
    .sb-info b { display: block; font-size: 12px; color: {{ $color }}; }
    .sb-items { width: 100%; border-collapse: collapse; }
    .sb-items th { background: #f3f4f6; color: {{ $color }}; font-weight: 700; padding: 8px; text-align: right; font-size: 13px; }
    .sb-items td { padding: 8px; border-bottom: 1px solid #d1d5db; text-align: right; vertical-align: top; }
    .sb-items th:first-child, .sb-items td:first-child { text-align: left; }
    .sb-sku { display: block; font-size: 12px; color: #4a4a4a; }
    .sb-sums { margin: 12px 0 0 auto; width: 100%; max-width: 380px; border-collapse: collapse; }
    .sb-sums td { padding: 3px 8px; }
    .sb-sums td:last-child { text-align: right; white-space: nowrap; }
    .sb-total td { border-top: 2px solid {{ $color }}; font-size: 18px; font-weight: 700; color: {{ $color }}; padding-top: 8px; }
    .sb-note td { font-size: 12px; color: #4a4a4a; }
    .sb-payments { border-top: 1px solid #d1d5db; padding-top: 6px; }
    .sb-footer { margin-top: 28px; text-align: center; border-top: 1px solid #d1d5db; padding-top: 12px; font-size: 13px; }
{!! $styleClose !!}
<div class="sb-doc" v-pre>
    <div class="sb-header">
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
        <div class="sb-right">
            <h2>{{ $documentTitle }}</h2>
            <div>{{ __m( 'No.', 'StoreBranding' ) }} {{ $order->code }}</div>
            <div>{{ ns()->date->getFormatted( $order->created_at ) }}</div>
        </div>
    </div>

    <div class="sb-info">
        <div><b>{{ __m( 'Customer', 'StoreBranding' ) }}</b>{{ $customer ?: __m( 'Walk-in customer', 'StoreBranding' ) }}</div>
        <div><b>{{ __m( 'Served by', 'StoreBranding' ) }}</b>{{ $cashier }}</div>
        <div><b>{{ __m( 'Delivery', 'StoreBranding' ) }}</b>{{ $ordersService->getTypeLabel( $order->type ) }}</div>
        <div><b>{{ __m( 'Payment status', 'StoreBranding' ) }}</b>{{ $ordersService->getPaymentLabel( $order->payment_status ) }}</div>
        @foreach ( $columns as $column )
        <div>{!! nl2br( e( $ordersService->orderTemplateMapping( $column, $order ) ) ) !!}</div>
        @endforeach
    </div>

    <table class="sb-items">
        <thead>
            <tr>
                <th>{{ __m( 'Product', 'StoreBranding' ) }}</th>
                <th>{{ __m( 'Quantity', 'StoreBranding' ) }}</th>
                @if ( $showUnitPrice )<th>{{ __m( 'Unit price', 'StoreBranding' ) }}</th>@endif
                @if ( $showDiscount )<th>{{ __m( 'Discount included', 'StoreBranding' ) }}</th>@endif
                <th>{{ $withNote( __m( 'Amount', 'StoreBranding' ) ) }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ( $lines as $line )
            <tr>
                <td>
                    {{ $line->name }}
                    <span class="sb-sku">{{ implode( ' · ', array_filter( [ $line->unit->name ?? null, $skus[ $line->product_id ] ?? null ] ) ) }}</span>
                </td>
                <td>{{ (float) $line->quantity }}</td>
                @if ( $showUnitPrice )<td>{{ $money( $line->unit_price ) }}</td>@endif
                @if ( $showDiscount )<td>{{ $money( $line->discount ) }}</td>@endif
                <td>{{ $money( $line->total_price ) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @include( 'StoreBranding::_totals' )

    <div class="sb-footer">
        @if ( $order->note_visibility === 'visible' && $order->note )
        <p><strong>{{ __m( 'Note', 'StoreBranding' ) }}:</strong> {{ $order->note }}</p>
        @endif
        @if ( $option( 'ns_invoice_footer' ) )
        <p>{!! nl2br( e( $option( 'ns_invoice_footer' ) ) ) !!}</p>
        @endif
        @if ( $legalNote )
        <p><strong>{!! nl2br( e( $legalNote ) ) !!}</strong></p>
        @endif
    </div>
</div>
@includeWhen( request()->query( 'autoprint' ) === 'true', '/pages/dashboard/orders/templates/_autoprint' )
