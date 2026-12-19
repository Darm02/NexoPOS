<?php

/**
 * Siembra la demo NexoPOS de Kumbre: configuración, usuarios, categorías y catálogo.
 * Se puede ejecutar las veces que se quiera: busca por SKU / nombre y no duplica.
 * Cada ejecución deja el stock de las prendas en 1 (opción --keep-stock para no tocarlo).
 * Con --solo-fechas solo reparte las fechas de ingreso y no toca nada más.
 * Con --sin-catalogo deja la tienda lista para usar: configuración y logo, sin prendas
 * ni usuario de caja.
 *
 * cd kumbre && docker compose exec -u www-data app php /opt/kumbre/scripts/seed-nexopos.php
 */

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Media;
use App\Models\PaymentType;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductHistory;
use App\Models\Role;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\DateService;
use App\Services\MediaService;
use App\Services\ProductCategoryService;
use App\Services\ProductService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

$root = getenv('NEXOPOS_ROOT') ?: '/var/www/html';
$branding = getenv('BRANDING_DIR') ?: '/seed/branding';
$keepStock = in_array('--keep-stock', $argv, true);
$sinCatalogo = in_array('--sin-catalogo', $argv, true);

require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Sin esto, el manejador de Laravel termina con código 0 aunque la siembra falle.
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, 'La siembra falló: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n");
    exit(1);
});

App::setLocale('es');

$admin = User::where('username', 'admin')->first();
if (! $admin) {
    fwrite(STDERR, "No existe el usuario admin: NexoPOS no está instalado.\n");
    exit(1);
}
Auth::loginUsingId($admin->id);

/**
 * Reparte el ingreso de las prendas de la demo en los últimos 90 días (siempre
 * igual para cada SKU), para que "Prendas más antiguas" tenga algo que mostrar.
 */
$repartirFechas = function () {
    foreach (Product::where('sku', 'like', 'SC-%')->pluck('sku') as $sku) {
        Product::where('sku', $sku)->toBase()->update(['created_at' => ns()->date->now()->subDays(crc32($sku) % 90 + 1)->toDateTimeString()]);
    }
};
if (in_array('--solo-fechas', $argv, true)) {
    $repartirFechas();
    echo "Fechas de ingreso repartidas.\n";
    exit(0);
}

$option = ns()->option;

/* ---------- Usuarios ---------- */
$setLanguage = function (User $user) {
    $user->attribute()->updateOrCreate(['user_id' => $user->id], ['language' => 'es']);
};
$setLanguage($admin);

if (! $sinCatalogo) {
    $password = getenv('NX_DEMO_PASSWORD');
    $cashier = User::where('username', 'cajero')->first();
    if (! $cashier) {
        if (! $password) {
            fwrite(STDERR, "Falta NX_DEMO_PASSWORD para crear el cajero.\n");
            exit(1);
        }
        $cashier = new User;
        $cashier->username = 'cajero';
        $cashier->email = 'cajero@example.com';
        $cashier->password = Hash::make($password);
        $cashier->active = true;
        $cashier->author_id = $admin->id;
        $cashier->save();
    }
    $cashier->assignRole('nexopos.store.cashier');
    $setLanguage($cashier);
}

// El POS consulta el grupo de impuestos al agregar una prenda; sin este permiso de
// solo lectura el cajero recibe un 403 y no ve el IVA.
Role::namespace('nexopos.store.cashier')->addPermissions('nexopos.read.taxes', true);

/* ---------- IVA 19 % incluido ---------- */
$taxGroup = TaxGroup::where('name', 'IVA')->first() ?? new TaxGroup;
$taxGroup->name = 'IVA';
$taxGroup->description = 'IVA incluido en el precio';
$taxGroup->author_id = $admin->id;
$taxGroup->save();

$tax = Tax::where('tax_group_id', $taxGroup->id)->first() ?? new Tax;
$tax->tax_group_id = $taxGroup->id;
$tax->name = 'IVA 19 %';
$tax->rate = 19;
$tax->description = 'Impuesto al valor agregado';
$tax->author_id = $admin->id;
$tax->save();

/* ---------- Configuración de la tienda ---------- */
$settings = [
    'ns_store_name' => 'Kumbre',
    'ns_store_language' => 'es',
    'ns_store_additional' => 'Ropa outdoor de segunda mano',
    'ns_datetime_timezone' => 'America/Santiago',
    'ns_date_format' => 'd/m/y',
    'ns_datetime_format' => 'd/m/y H:i',
    'ns_currency_symbol' => '$',
    'ns_currency_iso' => 'CLP',
    'ns_currency_position' => 'before',
    'ns_currency_prefered' => 'symbol',
    'ns_currency_thousand_separator' => '.',
    'ns_currency_decimal_separator' => ',',
    'ns_currency_precision' => '0',
    'ns_pos_vat' => 'flat_vat',
    'ns_pos_tax_group' => $taxGroup->id,
    'ns_pos_tax_type' => 'inclusive',
    // Por defecto NexoPOS cobra el precio neto; los precios del catálogo ya traen IVA.
    'ns_pos_prefered_price' => 'gross_prices',
    'ns_pos_order_types' => ['takeaway'],
    'ns_pos_allow_decimal_quantities' => 'no',
    'ns_pos_quick_product' => 'no',
    // El cursor vuelve solo al campo del código de barras: se escanea sin usar el mouse.
    'ns_pos_force_autofocus' => 'yes',
    // Cada escaneo agrega 1: con la ventana de cantidad abierta, el código siguiente se escribiría como cantidad.
    'ns_pos_show_quantity' => 'no',
    // Comprobante: el POS imprime el recibo de 80 mm y no se muestran campos vacíos.
    'ns_pos_printing_document' => 'receipt',
    'ns_invoice_hide_na_values' => 'yes',
];
foreach ($settings as $key => $value) {
    $option->set($key, $value);
}

// En la primera siembra la app arrancó sin zona horaria: se aplica antes de crear registros.
date_default_timezone_set($settings['ns_datetime_timezone']);
config(['app.timezone' => $settings['ns_datetime_timezone']]);
app()->forgetInstance(DateService::class);
ns()->date = app()->make(DateService::class);

/* ---------- Medios de pago (solo cambia la etiqueta) ---------- */
foreach ([
    'cash-payment' => 'Efectivo',
    'bank-payment' => 'Transferencia o tarjeta',
    'account-payment' => 'Cuenta del cliente',
] as $identifier => $label) {
    PaymentType::where('identifier', $identifier)->update(['label' => $label, 'active' => true]);
}

/* ---------- Cliente por defecto ---------- */
$group = CustomerGroup::where('name', 'General')->first() ?? new CustomerGroup;
$group->name = 'General';
$group->author_id = $admin->id;
$group->save();

$customer = Customer::where('email', 'mostrador@example.com')->first();
if (! $customer) {
    app(CustomerService::class)->create([
        'username' => 'mostrador',
        'first_name' => 'Cliente',
        'last_name' => 'Mostrador',
        'email' => 'mostrador@example.com',
        'password' => Hash::make(bin2hex(random_bytes(16))),
        'group_id' => $group->id,
        'active' => false,
        'address' => [],
    ]);
    $customer = Customer::where('email', 'mostrador@example.com')->firstOrFail();
}
$option->set('ns_customers_default', $customer->id);
$option->set('ns_customers_default_group', $group->id);

/* ---------- Unidad "Prenda" ---------- */
$unitGroup = UnitGroup::where('name', 'Prendas')->first() ?? new UnitGroup;
$unitGroup->name = 'Prendas';
$unitGroup->description = 'Piezas únicas';
$unitGroup->author_id = $admin->id;
$unitGroup->save();

$unit = Unit::where('identifier', 'prenda')->first() ?? new Unit;
$unit->identifier = 'prenda';
$unit->name = 'Prenda';
$unit->description = 'Una prenda';
$unit->group_id = $unitGroup->id;
$unit->value = 1;
$unit->base_unit = true;
$unit->author_id = $admin->id;
$unit->save();

/* ---------- Imágenes ---------- */
$upload = function (string $path, string $name) use ($branding): ?string {
    $media = Media::where('name', $name)->first();
    if ($media) {
        return Storage::disk('public')->url($media->slug . '.' . $media->extension);
    }
    if (! is_file($path)) {
        return null;
    }
    $extension = pathinfo($path, PATHINFO_EXTENSION);
    $file = new UploadedFile($path, $name . '.' . $extension, mime_content_type($path), null, true);
    $result = app(MediaService::class)->upload($file, $name);

    return $result ? $result->sizes->original : null;
};

// NexoPOS muestra el logo cuadrado a su tamaño natural (ingreso y carga de la caja)
// y el apaisado al ancho de la barra lateral: por eso son dos imágenes distintas.
foreach ([
    'ns_store_square_logo' => ['logo-160.png', 'kumbre-logo'],
    'ns_store_rectangle_logo' => ['logo-horizontal.png', 'kumbre-logo-horizontal'],
] as $key => [$file, $name]) {
    $url = $upload($branding . '/' . $file, $name);
    if ($url) {
        $option->set($key, $url);
    }
}

/* ---------- Catálogo ---------- */
if ($sinCatalogo) {
    echo "Tienda configurada, sin catálogo.\n";
    exit(0);
}

$handle = fopen($branding . '/catalogo.csv', 'r');
if (! $handle) {
    fwrite(STDERR, "No se pudo leer catalogo.csv\n");
    exit(1);
}
$header = fgetcsv($handle, null, ',', '"', '');
$products = app(ProductService::class);
$categories = app(ProductCategoryService::class);
$created = $updated = 0;

while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
    if (count($row) !== count($header)) {
        continue;
    }
    $item = array_combine($header, $row);
    $sku = $item['sku'];
    $image = $upload($branding . '/fotos/' . $sku . '.jpg', strtolower($sku));

    $category = ProductCategory::where('name', $item['categoria'])->first();
    if (! $category) {
        $category = $categories->create([
            'name' => $item['categoria'],
            'preview_url' => $image ?? '',
            'author_id' => $admin->id,
        ])['data']['category'];
    }

    $data = [
        'name' => $item['nombre'],
        'category_id' => $category->id,
        'product_type' => 'product',
        'type' => Product::TYPE_MATERIALIZED,
        'sku' => $sku,
        'barcode' => $sku,
        'barcode_type' => 'code128',
        'description' => sprintf(
            '%s Marca: %s. Talla: %s. Género: %s. Estado: %s.',
            $item['descripcion'], $item['marca'], $item['talla'], $item['genero'], $item['estado']
        ),
        'status' => Product::STATUS_AVAILABLE,
        'stock_management' => Product::STOCK_MANAGEMENT_ENABLED,
        'searchable' => true,
        // El IVA ya se calcula sobre la venta completa (ns_pos_vat = flat_vat). Con un
        // grupo también en la prenda, el informe lo descuenta dos veces de la ganancia.
        'tax_group_id' => null,
        'tax_type' => 'inclusive',
        'images' => $image ? [['url' => $image, 'featured' => 1]] : [],
        'units' => [
            'unit_group' => $unitGroup->id,
            'selling_group' => [[
                'unit_id' => $unit->id,
                'sale_price_edit' => (int) $item['precio'],
                'wholesale_price_edit' => (int) $item['precio'],
                'cogs' => (int) $item['costo'],
                'preview_url' => $image ?? '',
                'barcode' => $sku,
                'visible' => true,
            ]],
        ],
    ];

    $product = Product::where('sku', $sku)->first();
    if ($product) {
        $products->update($product, $data);
        $updated++;
    } else {
        $product = $products->create($data)['data']['product'];
        $created++;
    }

    $current = (float) $products->getQuantity($product->id, $unit->id);
    $target = (float) $item['stock'];
    // Un producto recién creado siempre recibe su stock inicial.
    $hasHistory = ProductHistory::where('product_id', $product->id)->exists();

    if ($current !== $target && (! $keepStock || ! $hasHistory)) {
        $products->stockAdjustment($hasHistory ? ProductHistory::ACTION_SET : ProductHistory::ACTION_ADDED, [
            'product_id' => $product->id,
            'unit_id' => $unit->id,
            'quantity' => $target,
            'unit_price' => (int) $item['costo'],
            'author' => $admin->id,
            'description' => 'Carga inicial',
        ]);
    }
}
fclose($handle);

ProductCategory::all()->each(fn ($category) => $categories->computeProducts($category));
$repartirFechas();

echo "Kumbre sembrada: {$created} prendas creadas, {$updated} actualizadas.\n";
