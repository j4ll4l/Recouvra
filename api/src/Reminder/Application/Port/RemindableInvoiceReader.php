<?php

namespace App\Reminder\Application\Port;

use App\Reminder\Application\RemindableInvoice;

interface RemindableInvoiceReader
{
    /**
     * Factures `overdue` ou `reminded` de l'entreprise.
     * Dans chaque snapshot, sentStepIds contient les étapes qui ont déjà une relance,
     * quel que soit son statut : c'est ce qui empêche de préparer deux fois la même.
     *
     * @return list<RemindableInvoice>
     */
    public function findForCompany(int $companyId): array;
}
