<?php

namespace App\Entity;

use App\Repository\ReminderStepRepository;
use App\Validator\ValidReminderTemplate;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReminderStepRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_step_scenario_delay', columns: ['scenario_id', 'delay_days'])]
#[UniqueEntity(fields: ['scenario', 'delayDays'], message: 'Ce scénario a déjà une étape avec ce délai.', errorPath: 'delayDays')]
class ReminderStep
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ReminderScenario $scenario = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 365, notInRangeMessage: 'Le délai doit être compris entre {{ min }} et {{ max }} jours.')]
    private ?int $delayDays = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['courteous', 'firm', 'formal_notice'], message: 'Ton inconnu.')]
    private ?string $tone = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'L’objet est obligatoire.')]
    #[Assert\Length(max: 200)]
    #[ValidReminderTemplate]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Le texte est obligatoire.')]
    #[ValidReminderTemplate]
    private ?string $body = null;

    /**
     * @var Collection<int, Reminder>
     */
    #[ORM\OneToMany(targetEntity: Reminder::class, mappedBy: 'step')]
    private Collection $reminders;

    #[ORM\Column(length: 20, options: ['default' => 'auto'])]
    #[Assert\Choice(choices: ['auto', 'after_validation'], message: 'Mode d’envoi inconnu.')]
    private string $sendMode = 'auto';

    public function __construct()
    {
        $this->reminders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getScenario(): ?ReminderScenario
    {
        return $this->scenario;
    }

    public function setScenario(?ReminderScenario $scenario): static
    {
        $this->scenario = $scenario;

        return $this;
    }

    public function getDelayDays(): ?int
    {
        return $this->delayDays;
    }

    public function setDelayDays(int $delayDays): static
    {
        $this->delayDays = $delayDays;

        return $this;
    }

    public function getTone(): ?string
    {
        return $this->tone;
    }

    public function setTone(string $tone): static
    {
        $this->tone = $tone;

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

    /**
     * @return Collection<int, Reminder>
     */
    public function getReminders(): Collection
    {
        return $this->reminders;
    }

    public function addReminder(Reminder $reminder): static
    {
        if (!$this->reminders->contains($reminder)) {
            $this->reminders->add($reminder);
            $reminder->setStep($this);
        }

        return $this;
    }

    public function removeReminder(Reminder $reminder): static
    {
        if ($this->reminders->removeElement($reminder)) {
            // set the owning side to null (unless already changed)
            if ($reminder->getStep() === $this) {
                $reminder->setStep(null);
            }
        }

        return $this;
    }

    public function getSendMode(): string
    {
        return $this->sendMode;
    }

    public function setSendMode(string $sendMode): static
    {
        $this->sendMode = $sendMode;

        return $this;
    }
}
