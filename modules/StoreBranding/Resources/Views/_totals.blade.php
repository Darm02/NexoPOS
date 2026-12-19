{{-- Parts, rule and total: the sum can be redone from what is visible. --}}
<table class="sb-sums">
    <tr>
        <td>{{ __m( 'Subtotal', 'StoreBranding' ) }} ({{ $taxNote }})</td>
        <td>{{ $money( $order->subtotal ) }}</td>
    </tr>
    @if ( $order->discount > 0 )
    <tr>
        <td>− {{ __m( 'Discount', 'StoreBranding' ) }}{{ $order->discount_type === 'percentage' ? ' (' . (float) $order->discount_percentage . ' %)' : '' }}</td>
        <td>{{ $money( $order->discount ) }}</td>
    </tr>
    @endif
    @if ( $order->total_coupons > 0 )
    <tr>
        <td>− {{ __m( 'Coupons', 'StoreBranding' ) }}</td>
        <td>{{ $money( $order->total_coupons ) }}</td>
    </tr>
    @endif
    @if ( $order->shipping > 0 )
    <tr>
        <td>+ {{ __m( 'Shipping', 'StoreBranding' ) }}</td>
        <td>{{ $money( $order->shipping ) }}</td>
    </tr>
    @endif
    @if ( ! $inclusive && $tax > 0 )
    <tr>
        <td>+ {{ $taxName }}</td>
        <td>{{ $money( $tax ) }}</td>
    </tr>
    @endif
    <tr class="sb-total">
        <td>{{ $totalLabel }}</td>
        <td>{{ $money( $order->total ) }}</td>
    </tr>
    @if ( $inclusive && $tax > 0 )
    <tr class="sb-note">
        <td>{{ sprintf( __m( '%s included in the total', 'StoreBranding' ), $taxName ) }}</td>
        <td>{{ $money( $tax ) }}</td>
    </tr>
    @endif
</table>

@if ( ! $voided )
<table class="sb-sums sb-payments">
    @if ( $option( 'ns_invoice_show_payment_rows', 'yes' ) === 'yes' )
    @foreach ( $order->payments as $payment )
    <tr>
        <td>{{ __m( 'Received', 'StoreBranding' ) }} · {{ $paymentTypes[ $payment[ 'identifier' ] ] ?? __m( 'Other payment method', 'StoreBranding' ) }}</td>
        <td>{{ $money( $payment[ 'value' ] ) }}</td>
    </tr>
    @endforeach
    @endif
    @if ( $option( 'ns_invoice_show_change_due', 'yes' ) !== 'no' )
    @if ( $due > 0 )
    <tr>
        <td><strong>{{ __m( 'Balance due', 'StoreBranding' ) }}</strong></td>
        <td><strong>{{ $money( $due ) }}</strong></td>
    </tr>
    @elseif ( $order->change > 0 )
    <tr>
        <td>{{ __m( 'Change given', 'StoreBranding' ) }}</td>
        <td>{{ $money( $order->change ) }}</td>
    </tr>
    @endif
    @endif
    @if ( in_array( $order->payment_status, [ 'refunded', 'partially_refunded' ] ) )
    @foreach ( $order->refunds as $refund )
    <tr>
        <td>{{ __m( 'Refunded to the customer', 'StoreBranding' ) }}</td>
        <td>{{ $money( $refund->total ) }}</td>
    </tr>
    @endforeach
    @endif
</table>
@endif
