<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Entity\Invoice;
use App\State\ReminderPreviewProcessor;
use App\Validator\ValidReminderTemplate;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Aperçu d'une relance, le modèle en cours de saisie, rendu avec une vraie facture.
 */
#[ApiResource(
    operations: [
        new Post(uriTemplate: '/reminder_previews', status: 200, processor: ReminderPreviewProcessor::class),
    ],
    normalizationContext: ['groups' => ['preview:read']],
    denormalizationContext: ['groups' => ['preview:write']],
)]
final class ReminderPreview
{
    /** Résolue avec CompanyExtension : une facture d'une autre entreprise est introuvable */
    #[Groups(['preview:write'])]
    #[Assert\NotNull]
    public ?Invoice $invoice = null;

    #[Groups(['preview:write', 'preview:read'])]
    #[ValidReminderTemplate]
    public string $subject = '';

    #[Groups(['preview:write', 'preview:read'])]
    #[ValidReminderTemplate]
    public string $body = '';
}
