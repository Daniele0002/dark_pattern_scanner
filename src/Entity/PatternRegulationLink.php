<?php

namespace App\Entity;

use App\Repository\PatternRegulationLinkRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PatternRegulationLinkRepository::class)]
class PatternRegulationLink
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'patternRegulationLinks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?DarkPattern $darkPattern = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?NormativeProvision $provision = null;

    #[ORM\Column(length: 30)]
    private ?string $relevance = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $rationale = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $conditions = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $limitations = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDarkPattern(): ?DarkPattern
    {
        return $this->darkPattern;
    }

    public function setDarkPattern(?DarkPattern $darkPattern): static
    {
        $this->darkPattern = $darkPattern;

        return $this;
    }

    public function getProvision(): ?NormativeProvision
    {
        return $this->provision;
    }

    public function setProvision(?NormativeProvision $provision): static
    {
        $this->provision = $provision;

        return $this;
    }

    public function getRelevance(): ?string
    {
        return $this->relevance;
    }

    public function setRelevance(string $relevance): static
    {
        $this->relevance = $relevance;

        return $this;
    }

    public function getRationale(): ?string
    {
        return $this->rationale;
    }

    public function setRationale(string $rationale): static
    {
        $this->rationale = $rationale;

        return $this;
    }

    public function getConditions(): ?string
    {
        return $this->conditions;
    }

    public function setConditions(?string $conditions): static
    {
        $this->conditions = $conditions;

        return $this;
    }
    public function getLimitations(): ?string
    {
        return $this->limitations;
    }

    public function setLimitations(?string $limitations): static
    {
        $this->limitations = $limitations;

        return $this;
    }
}
