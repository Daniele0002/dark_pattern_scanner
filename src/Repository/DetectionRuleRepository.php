<?php

namespace App\Repository;

use App\Entity\DetectionRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DetectionRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DetectionRule::class);
    }

    /**
     * Recupera le regole teoriche utilizzabili come riferimenti per il rilevamento semantico.
     */
    public function findSemanticRules(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere(
                'd.analysisType LIKE :text
            OR d.analysisType LIKE :semantic'
            )
            ->setParameter('text', '%Text%')
            ->setParameter('semantic', '%Semantic%')
            ->orderBy('d.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByDarkPatternName(string $patternName): ?DetectionRule
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.darkPattern', 'p')
            ->andWhere('p.name = :patternName')
            ->setParameter('patternName', $patternName)
            ->orderBy('d.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
