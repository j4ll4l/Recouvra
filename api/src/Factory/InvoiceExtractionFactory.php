<?php

namespace App\Factory;

use App\Entity\InvoiceExtraction;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<InvoiceExtraction>
 */
final class InvoiceExtractionFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return InvoiceExtraction::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'company' => CompanyFactory::new(),
            'pdfPath' => 'uploads/invoices/f-2026-0042.pdf',
            'status' => 'done',
            'result' => [
                'number' => 'F-2026-0042',
                'clientName' => 'SCI Les Tilleuls',
                'clientSiret' => null,
                'amountHtCents' => 300000,
                'amountTtcCents' => 360000,
                'issuedAt' => '2026-11-01',
                'dueAt' => '2026-12-01',
                'confidence' => ['number' => 0.9, 'clientName' => 0.9, 'clientSiret' => 0.0, 'amountHtCents' => 0.9, 'amountTtcCents' => 0.9, 'issuedAt' => 0.9, 'dueAt' => 0.9],
            ],
            'error' => null,
        ];
    }

    public function pending(): static
    {
        return $this->with([
            'status' => 'pending',
            'result' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->with([
            'status' => 'failed',
            'result' => null,
            'error' => 'Impossible de lire le PDF : le texte est illisible.',
        ]);
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(InvoiceExtraction $invoiceExtraction): void {})
        ;
    }
}
