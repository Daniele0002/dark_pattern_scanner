<?php

namespace App\Entity;

use App\Repository\NormativeProvisionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NormativeProvisionRepository::class)]
class NormativeProvision
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'normativeProvisions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Normative $normative = null;

    #[ORM\Column(length: 255)]
    private ?string $articleNumber = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $content = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $sourceUrl = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNormative(): ?Normative
    {
        return $this->normative;
    }

    public function setNormative(?Normative $normative): static
    {
        $this->normative = $normative;

        return $this;
    }

    public function getArticleNumber(): ?string
    {
        return $this->articleNumber;
    }

    public function setArticleNumber(string $articleNumber): static
    {
        $this->articleNumber = $articleNumber;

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

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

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
}
