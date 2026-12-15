<?php

namespace App\Entity;

use App\Repository\NormativeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NormativeRepository::class)]
class Normative
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $code = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 30)]
    private ?string $type = null;

    #[ORM\Column(length: 30)]
    private ?string $legalStatus = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $sourceUrl = null;

    /**
     * @var Collection<int, NormativeProvision>
     */
    #[ORM\OneToMany(targetEntity: NormativeProvision::class, mappedBy: 'normative')]
    private Collection $normativeProvisions;
    public function __construct()
    {
        $this->normativeProvisions = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getLegalStatus(): ?string
    {
        return $this->legalStatus;
    }

    public function setLegalStatus(string $legalStatus): static
    {
        $this->legalStatus = $legalStatus;
        return $this;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(?string $sourceUrl): static
    {
        $this->sourceUrl = $sourceUrl;
        return $this;
    }


    /**
     * @return Collection<int, NormativeProvision>
     */
    public function getNormativeProvisions(): Collection
    {
        return $this->normativeProvisions;
    }

    public function addNormativeProvision(NormativeProvision $provision): static
    {
        if (!$this->normativeProvisions->contains($provision)) {
            $this->normativeProvisions->add($provision);
            $provision->setNormative($this);
        }

        return $this;
    }

    public function removeNormativeProvision(NormativeProvision $provision): static
    {
        if ($this->normativeProvisions->removeElement($provision)) {
            // Manteniamo la relazione obbligatoria:
            // non impostiamo normative a null.
        }

        return $this;
    }
}
