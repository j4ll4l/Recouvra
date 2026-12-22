<?php

namespace App\Tests\Api;

use App\AI\FakeLlmClient;
use App\Entity\Invoice;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Factory\UserFactory;

/**
 * F-2026-0004, 2 400,00 € TTC, échue depuis 37 jours : l'étape due est J+15 (ferme).
 */
final class ReminderDraftApiTest extends AbstractApiTestCase
{
    public function testReturnsTheAiDraftForTheDueStep(): void
    {
        $invoice = $this->invoiceOfMarc();
        $client = $this->loginAs('marc@test.fr');
        $client->disableReboot(); // garde le même FakeLlmClient pour la requête suivante
        $this->fakeLlm()->willReturn('{"subject": "Votre facture F-2026-0004", "body": "Il reste 2 400,00 € à régler."}');

        $client->request('POST', '/api/invoices/'.$invoice->getId().'/reminder-draft', ['json' => []]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'subject' => 'Votre facture F-2026-0004',
            'fallback' => false,
            'tone' => 'firm',
            'delayDays' => 15,
        ]);
    }

    public function testProviderDownReturnsTheStepTemplateWithFallback(): void
    {
        $invoice = $this->invoiceOfMarc();
        $client = $this->loginAs('marc@test.fr');
        $client->disableReboot();
        // Aucune réponse en file : le faux client lève une erreur, comme un fournisseur en panne

        $client->request('POST', '/api/invoices/'.$invoice->getId().'/reminder-draft', ['json' => ['tone' => 'courteous']]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'subject' => 'Rappel facture F-2026-0004',
            'fallback' => true,
            'tone' => 'courteous',
        ]);
    }

    public function testInvoiceOfAnotherCompanyIsNotFound(): void
    {
        $this->invoiceOfMarc();
        $other = CompanyFactory::createOne();
        $otherInvoice = InvoiceFactory::new()->overdue()->create([
            'company' => $other,
            'client' => ClientFactory::createOne(['company' => $other]),
        ]);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$otherInvoice->getId().'/reminder-draft', ['json' => []]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testPaidInvoiceIsRefused(): void
    {
        $invoice = $this->invoiceOfMarc(['status' => 'paid']);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$invoice->getId().'/reminder-draft', ['json' => []]);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function invoiceOfMarc(array $overrides = []): Invoice
    {
        $company = CompanyFactory::createOne(['name' => 'Plomberie Martin']);
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);

        $due = new \DateTimeImmutable('-37 days');

        return InvoiceFactory::createOne($overrides + [
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company, 'name' => 'Bâtiment Rhône SAS']),
            'number' => 'F-2026-0004',
            'amountHtCents' => 200000,
            'amountTtcCents' => 240000,
            'status' => 'overdue',
            'issuedAt' => $due->modify('-30 days'),
            'dueAt' => $due,
        ]);
    }

    private function fakeLlm(): FakeLlmClient
    {
        /** @var FakeLlmClient $llm */
        $llm = static::getContainer()->get(FakeLlmClient::class);

        return $llm;
    }
}
