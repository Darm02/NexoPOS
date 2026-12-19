<?php

/**
 * Carga el panel de cada usuario de la tienda con los widgets que su rol puede ver.
 * Conserva los que ya tiene, en su orden, y agrega al final los que falten.
 *
 * cd kumbre && docker compose exec -u www-data app php /opt/kumbre/scripts/paneles-nexopos.php
 */

use App\Models\User;
use App\Models\UserWidget;
use App\Services\UsersService;
use App\Services\WidgetService;
use Illuminate\Support\Facades\Auth;

$root = getenv('NEXOPOS_ROOT') ?: '/var/www/html';
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, 'Falló: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n");
    exit(1);
});

$widgets = app(WidgetService::class);

foreach (User::whereIn('username', ['admin', 'cajero'])->get() as $user) {
    Auth::loginUsingId($user->id);

    $current = UserWidget::where('user_id', $user->id)->orderBy('position')->get()
        ->map(fn (UserWidget $widget) => [
            'class-name' => $widget->class_name,
            'component-name' => $widget->identifier,
            'layout' => $widget->layout,
        ])->all();
    $have = array_column($current, 'component-name');

    $missing = $widgets->getAllWidgets()
        // El de "My NexoPOS" solo promociona su tienda de extensiones.
        ->filter(fn ($widget) => $widget->{'component-name'} !== 'nsMyNexoPosWidget'
            && ! in_array($widget->{'component-name'}, $have, true) && $widget->instance->canAccess($user))
        ->map(fn ($widget) => [
            'class-name' => $widget->{'class-name'},
            'component-name' => $widget->{'component-name'},
            'layout' => null,
        ])->values()->all();

    app(UsersService::class)->storeWidgetLayout(array_merge($current, $missing), $user);
    printf("%s: %d widgets (%d nuevos)\n", $user->username, count($current) + count($missing), count($missing));
}
