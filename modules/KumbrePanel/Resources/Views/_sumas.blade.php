{{-- Partes, línea y total: la cuenta se puede rehacer con lo que se ve. --}}
<table class="kb-sumas">
    <tr>
        <td>Subtotal ({{ $taxNote }})</td>
        <td>{{ $money( $order->subtotal ) }}</td>
    </tr>
    @if ( $order->discount > 0 )
    <tr>
        <td>− Descuento{{ $order->discount_type === 'percentage' ? ' (' . (float) $order->discount_percentage . ' %)' : '' }}</td>
        <td>{{ $money( $order->discount ) }}</td>
    </tr>
    @endif
    @if ( $order->total_coupons > 0 )
    <tr>
        <td>− Cupones</td>
        <td>{{ $money( $order->total_coupons ) }}</td>
    </tr>
    @endif
    @if ( $order->shipping > 0 )
    <tr>
        <td>+ Envío</td>
        <td>{{ $money( $order->shipping ) }}</td>
    </tr>
    @endif
    @if ( ! $inclusive && $tax > 0 )
    <tr>
        <td>+ IVA</td>
        <td>{{ $money( $tax ) }}</td>
    </tr>
    @endif
    <tr class="kb-total">
        <td>{{ $totalLabel }}</td>
        <td>{{ $money( $order->total ) }}</td>
    </tr>
    @if ( $inclusive && $tax > 0 )
    <tr class="kb-nota">
        <td>IVA incluido en el total</td>
        <td>{{ $money( $tax ) }}</td>
    </tr>
    @endif
</table>

@if ( ! $voided )
<table class="kb-sumas kb-pagos">
    @if ( $option( 'ns_invoice_show_payment_rows', 'yes' ) === 'yes' )
    @foreach ( $order->payments as $payment )
    <tr>
        <td>Recibido · {{ $paymentTypes[ $payment[ 'identifier' ] ] ?? 'Otra forma de pago' }}</td>
        <td>{{ $money( $payment[ 'value' ] ) }}</td>
    </tr>
    @endforeach
    @endif
    @if ( $option( 'ns_invoice_show_change_due', 'yes' ) !== 'no' )
    @if ( $due > 0 )
    <tr>
        <td><strong>Saldo por pagar</strong></td>
        <td><strong>{{ $money( $due ) }}</strong></td>
    </tr>
    @elseif ( $order->change > 0 )
    <tr>
        <td>Vuelto entregado</td>
        <td>{{ $money( $order->change ) }}</td>
    </tr>
    @endif
    @endif
    @if ( in_array( $order->payment_status, [ 'refunded', 'partially_refunded' ] ) )
    @foreach ( $order->refunds as $refund )
    <tr>
        <td>Devuelto al cliente</td>
        <td>{{ $money( $refund->total ) }}</td>
    </tr>
    @endforeach
    @endif
</table>
@endif
