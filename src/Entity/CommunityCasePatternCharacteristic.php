<?php

namespace App\Entity;

use App\Repository\CommunityCasePatternCharacteristicRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommunityCasePatternCharacteristicRepository::class)]
#[ORM\Table(
    name: 'community_case_pattern_characteristic',
    uniqueConstraints: [
        new ORM\UniqueConstraint(
            name: 'UNIQ_CASE_PATTERN_CHARACTERISTIC',
            columns: ['community_case_pattern_id', 'characteristic_id']
        )
    ]
)]
class CommunityCasePatternCharacteristic
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?CommunityCasePattern $communityCasePattern = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?DarkPatternCharacteristic $characteristic = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommunityCasePattern(): ?CommunityCasePattern
    {
        return $this->communityCasePattern;
    }

    public function setCommunityCasePattern(?CommunityCasePattern $communityCasePattern): static
    {
        $this->communityCasePattern = $communityCasePattern;

        return $this;
    }

    public function getCharacteristic(): ?DarkPatternCharacteristic
    {
        return $this->characteristic;
    }

    public function setCharacteristic(?DarkPatternCharacteristic $characteristic): static
    {
        $this->characteristic = $characteristic;

        return $this;
    }
}
