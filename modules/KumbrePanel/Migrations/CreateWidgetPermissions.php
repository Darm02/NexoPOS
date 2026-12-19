<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

/**
 * NexoPOS solo crea los permisos de widgets al instalarse; el módulo crea los suyos.
 */
return new class extends Migration
{
    private array $permissions = [
        'kumbre.see.inventory-widget' => 'Widget: Inventario por categoría',
        'kumbre.see.oldest-items-widget' => 'Widget: Prendas más antiguas',
        'kumbre.see.recent-sales-widget' => 'Widget: Últimas ventas',
        'kumbre.see.out-of-stock-widget' => 'Widget: Sin stock',
    ];

    public function up(): void
    {
        foreach ( $this->permissions as $namespace => $name ) {
            $permission = Permission::firstOrNew( [ 'namespace' => $namespace ] );
            $permission->namespace = $namespace;
            $permission->name = $name;
            $permission->description = $name;
            $permission->save();
        }

        foreach ( [ 'admin', 'nexopos.store.administrator' ] as $role ) {
            Role::where( 'namespace', $role )->first()?->addPermissions( array_keys( $this->permissions ) );
        }
    }

    public function down(): void
    {
        Permission::whereIn( 'namespace', array_keys( $this->permissions ) )->get()
            ->each( function ( Permission $permission ) {
                $permission->removeFromRoles();
                $permission->delete();
            } );
    }
};
