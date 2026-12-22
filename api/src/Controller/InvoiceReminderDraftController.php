<?php

declare(strict_types=1);

namespace App\Controller;

use App\AI\AiQuota;
use App\AI\Exception\AiQuotaExceededException;
use App\Entity\User;
use App\Reminder\Application\Port\ScenarioReader;
use App\Reminder\Application\ProposeReminderDraft;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Application\ReminderDraft;
use App\Reminder\Application\ReminderRenderer;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Domain\Scenario;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;
use App\Reminder\Infrastructure\Doctrine\RemindableInvoiceMapper;
use App\Repository\InvoiceRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Proposes a reminder draft written by the AI. Nothing is saved or sent.
 */
#[Route('/api/invoices/{id}/reminder-draft', requirements: ['id' => '\d+'], methods: ['POST'], name: 'invoice_reminder_draft')]
final class InvoiceReminderDraftController extends AbstractController
{
    private const array CLOSED_STATUSES = ['paid', 'written_off'];

    public function __construct(
        private readonly InvoiceRepository $invoices,
        private readonly ScenarioReader $scenarios,
        private readonly RemindableInvoiceMapper $mapper,
        private readonly NextReminderPolicy $policy,
        private readonly ProposeReminderDraft $propose,
        private readonly ReminderRenderer $renderer,
        private readonly AiQuota $quota,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(int $id, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $companyId = (int) $user->getCompany()?->getId();

        $invoice = $this->invoices->findOneBy(['id' => $id, 'company' => $user->getCompany()])
            ?? throw $this->createNotFoundException('Facture introuvable.');

        if (\in_array($invoice->getStatus(), self::CLOSED_STATUSES, true)) {
            return $this->violation('Cette facture n’est plus à relancer.');
        }

        $payload = '' === $request->getContent() ? [] : $request->toArray();
        $tone = \is_string($payload['tone'] ?? null) ? Tone::tryFrom($payload['tone']) : null;
        $shorter = true === ($payload['shorter'] ?? false);

        $scenario = $this->scenarios->findDefault($companyId);
        if (null === $scenario) {
            return $this->violation('Aucun scénario de relance par défaut.');
        }

        $remindable = $this->mapper->toRemindable($invoice);
        $today = $this->clock->now()->setTime(0, 0);

        $step = $this->pickStep($scenario, $remindable, $tone, $today);
        if (null === $step) {
            return $this->violation('Aucune étape de relance ne correspond à ce ton.');
        }

        try {
            $this->quota->consume((string) $companyId);
            $draft = ($this->propose)($remindable, $step, $today, $shorter);
        } catch (AiQuotaExceededException) {
            $text = $this->renderer->render($remindable, $step->subject, $step->body, $today);
            $draft = new ReminderDraft($text['subject'], $text['body'], true);
        }

        return $this->json([
            'subject' => $draft->subject,
            'body' => $draft->body,
            'fallback' => $draft->fallback,
            'stepId' => $step->id,
            'tone' => $step->tone->value,
            'delayDays' => $step->delayDays,
        ]);
    }

    /**
     * Requested tone → first step with this tone. Otherwise → the step that is due (or the next one), else the last one.
     */
    private function pickStep(Scenario $scenario, RemindableInvoice $invoice, ?Tone $tone, \DateTimeImmutable $today): ?Step
    {
        if (null !== $tone) {
            foreach ($scenario->steps as $step) {
                if ($step->tone === $tone) {
                    return $step;
                }
            }

            return null;
        }

        return $this->policy->upcoming($invoice->snapshot, $scenario, $today)->step
            ?? ($scenario->steps[\count($scenario->steps) - 1] ?? null);
    }

    private function violation(string $message): JsonResponse
    {
        return $this->json(
            ['violations' => [['propertyPath' => 'invoice', 'message' => $message]]],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
