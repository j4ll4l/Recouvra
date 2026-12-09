<?php

namespace App\Reminder\Infrastructure\Doctrine;

use App\Reminder\Application\PlannedReminder;
use App\Reminder\Application\Port\PlannedReminderWriter;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrinePlannedReminderWriter implements PlannedReminderWriter
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function save(PlannedReminder $reminder): void
    {
        // ON CONFLICT : si un autre processus a déjà créé la relance (même facture, même étape),
        // PostgreSQL ignore l'insertion au lieu de lever une erreur.
        $this->em->getConnection()->executeStatement(
            'INSERT INTO reminder (invoice_id, step_id, subject, body, status, created_at, updated_at)
             VALUES (:invoice, :step, :subject, :body, :status, NOW(), NOW())
             ON CONFLICT (invoice_id, step_id) DO NOTHING',
            [
                'invoice' => $reminder->invoiceId,
                'step' => $reminder->stepId,
                'subject' => $reminder->subject,
                'body' => $reminder->body,
                'status' => $reminder->status->value,
            ],
        );
    }
}
