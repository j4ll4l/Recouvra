<?php

declare(strict_types=1);

namespace App\Extraction;

use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Runs the business rules on the AI output. A field breaking a rule is set to null
 * (confidence 0), so the user has to fill it in instead of saving a wrong value.
 */
final readonly class ExtractedInvoiceSanitizer
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    public function sanitize(ExtractedInvoice $invoice): ExtractedInvoice
    {
        foreach ($this->validator->validate($invoice) as $violation) {
            $field = $violation->getPropertyPath();

            if (\in_array($field, ExtractedInvoice::FIELDS, true)) {
                $invoice->{$field} = null;
                $invoice->confidence[$field] = 0.0;
            }
        }

        return $invoice;
    }
}
