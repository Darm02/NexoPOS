<?php

namespace App\Listeners;

use App\Events\ProcurementBeforeDeleteEvent;
use App\Services\ProcurementService;
use App\Services\ProviderService;
use App\Services\TransactionService;
use Illuminate\Support\Facades\DB;

class ProcurementBeforeDeleteEventListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(
        public ProcurementService $procurementService,
        public ProviderService $providerService,
        public TransactionService $transactionService
    ) {
        //
    }

    /**
     * Handle the event.
     *
     * @return void
     */
    public function handle( ProcurementBeforeDeleteEvent $event )
    {
        /**
         * Every line is removed or none is. This runs for every way of
         * deleting a procurement, as it's bound to the model.
         */
        DB::transaction( function () use ( $event ) {
            $this->procurementService->attemptProductsStockRemoval( $event->procurement );
            $this->procurementService->deleteProcurementProducts( $event->procurement );
            $this->transactionService->deleteProcurementTransactions( $event->procurement );
        } );
    }
}
