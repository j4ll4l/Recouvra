<?php

namespace App\Tests\Integration\Reminder;

use App\Entity\Company;
use App\Entity\Invoice;
use App\Entity\Reminder;
use App\Entity\ReminderScenario;
use App\Entity\ReminderStep;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Reminder\Application\PlannedReminder;
use App\Reminder\Application\PrepareDueReminders;
use App\Reminder\Application\ReminderRenderer;
use App\Reminder\Domain\LatePenaltyCalculator;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Domain\ReminderStatus;
use App\Reminder\Infrastructure\Doctrine\DoctrinePlannedReminderWriter;
use App\Reminder\Infrastructure\Doctrine\DoctrineRemindableInvoiceReader;
use App\Reminder\Infrastructure\Doctrine\DoctrineScenarioReader;
use App\Reminder\Infrastructure\Doctrine\RemindableInvoiceMapper;
use App\Repository\ReminderScenarioRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Le cas d'usage branché sur PostgreSQL : F-2026-0003, 2 400 €, échue le 6 décembre 2026.
 */
final class PrepareDueRemindersDoctrineTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    public function testPreparesCourteousReminderInDatabase(): void
    {
        [$company, $invoice] = $this->createOverdueInvoice();

        $this->prepare($company, '2026-12-09');

        $reminders = $this->remindersOf($invoice);
        self::assertCount(1, $reminders);
        self::assertSame('scheduled', $reminders[0]->getStatus());
        self::assertSame('Rappel facture F-2026-0003', $reminders[0]->getSubject());
        self::assertSame(3, $reminders[0]->getStep()?->getDelayDays());
    }

    public function testRunningTwiceTheSameDayCreatesNoDuplicate(): void
    {
        [$company, $invoice] = $this->createOverdueInvoice();

        $this->prepare($company, '2026-12-09');
        $this->em()->clear(); // comme deux passages séparés du Scheduler
        $second = $this->prepare($company, '2026-12-09');

        self::assertCount(1, $this->remindersOf($invoice));
        self::assertSame([], $second->planned);
    }

    public function testSavingTheSameReminderTwiceIsIgnored(): void
    {
        [, $invoice, $courteous] = $this->createOverdueInvoice();
        $writer = new DoctrinePlannedReminderWriter($this->em());
        $planned = new PlannedReminder((int) $invoice->getId(), (int) $courteous->getId(), 'Objet', 'Texte', ReminderStatus::Scheduled);

        $writer->save($planned);
        $writer->save($planned); // ON CONFLICT DO NOTHING : pas d'exception

        self::assertCount(1, $this->remindersOf($invoice));
    }

    public function testInvoicesOfAnotherCompanyAreIgnored(): void
    {
        [$company] = $this->createOverdueInvoice();
        [, $otherInvoice] = $this->createOverdueInvoice('F-2026-9999');

        $this->prepare($company, '2026-12-09');

        self::assertCount(0, $this->remindersOf($otherInvoice));
    }

    private function prepare(Company $company, string $on): \App\Reminder\Application\PreparationReport
    {
        /** @var ReminderScenarioRepository $scenarios */
        $scenarios = $this->em()->getRepository(ReminderScenario::class);

        $useCase = new PrepareDueReminders(
            new DoctrineRemindableInvoiceReader($this->em(), new RemindableInvoiceMapper()),
            new DoctrineScenarioReader($scenarios),
            new DoctrinePlannedReminderWriter($this->em()),
            new NextReminderPolicy(),
            new ReminderRenderer(new LatePenaltyCalculator()),
        );

        return $useCase((int) $company->getId(), new \DateTimeImmutable($on));
    }

    /**
     * Une entreprise avec son scénario par défaut J+3 / J+15 / J+30 et une facture échue.
     *
     * @return array{Company, Invoice, ReminderStep}
     */
    private function createOverdueInvoice(string $number = 'F-2026-0003'): array
    {
        $company = CompanyFactory::createOne();
        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        $courteous = ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->formalNotice()->create(['scenario' => $scenario]);

        $invoice = InvoiceFactory::createOne([
            'company' => $company,
            'client' => ClientFactory::createOne(['company' => $company]),
            'number' => $number,
            'status' => 'overdue',
            'amountHtCents' => 200000,
            'amountTtcCents' => 240000,
            'issuedAt' => new \DateTimeImmutable('2026-11-06'),
            'dueAt' => new \DateTimeImmutable('2026-12-06'),
        ]);

        return [$company, $invoice, $courteous];
    }

    /**
     * @return list<Reminder>
     */
    private function remindersOf(Invoice $invoice): array
    {
        return array_values($this->em()->getRepository(Reminder::class)->findBy(['invoice' => $invoice->getId()]));
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
