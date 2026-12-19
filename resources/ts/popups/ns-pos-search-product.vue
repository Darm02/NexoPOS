<template>
    <div id="product-search" class="ns-box shadow-lg w-95vw h-95vh md:h-[60vh] md:w-half flex flex-col overflow-hidden">
        <div class="p-2 border-b ns-box-header flex justify-between items-center">
            <h3 class="text-fontcolor">{{ __( 'Search Product' ) }}</h3>
            <div>
                <ns-close-button @click="popup.close()"></ns-close-button>
            </div>
        </div>
        <div class="flex-auto overflow-hidden flex flex-col">
            <div class="p-2 border-b ns-box-body">
                <div class="flex input-group info border-2 rounded overflow-hidden">
                    <input @keyup.enter="search()" v-model="searchValue" ref="searchField" type="text" placeholder="Nombre de la prenda o SKU" class="p-2  outline-hidden flex-auto text-font">
                    <button @click="search()" class="px-2">{{ __( 'Search' ) }}</button>
                </div>
            </div>
            <div class="overflow-y-auto ns-scrollbar flex-auto relative">
                <ul class="ns-vertical-menu">
                    <li v-for="product of products" :key="product.id" @click="addToCart( product )" class="cursor-pointer p-2 flex items-center gap-3 border-b">
                        <div class="w-14 h-14 shrink-0 rounded overflow-hidden flex items-center justify-center border">
                            <img v-if="foto( product )" :src="foto( product )" :alt="product.name" class="w-full h-full object-cover">
                            <i v-else class="las la-tshirt text-2xl text-fontcolor"></i>
                        </div>
                        <div class="flex-auto min-w-0">
                            <h2 class="text-fontcolor">{{ product.name }}</h2>
                            <small class="text-fontcolor text-xs">{{ detalle( product ) }}</small>
                        </div>
                        <div class="shrink-0 font-semibold text-fontcolor">{{ precio( product ) }}</div>
                    </li>
                </ul>
                <ul v-if="products.length === 0">
                    <li class="text-fontcolor text-center p-2">Escriba para buscar</li>
                </ul>
                <div v-if="isLoading" class="absolute h-full w-full flex items-center justify-center z-10 top-0" style="background: rgb(187 203 214 / 29%)">
                    <ns-spinner></ns-spinner>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import popupCloser from "~/libraries/popup-closer";
import popupResolver from '~/libraries/popup-resolver';
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import nsPosConfirmPopupVue from './ns-pos-confirm-popup.vue';
export default {
    name: 'ns-pos-search-product',
    props: [ 'popup' ],
    data() {
        return {
            searchValue: '',
            products: [],
            isLoading: false,
            debounce: null,
        }
    },
    watch:{
        searchValue() {
            clearTimeout( this.debounce );
            this.debounce   =   setTimeout( () => {
                this.search();
            }, 500 );
        }
    },
    mounted() {
        this.$refs.searchField.focus();

        /**
         * hotkey can't catch esc if
         * the focus is on the field.
         */
        this.$refs.searchField.addEventListener( 'keydown', ( e ) => {
            if ( e.keyCode === 27 ) {
                this.popupResolver( false );
            }
        });

        this.popupCloser();
    },
    methods: {
        __,
        
        popupCloser,
        popupResolver,

        foto( product ) {
            const fotos = product.galleries || [];
            const principal = fotos.find( item => item.featured ) || fotos[0];
            return principal ? principal.url : null;
        },

        detalle( product ) {
            const talla = /Talla:\s*(.+?)\.(\s|$)/.exec( product.description || '' );
            const stock = ( product.unit_quantities || [] ).reduce( ( suma, item ) => suma + Number( item.quantity ), 0 );
            const quedan = stock <= 0 ? 'Sin stock' : ( stock === 1 ? 'Queda 1' : 'Quedan ' + stock );
            return [ talla ? 'Talla ' + talla[1] : null, product.sku, quedan ].filter( Boolean ).join( ' · ' );
        },

        precio( product ) {
            const unidad = ( product.unit_quantities || [] )[0];
            return unidad ? Number( unidad.sale_price_gross ).toLocaleString( 'es-CL', { style: 'currency', currency: 'CLP', maximumFractionDigits: 0 } ) : '';
        },

        addToCart( product ) {
            this.popup.close();

            if ( parseInt( product.accurate_tracking ) === 1 ) {
                return Popup.show( nsPosConfirmPopupVue, {
                    title: __( 'Unable to add the product' ),
                    message: __( 'The product "{product}" can\'t be added from a search field, as "Accurate Tracking" is enabled. Would you like to learn more ?' ).replace( '{product}', product.name ),
                    onAction: ( action ) => {
                        if ( action ) {
                            window.open( 'https://my.nexopos.com/en/documentation/troubleshooting/accurate-tracking', '_blank' );
                        }
                    }
                });
            }

            POS.addToCart( product );
        },

        search() {
            this.isLoading  =   true;
            nsHttpClient.post( '/api/pos/catalog/products/search', { search: this.searchValue })
                .subscribe({
                    next: result => {
                        this.isLoading  =   false;
                        this.products   =   result;

                        if ( this.products.length === 1 ) {
                            this.addToCart( this.products[0] );
                        }

                        if ( this.products.length === 0 ) {
                            return nsSnackBar.info( __( 'No result to result match the search value provided.' ) );
                        }
                    },
                    error: ( error ) => {
                        this.isLoading  =   false;
                        nsSnackBar.error( error.message );
                    } 
                })
        }
    }
}
</script>
