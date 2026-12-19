<?php

namespace Modules\KumbrePanel\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de solo lectura para los widgets del panel. Los montos salen de
 * sale_price, que es el precio de la prenda con el IVA incluido.
 */
class PanelController extends Controller
{
    public function inventory(): array
    {
        $rows = $this->stock()
            ->leftJoin( 'nexopos_products_categories as c', 'c.id', '=', 'p.category_id' )
            ->where( 'q.quantity', '>', 0 )
            ->groupBy( 'c.id', 'c.name' )
            ->selectRaw( 'c.name as name, sum(q.quantity) as quantity, sum(q.quantity * q.sale_price) as value' )
            ->orderByDesc( 'value' )
            ->get();

        return [
            'categories' => $rows->map( fn( $row ) => [
                'name' => $row->name ?? 'Sin categoría',
                'quantity' => (float) $row->quantity,
                'value' => $this->money( $row->value ),
            ] )->all(),
            'quantity' => (float) $rows->sum( 'quantity' ),
            'value' => $this->money( $rows->sum( 'value' ) ),
        ];
    }

    public function oldestItems(): array
    {
        $today = ns()->date->now();

        return $this->stock()
            ->where( 'q.quantity', '>', 0 )
            ->orderBy( 'p.created_at' )
            ->orderBy( 'p.id' )
            ->limit( 8 )
            ->get( [ 'q.id', 'p.name', 'p.created_at', 'q.preview_url', 'q.sale_price', 'q.quantity' ] )
            ->map( fn( $row ) => [
                'id' => $row->id,
                'name' => $row->name,
                'image' => $row->preview_url,
                'price' => $this->money( $row->sale_price ),
                'quantity' => (float) $row->quantity,
                'days' => (int) Carbon::parse( $row->created_at, $today->getTimezone() )->startOfDay()
                    ->diffInDays( $today->copy()->startOfDay() ),
            ] )
            ->all();
    }

    public function recentSales(): array
    {
        return DB::table( 'nexopos_orders_products as line' )
            ->join( 'nexopos_orders as o', 'o.id', '=', 'line.order_id' )
            ->leftJoin( 'nexopos_products_unit_quantities as q', 'q.id', '=', 'line.unit_quantity_id' )
            ->leftJoin( 'nexopos_users as u', 'u.id', '=', 'o.author_id' )
            ->where( 'o.payment_status', 'paid' )
            ->where( 'line.status', 'sold' )
            ->orderByDesc( 'o.created_at' )
            ->orderByDesc( 'line.id' )
            ->limit( 8 )
            ->get( [ 'line.id', 'line.name', 'line.quantity', 'line.total_price', 'o.created_at', 'q.preview_url', 'u.first_name', 'u.username' ] )
            ->map( fn( $row ) => [
                'id' => $row->id,
                'name' => $row->name,
                'image' => $row->preview_url,
                'quantity' => (float) $row->quantity,
                'amount' => $this->money( $row->total_price ),
                'date' => Carbon::parse( $row->created_at )->format( 'd-m-Y H:i' ),
                'seller' => $row->first_name ?: ucfirst( (string) $row->username ),
            ] )
            ->all();
    }

    public function outOfStock(): array
    {
        return $this->stock()
            ->where( 'q.quantity', '<=', 0 )
            ->orderBy( 'p.name' )
            ->get( [ 'q.id', 'p.name', 'q.preview_url', 'q.sale_price' ] )
            ->map( fn( $row ) => [
                'id' => $row->id,
                'name' => $row->name,
                'image' => $row->preview_url,
                'price' => $this->money( $row->sale_price ),
            ] )
            ->all();
    }

    private function stock(): Builder
    {
        return DB::table( 'nexopos_products_unit_quantities as q' )
            ->join( 'nexopos_products as p', 'p.id', '=', 'q.product_id' )
            ->where( 'p.stock_management', 'enabled' );
    }

    private function money( mixed $amount ): string
    {
        return (string) ns()->currency->define( (float) $amount )->format();
    }
}
