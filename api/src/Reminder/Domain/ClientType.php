<?php

namespace App\Reminder\Domain;

enum ClientType: string
{
    case Professional = 'professional';
    case Consumer = 'consumer';
}
