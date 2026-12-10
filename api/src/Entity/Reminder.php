<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\ReminderRepository;
use App\State\WorkflowTransitionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ReminderRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_reminder_invoice_step', columns: ['invoice_id', 'step_id'])]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
        new Post(
            uriTemplate: '/reminders/{id}/validate',
            status: 200,
            input: false,
            read: true,
            processor: WorkflowTransitionProcessor::class,
            extraProperties: ['transition' => 'validate'],
            name: 'reminder_validate',
        ),
        new Post(
            uriTemplate: '/reminders/{id}/cancel',
            status: 200,
            input: false,
            read: true,
            processor: WorkflowTransitionProcessor::class,
            extraProperties: ['transition' => 'cancel'],
            name: 'reminder_cancel',
        ),
    ],
    normalizationContext: ['groups' => ['reminder:read']],
    order: ['id' => 'DESC'],
)]
#[ApiFilter(SearchFilter::class, properties: ['invoice' => 'exact', 'invoice.client' => 'exact', 'status' => 'exact'])]
class Reminder
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['reminder:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reminders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['reminder:read'])]
    private ?Invoice $invoice = null;

    #[ORM\ManyToOne(inversedBy: 'reminders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['reminder:read'])]
    private ?ReminderStep $step = null;

    #[ORM\Column(length: 200)]
    #[Groups(['reminder:read'])]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['reminder:read'])]
    private ?string $body = null;

    #[ORM\Column(length: 20)]
    #[Groups(['reminder:read'])]
    private string $status = 'scheduled';

    #[ORM\Column(nullable: true)]
    #[Groups(['reminder:read'])]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['reminder:read'])]
    private ?string $failureReason = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['reminder:read'])]
    private ?\DateTimeImmutable $validatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function setInvoice(?Invoice $invoice): static
    {
        $this->invoice = $invoice;

        return $this;
    }

    public function getStep(): ?ReminderStep
    {
        return $this->step;
    }

    public function setStep(?ReminderStep $step): static
    {
        $this->step = $step;

        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(?\DateTimeImmutable $sentAt): static
    {
        $this->sentAt = $sentAt;

        return $this;
    }

    public function getFailureReason(): ?string
    {
        return $this->failureReason;
    }

    public function setFailureReason(?string $failureReason): static
    {
        $this->failureReason = $failureReason;

        return $this;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static
    {
        $this->validatedAt = $validatedAt;

        return $this;
    }
}
