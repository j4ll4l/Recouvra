<?php

namespace App\Reminder\Domain;

enum Tone: string
{
    case Courteous = 'courteous';
    case Firm = 'firm';
    case FormalNotice = 'formal_notice';
}
