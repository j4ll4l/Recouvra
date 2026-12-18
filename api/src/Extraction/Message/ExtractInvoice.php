<?php

declare(strict_types=1);

namespace App\Extraction\Message;

final readonly class ExtractInvoice
{
    public function __construct(public int $extractionId)
    {
    }
}
