<?php

namespace App\Reminder\Application;

final readonly class ReminderEmail
{
    public function __construct(
        public string $to,
        public string $companyName,
        public ?string $companyEmail,
        public string $subject,
        public string $body,
    ) {
    }
}
