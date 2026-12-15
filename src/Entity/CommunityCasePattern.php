<?php

namespace App\Entity;

use App\Repository\CommunityCasePatternRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommunityCasePatternRepository::class)]
#[ORM\Table(
    name: 'community_case_pattern',
    uniqueConstraints: [
        new ORM\UniqueConstraint(
            name: 'UNIQ_CASE_PATTERN',
            columns: ['community_case_id', 'dark_pattern_id']
        )
    ]
)]
class CommunityCasePattern
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?CommunityCase $communityCase = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?DarkPattern $darkPattern = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommunityCase(): ?CommunityCase
    {
        return $this->communityCase;
    }

    public function setCommunityCase(?CommunityCase $communityCase): static
    {
        $this->communityCase = $communityCase;

        return $this;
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
}
