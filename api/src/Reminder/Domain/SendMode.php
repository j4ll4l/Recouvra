<?php

namespace App\Reminder\Domain;

enum SendMode: string
{
    /** Part toute seule le jour prévu */
    case Auto = 'auto';
    /** Attend que l'artisan la valide (ex. mise en demeure) */
    case AfterValidation = 'after_validation';
}
