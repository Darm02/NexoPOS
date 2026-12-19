<?php
$labels = [
    'loadError' => __m( 'The data could not be loaded. Open the dashboard again.', 'StoreBranding' ),
    'noStock' => __m( 'No products available.', 'StoreBranding' ),
    'item' => __m( 'item', 'StoreBranding' ),
    'items' => __m( 'items', 'StoreBranding' ),
    'stockValue' => __m( 'Value at sale price', 'StoreBranding' ),
    'taxIncluded' => __m( 'tax included', 'StoreBranding' ),
    'daysInStore' => __m( 'days in store', 'StoreBranding' ),
    'dayInStore' => __m( 'day in store', 'StoreBranding' ),
    'noSales' => __m( 'No paid sales yet.', 'StoreBranding' ),
    'soldBy' => __m( 'sold by', 'StoreBranding' ),
    'forUnits' => __m( 'for', 'StoreBranding' ),
    'units' => __m( 'units', 'StoreBranding' ),
    'salesNote' => __m( 'Amount of each line, before discounts applied to the whole sale.', 'StoreBranding' ),
    'noneOut' => __m( 'No products are out of stock.', 'StoreBranding' ),
    'outOne' => __m( 'product out of stock', 'StoreBranding' ),
    'outMany' => __m( 'products out of stock', 'StoreBranding' ),
    'inventory' => __m( 'Inventory by category', 'StoreBranding' ),
    'oldest' => __m( 'Oldest items', 'StoreBranding' ),
    'sales' => __m( 'Latest sales', 'StoreBranding' ),
    'out' => __m( 'Out of stock', 'StoreBranding' ),
];
?>
<script>window.storeBrandingLabels = @json( $labels );</script>
@verbatim
<style>
    .sb-body { flex: 1 1 0; min-height: 16rem; overflow-y: auto; display: flex; flex-direction: column; }
    .sb-state { margin: auto; padding: 1rem; text-align: center; }
    .sb-row { display: flex; align-items: center; gap: .625rem; padding: .375rem .75rem; border-bottom: 1px solid color-mix(in srgb, currentColor 18%, transparent); }
    .sb-photo { width: 2.5rem; height: 2.5rem; object-fit: cover; border-radius: .25rem; flex: none; }
    .sb-main { flex: 1 1 auto; min-width: 0; }
    .sb-name { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sb-side { flex: none; text-align: right; white-space: nowrap; }
    .sb-total { margin-top: auto; padding: .5rem .75rem; border-top: 3px double currentColor; }
    .sb-note { padding: .375rem .75rem; }
</style>
<script type="module">
/*
 * The dashboard looks every component up in window[name] and the NexoPOS Vue
 * runtime compiles the templates in the browser.
 */
const L = window.storeBrandingLabels;

const storeWidget = ( title, url, body ) => window.defineComponent({
    props: [ 'widget' ],
    emits: [ 'onRemove' ],
    data: () => ({ loading: true, failed: false, data: null, L }),
    mounted() {
        nsHttpClient.get( url ).subscribe({
            next: data => { this.data = data; this.loading = false; },
            error: () => { this.failed = true; this.loading = false; },
        });
    },
    template: `
        <div class="ns-box flex flex-auto flex-col shadow rounded-lg overflow-hidden">
            <div class="ns-box-header flex justify-between items-center border-b w-full p-2">
                <h5>${ title }</h5>
                <div class="flex items-center justify-between">
                    <div class="px-1"><ns-widget-layout-selector :widget="widget"></ns-widget-layout-selector></div>
                    <div class="px-1"><ns-icon-button class="widget-handle" className="la-expand-arrows-alt"></ns-icon-button></div>
                    <div class="px-1"><ns-close-button @click="$emit( 'onRemove' )"></ns-close-button></div>
                </div>
            </div>
            <div class="sb-body text-sm">
                <div v-if="loading" class="sb-state"><ns-spinner size="12" border="4"></ns-spinner></div>
                <div v-else-if="failed" class="sb-state">{{ L.loadError }}</div>
                <template v-else>${ body }</template>
            </div>
        </div>
    `,
});

const photo = `<img v-if="item.image" :src="item.image" alt="" class="sb-photo">`;

window.nsBrandingInventory = storeWidget( L.inventory, '/api/store-branding/inventory', `
    <div v-if="data.categories.length === 0" class="sb-state">{{ L.noStock }}</div>
    <template v-else>
        <div v-for="category of data.categories" :key="category.name" class="sb-row">
            <div class="sb-main">
                <div class="sb-name">{{ category.name }}</div>
                <div>{{ category.quantity }} {{ category.quantity === 1 ? L.item : L.items }}</div>
            </div>
            <div class="sb-side">{{ category.value }}</div>
        </div>
        <div class="sb-total flex justify-between items-center">
            <div>
                <div class="font-bold">{{ L.stockValue }}</div>
                <div>{{ data.quantity }} {{ L.items }}, {{ L.taxIncluded }}</div>
            </div>
            <div class="sb-side font-bold text-lg">{{ data.value }}</div>
        </div>
    </template>
` );

window.nsBrandingOldest = storeWidget( L.oldest, '/api/store-branding/oldest-items', `
    <div v-if="data.length === 0" class="sb-state">{{ L.noStock }}</div>
    <div v-for="item of data" :key="item.id" class="sb-row">
        ${ photo }
        <div class="sb-main">
            <div class="sb-name" :title="item.name">{{ item.name }}</div>
            <div>{{ item.days }} {{ item.days === 1 ? L.dayInStore : L.daysInStore }}</div>
        </div>
        <div class="sb-side">{{ item.price }}</div>
    </div>
` );

window.nsBrandingSales = storeWidget( L.sales, '/api/store-branding/recent-sales', `
    <div v-if="data.length === 0" class="sb-state">{{ L.noSales }}</div>
    <template v-else>
        <div v-for="item of data" :key="item.id" class="sb-row">
            ${ photo }
            <div class="sb-main">
                <div class="sb-name" :title="item.name">{{ item.name }}</div>
                <div>{{ item.date }} · {{ L.soldBy }} {{ item.seller }}</div>
            </div>
            <div class="sb-side">
                <div class="font-semibold">{{ item.amount }}</div>
                <div v-if="item.quantity !== 1">{{ L.forUnits }} {{ item.quantity }} {{ L.units }}</div>
            </div>
        </div>
        <div class="sb-note">{{ L.salesNote }}</div>
    </template>
` );

window.nsBrandingOutOfStock = storeWidget( L.out, '/api/store-branding/out-of-stock', `
    <div v-if="data.length === 0" class="sb-state">{{ L.noneOut }}</div>
    <template v-else>
        <div class="sb-note font-semibold">{{ data.length }} {{ data.length === 1 ? L.outOne : L.outMany }}</div>
        <div v-for="item of data" :key="item.id" class="sb-row">
            ${ photo }
            <div class="sb-main"><div class="sb-name" :title="item.name">{{ item.name }}</div></div>
            <div class="sb-side">{{ item.price }}</div>
        </div>
    </template>
` );
</script>
@endverbatim
