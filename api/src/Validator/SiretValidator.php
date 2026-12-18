<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * 14 digits + Luhn key. (La Poste establishments use another rule: not handled, they are rare in the BTP.).
 */
final class SiretValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Siret) {
            throw new UnexpectedTypeException($constraint, Siret::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value) || !preg_match('/^\d{14}$/', $value) || !self::luhn($value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', \is_string($value) ? $value : get_debug_type($value))
                ->addViolation();
        }
    }

    private static function luhn(string $digits): bool
    {
        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $i => $char) {
            $digit = (int) $char;
            if (1 === $i % 2) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        return 0 === $sum % 10;
    }
}
