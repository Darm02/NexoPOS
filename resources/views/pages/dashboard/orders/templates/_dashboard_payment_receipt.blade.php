@extends( 'layout.dashboard' )
@section( 'layout.dashboard.body' )
    <div>
        @include( Hook::filter( 'ns-dashboard-header-file', '../common/dashboard-header' ) )
        <div id="dashboard-content" class="px-4">
            <div v-pre class="page-inner-header mb-4">
                <h3 class="text-3xl text-gray-800 font-bold">{{ sprintf( __( 'Payment Receipt — %s' ), $order->code ) }}</h3>
                <p class="text-gray-600">{{ __( 'Payment receipt' ) }}</p>
            </div>
            <div class="my-2 w-full mx-auto">                
                <ns-link type="info" href="{{ ns()->url( '/dashboard/orders/receipt/' . $order->id . '?dash-visibility=disabled' ) }}">{{ __( 'Hide Dashboard' ) }}</ns-link>
                {{-- v-pre: the document contains user data, Vue must not compile it --}}
                <div v-pre>
                    @include( 'pages.dashboard.orders.templates._payment_receipt' )
                </div>
            </div>
        </div>
    </div>
@endsection