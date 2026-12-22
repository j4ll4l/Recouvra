<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Reminder;
use App\Entity\User;
use App\Reminder\Application\Message\SendReminder;
use App\Reminder\Domain\ReminderStatus;
use App\Repository\InvoiceRepository;
use App\Repository\ReminderRepository;
use App\Repository\ReminderStepRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Sends a reminder reviewed by the user (text written by the AI or by hand), exactly as given.
 * It goes through SendReminder, like automatic reminders: same checks, same retries.
 */
#[Route('/api/invoices/{id}/reminders', requirements: ['id' => '\d+'], methods: ['POST'], name: 'invoice_manual_reminder')]
final class InvoiceManualReminderController extends AbstractController
{
    private const array SENDABLE_INVOICE_STATUSES = ['overdue', 'reminded'];
    private const int MAX_SUBJECT = 255;
    private const int MAX_BODY = 10000;

    public function __construct(
        private readonly InvoiceRepository $invoices,
        private readonly ReminderStepRepository $steps,
        private readonly ReminderRepository $reminders,
        private readonly EntityManagerInterface $em,
        private readonly WorkflowInterface $reminderStateMachine,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function __invoke(int $id, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $company = $user->getCompany();

        $invoice = $this->invoices->findOneBy(['id' => $id, 'company' => $company])
            ?? throw $this->createNotFoundException('Facture introuvable.');

        if (!\in_array($invoice->getStatus(), self::SENDABLE_INVOICE_STATUSES, true)) {
            return $this->violations(['invoice' => 'Seule une facture échue peut être relancée.']);
        }
        if (null !== $invoice->getRemindersSuspendedAt()) {
            return $this->violations(['invoice' => 'Les relances de cette facture sont suspendues.']);
        }

        $payload = $request->toArray();
        $subject = \is_string($payload['subject'] ?? null) ? trim($payload['subject']) : '';
        $body = \is_string($payload['body'] ?? null) ? trim($payload['body']) : '';

        $errors = [];
        if ('' === $subject || mb_strlen($subject) > self::MAX_SUBJECT) {
            $errors['subject'] = \sprintf('L’objet est obligatoire (%d caractères au maximum).', self::MAX_SUBJECT);
        }
        if ('' === $body || mb_strlen($body) > self::MAX_BODY) {
            $errors['body'] = \sprintf('Le texte est obligatoire (%d caractères au maximum).', self::MAX_BODY);
        }
        if ([] !== $errors) {
            return $this->violations($errors);
        }

        $stepId = $payload['step'] ?? null;
        $step = \is_int($stepId) ? $this->steps->find($stepId) : null;
        if (null === $step || $step->getScenario()?->getCompany()?->getId() !== $company?->getId()) {
            return $this->violations(['step' => 'Étape de relance introuvable.']);
        }

        // One reminder per (invoice, step): a step already sent never goes again (R2)
        $reminder = $this->reminders->findOneBy(['invoice' => $invoice, 'step' => $step]);
        $replaceable = [ReminderStatus::Scheduled->value, ReminderStatus::AwaitingValidation->value];
        if (null !== $reminder && !\in_array($reminder->getStatus(), $replaceable, true)) {
            return $this->violations(['step' => 'Cette étape a déjà été envoyée ou annulée pour cette facture.']);
        }

        if (null === $reminder) {
            $reminder = (new Reminder())->setInvoice($invoice)->setStep($step);
            $this->em->persist($reminder);
        }

        // The reviewed text, sent exactly as displayed
        $reminder->setSubject($subject)->setBody($body);

        // A formal notice awaiting validation: sending it is the validation
        if ($this->reminderStateMachine->can($reminder, 'validate')) {
            $this->reminderStateMachine->apply($reminder, 'validate');
        }

        $this->em->flush();
        $this->bus->dispatch(new SendReminder((int) $reminder->getId()));

        return $this->json(['id' => $reminder->getId(), 'status' => $reminder->getStatus()], Response::HTTP_ACCEPTED);
    }

    /**
     * @param array<string, string> $errors
     */
    private function violations(array $errors): JsonResponse
    {
        $violations = [];
        foreach ($errors as $field => $message) {
            $violations[] = ['propertyPath' => $field, 'message' => $message];
        }

        return $this->json(['violations' => $violations], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
