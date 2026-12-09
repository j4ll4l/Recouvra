<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class ValidReminderTemplate extends Constraint
{
    public string $message = 'Variable inconnue : {{ variables }}. Variables possibles : {{ allowed }}.';
}
