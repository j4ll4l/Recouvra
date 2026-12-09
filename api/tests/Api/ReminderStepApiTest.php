<?php

namespace App\Tests\Api;

use App\Entity\Company;
use App\Entity\ReminderScenario;
use App\Entity\ReminderStep;
use App\Factory\ClientFactory;
use App\Factory\CompanyFactory;
use App\Factory\InvoiceFactory;
use App\Factory\ReminderFactory;
use App\Factory\ReminderScenarioFactory;
use App\Factory\ReminderStepFactory;
use App\Factory\UserFactory;

final class ReminderStepApiTest extends AbstractApiTestCase
{
    public function testScenarioListsItsStepsSortedByDelay(): void
    {
        $this->createScenario($this->company());

        $this->loginAs('marc@test.fr')->request('GET', '/api/reminder_scenarios');

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'totalItems' => 1,
            'member' => [['steps' => [['delayDays' => 3], ['delayDays' => 15], ['delayDays' => 30]]]],
        ]);
    }

    public function testStepCanBeModified(): void
    {
        [, $firm] = $this->createScenario($this->company());

        $this->patch($firm, ['delayDays' => 20, 'tone' => 'formal_notice']);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['delayDays' => 20, 'tone' => 'formal_notice']);
    }

    public function testUnknownVariableIsRejected(): void
    {
        [, $firm] = $this->createScenario($this->company());

        $this->patch($firm, ['body' => 'Facture {numero} de {montant}']);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'body']]]);
    }

    public function testTwoStepsCannotHaveTheSameDelay(): void
    {
        [$scenario] = $this->createScenario($this->company());

        $this->loginAs('marc@test.fr')->request('POST', '/api/reminder_steps', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $this->stepPayload($scenario, delayDays: 15),
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'delayDays']]]);
    }

    public function testStepCanBeAdded(): void
    {
        [$scenario] = $this->createScenario($this->company());

        $this->loginAs('marc@test.fr')->request('POST', '/api/reminder_steps', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $this->stepPayload($scenario, delayDays: 45),
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertJsonContains(['delayDays' => 45, 'sendMode' => 'auto']);
    }

    public function testUsedStepCannotBeDeleted(): void
    {
        $company = $this->company();
        [, $firm] = $this->createScenario($company);
        ReminderFactory::createOne([
            'step' => $firm,
            'invoice' => InvoiceFactory::createOne(['company' => $company, 'client' => ClientFactory::createOne(['company' => $company])]),
        ]);

        $this->loginAs('marc@test.fr')->request('DELETE', '/api/reminder_steps/'.$firm->getId());

        self::assertResponseStatusCodeSame(422);
    }

    public function testUnusedStepCanBeDeleted(): void
    {
        [, $firm] = $this->createScenario($this->company());

        $this->loginAs('marc@test.fr')->request('DELETE', '/api/reminder_steps/'.$firm->getId());

        self::assertResponseStatusCodeSame(204);
    }

    public function testStepsOfAnotherCompanyAreInvisible(): void
    {
        $this->company();
        [$otherScenario, $otherStep] = $this->createScenario(CompanyFactory::createOne());
        $client = $this->loginAs('marc@test.fr');

        $client->request('GET', '/api/reminder_scenarios/'.$otherScenario->getId());
        self::assertResponseStatusCodeSame(404);

        $client->request('PATCH', '/api/reminder_steps/'.$otherStep->getId(), [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['delayDays' => 20],
        ]);
        self::assertResponseStatusCodeSame(404);

        $client->request('POST', '/api/reminder_steps', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $this->stepPayload($otherScenario, delayDays: 45),
        ]);
        self::assertResponseStatusCodeSame(400);
    }

    private function company(): Company
    {
        $company = CompanyFactory::createOne();
        UserFactory::createOne(['email' => 'marc@test.fr', 'company' => $company]);

        return $company;
    }

    /**
     * Scénario J+3 / J+15 / J+30, renvoyé avec son étape J+15.
     *
     * @return array{ReminderScenario, ReminderStep}
     */
    private function createScenario(Company $company): array
    {
        $scenario = ReminderScenarioFactory::createOne(['company' => $company]);
        ReminderStepFactory::new()->courteous()->create(['scenario' => $scenario]);
        $firm = ReminderStepFactory::new()->firm()->create(['scenario' => $scenario]);
        ReminderStepFactory::new()->formalNotice()->create(['scenario' => $scenario]);

        return [$scenario, $firm];
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function patch(ReminderStep $step, array $changes): void
    {
        $this->loginAs('marc@test.fr')->request('PATCH', '/api/reminder_steps/'.$step->getId(), [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => $changes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function stepPayload(ReminderScenario $scenario, int $delayDays): array
    {
        return [
            'scenario' => '/api/reminder_scenarios/'.$scenario->getId(),
            'delayDays' => $delayDays,
            'tone' => 'firm',
            'subject' => 'Facture {numero}',
            'body' => 'Bonjour {client}, la facture {numero} de {montant_du} reste impayée.',
        ];
    }
}
