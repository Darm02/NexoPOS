<?php

namespace App\Forms;

use App\Exceptions\NotAllowedException;
use App\Services\SettingsPage;
use Illuminate\Http\Request;

class POSAddressesForm extends SettingsPage
{
    const IDENTIFIER = 'ns.pos-addresses';

    protected $form;

    public function __construct()
    {
        $this->form = [
            'tabs' => collect( [
                include ( dirname( __FILE__ ) . '/pos/general.php' ),
                include ( dirname( __FILE__ ) . '/pos/billing.php' ),
                include ( dirname( __FILE__ ) . '/pos/shipping.php' ),
            ] )->mapWithKeys( fn( $tab ) => [
                $tab[ 'identifier' ] => $tab,
            ] )->toArray(),
        ];
    }

    /**
     * This form only describes the fields used by the interface, its values
     * are saved elsewhere. The default behaviour would write every submitted
     * key into the application options.
     */
    public function saveForm( Request $request )
    {
        throw new NotAllowedException;
    }
}
