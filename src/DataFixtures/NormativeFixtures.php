<?php

namespace App\DataFixtures;

use App\Entity\Normative;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class NormativeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $normatives = [
            [
                'code' => 'DSA',
                'title' => 'Digital Services Act',
                'type' => 'REGULATION',
                'legalStatus' => 'BINDING',
                'sourceUrl' => 'https://eur-lex.europa.eu/eli/reg/2022/2065/oj',
            ],
            [
                'code' => 'GDPR',
                'title' => 'General Data Protection Regulation',
                'type' => 'REGULATION',
                'legalStatus' => 'BINDING',
                'sourceUrl' => 'https://eur-lex.europa.eu/eli/reg/2016/679/oj',
            ],
            [
                'code' => 'UCPD',
                'title' => 'Unfair Commercial Practices Directive',
                'type' => 'DIRECTIVE',
                'legalStatus' => 'BINDING',
                'sourceUrl' => 'https://eur-lex.europa.eu/eli/dir/2005/29/oj',
            ],
            [
                'code' => 'CRD',
                'title' => 'Consumer Rights Directive',
                'type' => 'DIRECTIVE',
                'legalStatus' => 'BINDING',
                'sourceUrl' => 'https://eur-lex.europa.eu/eli/dir/2011/83/oj',
            ],
            [
                'code' => 'UCTD',
                'title' => 'Unfair Contract Terms Directive',
                'type' => 'DIRECTIVE',
                'legalStatus' => 'BINDING',
                'sourceUrl' => 'https://eur-lex.europa.eu/eli/dir/1993/13/oj',
            ],
            [
                'code' => 'EPDB_GUIDELINES_03_2022',
                'title' => 'Guidelines 03/2022 on deceptive design patterns in social media platform interfaces',
                'type' => 'GUIDELINE',
                'legalStatus' => 'NON_BINDING',
                'sourceUrl' => 'https://www.edpb.europa.eu/',
            ],
        ];

        $repository = $manager->getRepository(Normative::class);

        foreach ($normatives as $data) {
            $existingNormative = $repository->findOneBy([
                'code' => $data['code'],
            ]);

            if ($existingNormative) {
                continue;
            }

            $normative = new Normative();

            $normative->setCode($data['code']);
            $normative->setTitle($data['title']);
            $normative->setType($data['type']);
            $normative->setLegalStatus($data['legalStatus']);
            $normative->setSourceUrl($data['sourceUrl']);

            $manager->persist($normative);
        }

        $manager->flush();
    }
}
