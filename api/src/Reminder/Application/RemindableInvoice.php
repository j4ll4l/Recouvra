<?php

namespace App\Reminder\Application;

use App\Reminder\Domain\InvoiceSnapshot;

/**
 * Une facture à examiner, avec toutes les données nécessaires pour rédiger la relance.
 * plus ce qu'il faut pour rédiger la relance.
 */
final readonly class RemindableInvoice
{
    public function __construct(
        public InvoiceSnapshot $snapshot,
        public string $number,
        public string $clientName,
        public string $companyName,
    ) {
    }
}
