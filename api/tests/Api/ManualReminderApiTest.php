<?php

namespace App\Tests\Api;

use App\Entity\Invoice;
use App\Entity\Reminder;
use App\Entity\ReminderStep;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Factory\UserFactory;
use App\Reminder\Application\Message\SendReminder;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * F-2026-0003, échue : on envoie une relance relue, au ton ferme (J+15).
 */
final class ManualReminderApiTest extends AbstractApiTestCase
{
    private Invoice $invoice;
    private ReminderStep $firm;

    public function testSendsTheReviewedTextExactlyAndQueuesIt(): void
    {
        $this->setUpInvoice();

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$this->invoice->getId().'/reminders', ['json' => [
            'step' => $this->firm->getId(),
            'subject' => 'Facture F-2026-0003 impayée',
            'body' => "Bonjour,\n\nTexte relu et modifié par Marc.",
        ]]);

        self::assertResponseStatusCodeSame(202);
        self::assertJsonContains(['status' => 'scheduled']);

        $reminder = static::getContainer()->get('doctrine')->getRepository(Reminder::class)
            ->findOneBy(['invoice' => $this->invoice->getId(), 'step' => $this->firm->getId()]);
        self::assertNotNull($reminder);
        self::assertSame("Bonjour,\n\nTexte relu et modifié par Marc.", $reminder->getBody());

        /** @var InMemoryTransport $transport */
        $transport = static::getContainer()->get('messenger.transport.async');
        self::assertCount(1, array_filter(
            $transport->getSent(),
            static fn ($envelope) => $envelope->getMessage() instanceof SendReminder,
        ));
    }

    public function testAFormalNoticeAwaitingValidationIsReplacedAndValidated(): void
    {
        $this->setUpInvoice();
        $reminder = ReminderFactory::createOne([
            'invoice' => $this->invoice,
            'step' => $this->firm,
            'status' => 'awaiting_validation',
            'subject' => 'Ancien objet',
            'body' => 'Ancien texte',
        ]);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$this->invoice->getId().'/reminders', ['json' => [
            'step' => $this->firm->getId(),
            'subject' => 'Nouvel objet',
            'body' => 'Nouveau texte',
        ]]);

        self::assertResponseStatusCodeSame(202);
        self::assertJsonContains(['id' => $reminder->getId(), 'status' => 'scheduled']);
    }

    public function testAStepAlreadySentCannotBeSentAgain(): void
    {
        $this->setUpInvoice();
        ReminderFactory::createOne([
            'invoice' => $this->invoice,
            'step' => $this->firm,
            'status' => 'sent',
            'subject' => 'Déjà envoyée',
            'body' => 'Déjà envoyée',
        ]);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$this->invoice->getId().'/reminders', ['json' => [
            'step' => $this->firm->getId(),
            'subject' => 'Encore',
            'body' => 'Encore',
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'step']]]);
    }

    public function testEmptyTextIsRefused(): void
    {
        $this->setUpInvoice();

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$this->invoice->getId().'/reminders', ['json' => [
            'step' => $this->firm->getId(),
            'subject' => '   ',
            'body' => 'Texte',
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'subject']]]);
    }

    public function testInvoiceOfAnotherCompanyIsNotFound(): void
    {
        $this->setUpInvoice();
        $other = CompanyFactory::createOne();
        $otherInvoice = InvoiceFactory::new()->overdue()->create([
            'company' => $other,
            'client' => ClientFactory::createOne(['company' => $other]),
        ]);

        $this->loginAs('marc@test.fr')->request('POST', '/api/invoices/'.$otherInvoice->getId().'/reminders', ['json' => [
            'step' => $this->firm->getId(),
            'subject' => 'Objet',
            'body' => 'Texte',
        ]]);

        self::assertResponseStatusCodeSame(404);
    }

    private function setUpInvoice(): void
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        $this->firm = ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);

        $this->invoice = InvoiceFactory::new()->overdue()->create([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'number' => 'F-2026-0003',
        ]);
    }
}
