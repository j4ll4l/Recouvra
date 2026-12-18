<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;

/**
 * An uploaded PDF: present, real PDF content (not just the extension), 5 MB max.
 */
final class PdfUpload extends Compound
{
    /**
     * @param array<mixed> $options
     *
     * @return list<\Symfony\Component\Validator\Constraint>
     */
    protected function getConstraints(array $options): array
    {
        return [
            new Assert\NotNull(message: 'Aucun fichier envoyé.'),
            new Assert\File(
                maxSize: '5M',
                mimeTypes: ['application/pdf'],
                maxSizeMessage: 'Le PDF ne doit pas dépasser 5 Mo.',
                mimeTypesMessage: 'Le fichier doit être un PDF.',
            ),
        ];
    }
}
