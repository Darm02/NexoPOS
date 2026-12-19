@verbatim
<style>
    .kumbre-body { flex: 1 1 0; min-height: 16rem; overflow-y: auto; display: flex; flex-direction: column; }
    .kumbre-state { margin: auto; padding: 1rem; text-align: center; }
    .kumbre-row { display: flex; align-items: center; gap: .625rem; padding: .375rem .75rem; border-bottom: 1px solid color-mix(in srgb, currentColor 18%, transparent); }
    .kumbre-photo { width: 2.5rem; height: 2.5rem; object-fit: cover; border-radius: .25rem; flex: none; }
    .kumbre-main { flex: 1 1 auto; min-width: 0; }
    .kumbre-name { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .kumbre-side { flex: none; text-align: right; white-space: nowrap; }
    .kumbre-total { margin-top: auto; padding: .5rem .75rem; border-top: 3px double currentColor; }
    .kumbre-note { padding: .375rem .75rem; }
</style>
<script type="module">
/*
 * Widgets de Kumbre. El panel busca cada componente en window[nombre] y el
 * runtime de Vue de NexoPOS compila las plantillas en el navegador.
 */
const kumbreWidget = ( title, url, body ) => window.defineComponent({
    props: [ 'widget' ],
    emits: [ 'onRemove' ],
    data: () => ({ loading: true, failed: false, data: null }),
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
            <div class="kumbre-body text-sm">
                <div v-if="loading" class="kumbre-state"><ns-spinner size="12" border="4"></ns-spinner></div>
                <div v-else-if="failed" class="kumbre-state">No se pudieron cargar los datos. Vuelva a abrir el panel.</div>
                <template v-else>${ body }</template>
            </div>
        </div>
    `,
});

const photo = `<img v-if="item.image" :src="item.image" alt="" class="kumbre-photo">`;

window.nsKumbreInventory = kumbreWidget( 'Inventario por categoría', '/api/kumbre/inventory', `
    <div v-if="data.categories.length === 0" class="kumbre-state">No hay prendas disponibles.</div>
    <template v-else>
        <div v-for="category of data.categories" :key="category.name" class="kumbre-row">
            <div class="kumbre-main">
                <div class="kumbre-name">{{ category.name }}</div>
                <div>{{ category.quantity }} {{ category.quantity === 1 ? 'prenda' : 'prendas' }}</div>
            </div>
            <div class="kumbre-side">{{ category.value }}</div>
        </div>
        <div class="kumbre-total flex justify-between items-center">
            <div>
                <div class="font-bold">Valor a precio de venta</div>
                <div>{{ data.quantity }} prendas, IVA incluido</div>
            </div>
            <div class="kumbre-side font-bold text-lg">{{ data.value }}</div>
        </div>
    </template>
` );

window.nsKumbreOldest = kumbreWidget( 'Prendas más antiguas', '/api/kumbre/oldest-items', `
    <div v-if="data.length === 0" class="kumbre-state">No hay prendas disponibles.</div>
    <div v-for="item of data" :key="item.id" class="kumbre-row">
        ${ photo }
        <div class="kumbre-main">
            <div class="kumbre-name" :title="item.name">{{ item.name }}</div>
            <div>{{ item.days }} {{ item.days === 1 ? 'día' : 'días' }} en tienda</div>
        </div>
        <div class="kumbre-side">{{ item.price }}</div>
    </div>
` );

window.nsKumbreSales = kumbreWidget( 'Últimas ventas', '/api/kumbre/recent-sales', `
    <div v-if="data.length === 0" class="kumbre-state">Todavía no hay ventas pagadas.</div>
    <template v-else>
        <div v-for="item of data" :key="item.id" class="kumbre-row">
            ${ photo }
            <div class="kumbre-main">
                <div class="kumbre-name" :title="item.name">{{ item.name }}</div>
                <div>{{ item.date }} · vendió {{ item.seller }}</div>
            </div>
            <div class="kumbre-side">
                <div class="font-semibold">{{ item.amount }}</div>
                <div v-if="item.quantity !== 1">por {{ item.quantity }} unidades</div>
            </div>
        </div>
        <div class="kumbre-note">Importe de cada prenda, sin contar descuentos aplicados a la venta completa.</div>
    </template>
` );

window.nsKumbreOutOfStock = kumbreWidget( 'Sin stock', '/api/kumbre/out-of-stock', `
    <div v-if="data.length === 0" class="kumbre-state">No hay prendas agotadas.</div>
    <template v-else>
        <div class="kumbre-note font-semibold">{{ data.length }} {{ data.length === 1 ? 'prenda agotada' : 'prendas agotadas' }}</div>
        <div v-for="item of data" :key="item.id" class="kumbre-row">
            ${ photo }
            <div class="kumbre-main"><div class="kumbre-name" :title="item.name">{{ item.name }}</div></div>
            <div class="kumbre-side">{{ item.price }}</div>
        </div>
    </template>
` );
</script>
@endverbatim
