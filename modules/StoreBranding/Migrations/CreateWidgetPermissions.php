<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

/**
 * NexoPOS only creates widget permissions on install, so the module adds its own.
 */
return new class extends Migration
{
    private array $permissions = [
        'storebranding.see.inventory-widget' => 'Widget: Inventory by category',
        'storebranding.see.oldest-items-widget' => 'Widget: Oldest items',
        'storebranding.see.recent-sales-widget' => 'Widget: Latest sales',
        'storebranding.see.out-of-stock-widget' => 'Widget: Out of stock',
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
