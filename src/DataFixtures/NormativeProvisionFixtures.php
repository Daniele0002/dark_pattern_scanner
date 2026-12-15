<?php

namespace App\DataFixtures;

use App\Entity\Normative;
use App\Entity\NormativeProvision;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class NormativeProvisionFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $provisions = [
            [
                'normativeCode' => 'DSA',
                'articleNumber' => '25',
                'title' => 'Interfacce online',
                'content' => 'La disposizione vieta ai fornitori di piattaforme online di progettare, organizzare o gestire le interfacce in modo da ingannare o manipolare i destinatari del servizio, oppure da compromettere materialmente la loro capacità di prendere decisioni libere e informate.',
            ],
            [
                'normativeCode' => 'GDPR',
                'articleNumber' => '7',
                'title' => 'Condizioni per il consenso',
                'content' => 'La disposizione disciplina le condizioni per ottenere e dimostrare un consenso valido, compresa la possibilità di revocarlo. Il consenso deve essere libero, specifico, informato e inequivocabile.',
            ],
            [
                'normativeCode' => 'GDPR',
                'articleNumber' => '5(1)(a)',
                'title' => 'Principi di liceità, correttezza e trasparenza',
                'content' => 'I dati personali devono essere trattati in modo lecito, corretto e trasparente nei confronti dell’interessato.',
            ],
            [
                'normativeCode' => 'UCPD',
                'articleNumber' => '6',
                'title' => 'Azioni ingannevoli',
                'content' => 'La disposizione riguarda le pratiche commerciali che contengono informazioni false o che, anche attraverso la presentazione complessiva, possono ingannare il consumatore e indurlo a una decisione commerciale che altrimenti non avrebbe preso.',
            ],
            [
                'normativeCode' => 'CRD',
                'articleNumber' => '8(2)',
                'title' => 'Obblighi formali per i contratti a distanza',
                'content' => 'La disposizione stabilisce obblighi informativi e di presentazione nelle procedure di conclusione dei contratti a distanza, inclusa la necessità che il consumatore riconosca esplicitamente l’obbligo di pagamento.',
            ],
            [
                'normativeCode' => 'UCTD',
                'articleNumber' => '3',
                'title' => 'Clausole abusive',
                'content' => 'La disposizione definisce il carattere abusivo delle clausole contrattuali non negoziate individualmente che, in contrasto con il requisito della buona fede, determinano un significativo squilibrio dei diritti e degli obblighi delle parti a danno del consumatore.',
            ],
        ];

        $normativeRepository = $manager->getRepository(Normative::class);
        $provisionRepository = $manager->getRepository(NormativeProvision::class);

        foreach ($provisions as $data) {
            $normative = $normativeRepository->findOneBy([
                'code' => $data['normativeCode'],
            ]);

            if (!$normative) {
                throw new \RuntimeException(
                    'Normativa non trovata: ' . $data['normativeCode']
                );
            }

            $existingProvision = $provisionRepository->findOneBy([
                'normative' => $normative,
                'articleNumber' => $data['articleNumber'],
            ]);

            if ($existingProvision) {
                continue;
            }

            $provision = new NormativeProvision();

            $provision->setNormative($normative);
            $provision->setArticleNumber($data['articleNumber']);
            $provision->setTitle($data['title']);
            $provision->setContent($data['content']);
            $provision->setSourceUrl($normative->getSourceUrl());

            $manager->persist($provision);
        }

        $manager->flush();
    }
}
