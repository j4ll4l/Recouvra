<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\ReminderScenarioRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ReminderScenarioRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_scenario_default_per_company', columns: ['company_id'], options: ['where' => 'is_default'])]
#[ApiResource(
    operations: [new Get(), new GetCollection()],
    normalizationContext: ['groups' => ['scenario:read']],
)]
class ReminderScenario
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['scenario:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reminderScenarios')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\Column(length: 100)]
    #[Groups(['scenario:read'])]
    private ?string $name = null;

    /**
     * @var Collection<int, ReminderStep>
     */
    #[ORM\OneToMany(targetEntity: ReminderStep::class, mappedBy: 'scenario', orphanRemoval: true)]
    #[ORM\OrderBy(['delayDays' => 'ASC'])]
    #[Groups(['scenario:read'])]
    private Collection $steps;

    #[ORM\Column(options: ['default' => false])]
    private bool $isDefault = false;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(?Company $company): static
    {
        $this->company = $company;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return Collection<int, ReminderStep>
     */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(ReminderStep $step): static
    {
        if (!$this->steps->contains($step)) {
            $this->steps->add($step);
            $step->setScenario($this);
        }

        return $this;
    }

    public function removeStep(ReminderStep $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getScenario() === $this) {
                $step->setScenario(null);
            }
        }

        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): static
    {
        $this->isDefault = $isDefault;

        return $this;
    }
}
