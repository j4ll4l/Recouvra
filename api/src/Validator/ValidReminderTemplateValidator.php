<?php

namespace App\Validator;

use App\Reminder\Domain\ReminderTemplate;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ValidReminderTemplateValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidReminderTemplate) {
            throw new UnexpectedTypeException($constraint, ValidReminderTemplate::class);
        }

        // Vide : c'est NotBlank qui s'en charge
        if (!is_string($value) || '' === $value) {
            return;
        }

        $unknown = ReminderTemplate::unknownVariables($value);
        if ([] === $unknown) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ variables }}', implode(', ', array_map(static fn (string $v): string => '{'.$v.'}', $unknown)))
            ->setParameter('{{ allowed }}', implode(', ', array_map(static fn (string $v): string => '{'.$v.'}', ReminderTemplate::VARIABLES)))
            ->addViolation();
    }
}
