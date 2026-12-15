<?php

namespace App\DataFixtures;

use App\Entity\DarkPattern;
use App\Entity\Normative;
use App\Entity\NormativeProvision;
use App\Entity\PatternRegulationLink;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class PatternRegulationLinkFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $links = [
            [
                'pattern' => 'Countdown Timer',
                'normative' => 'UCPD',
                'article' => '6',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'Un conto alla rovescia può assumere rilevanza quando comunica informazioni ingannevoli sulla durata di un\'offerta o induce il consumatore a una decisione commerciale che altrimenti non avrebbe preso.',
                'conditions' => 'La pratica deve essere valutata nel contesto commerciale e rispetto alla veridicità delle informazioni mostrate.',
                'limitations' => 'La presenza di un timer non costituisce automaticamente una pratica commerciale sleale.',
            ],
            [
                'pattern' => 'Limited-time Message',
                'normative' => 'UCPD',
                'article' => '6',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'Un messaggio relativo a una scadenza può essere rilevante se comunica informazioni false o fuorvianti sulla disponibilità temporale dell\'offerta.',
                'conditions' => 'Occorre verificare la veridicità della scadenza e il possibile effetto sulla decisione commerciale.',
                'limitations' => 'Una promozione realmente limitata nel tempo non è, per questo solo motivo, illecita.',
            ],
            [
                'pattern' => 'Fake Urgency',
                'normative' => 'UCPD',
                'article' => '6',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'La falsa urgenza può rientrare nell\'ambito delle azioni ingannevoli quando presenta informazioni non veritiere e può influenzare la decisione commerciale del consumatore.',
                'conditions' => 'È necessario accertare il carattere ingannevole del messaggio e il contesto della pratica.',
                'limitations' => 'La classificazione del pattern da parte dello strumento non dimostra da sola la falsità del messaggio.',
            ],
            [
                'pattern' => 'Hidden Costs',
                'normative' => 'UCPD',
                'article' => '6',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'La presentazione incompleta o fuorviante del prezzo può incidere sulla decisione commerciale del consumatore.',
                'conditions' => 'La valutazione dipende dalle informazioni sul prezzo effettivamente comunicate e dal momento in cui vengono mostrate.',
                'limitations' => 'La rilevanza giuridica deve essere verificata anche alla luce delle disposizioni specifiche applicabili al prezzo e al contratto.',
            ],
            [
                'pattern' => 'Confirmshaming',
                'normative' => 'DSA',
                'article' => '25',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'Un\'interfaccia che condiziona o manipola la scelta dell\'utente può essere pertinente al divieto di interfacce ingannevoli o manipolative previsto per le piattaforme online.',
                'conditions' => 'Occorre verificare che il soggetto rientri nell\'ambito di applicazione dell\'articolo e che l\'interfaccia comprometta materialmente la capacità di scelta libera e informata.',
                'limitations' => 'L\'articolo 25 DSA non si applica indistintamente a ogni sito web o applicazione.',
            ],
            [
                'pattern' => 'Visual Interference',
                'normative' => 'DSA',
                'article' => '25',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'La disposizione può essere pertinente quando la progettazione dell\'interfaccia ostacola o manipola materialmente la capacità del destinatario di prendere decisioni libere e informate.',
                'conditions' => 'La valutazione richiede analisi del contesto, dell\'effetto dell\'interfaccia e dell\'ambito soggettivo del DSA.',
                'limitations' => 'Non ogni scelta grafica o gerarchia visiva costituisce un\'interfaccia manipolativa.',
            ],
            [
                'pattern' => 'Forced Enrollment',
                'normative' => 'GDPR',
                'article' => '7',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'Se l\'iscrizione comporta la raccolta o il trattamento di dati personali basati sul consenso, la modalità con cui viene richiesto il consenso può essere rilevante.',
                'conditions' => 'Il collegamento riguarda i trattamenti per i quali il consenso è la base giuridica e richiede una valutazione della sua effettiva libertà.',
                'limitations' => 'Il GDPR non impone che ogni servizio debba consentire l\'accesso senza registrazione.',
            ],
            [
                'pattern' => 'Hard to Cancel',
                'normative' => 'GDPR',
                'article' => '7',
                'relevance' => 'CONDITIONAL',
                'rationale' => 'Quando il trattamento si basa sul consenso, la difficoltà di revocarlo può essere pertinente al requisito secondo cui la revoca deve essere possibile e non più difficile del conferimento.',
                'conditions' => 'Il trattamento deve essere basato sul consenso; occorre analizzare il percorso effettivo di revoca.',
                'limitations' => 'La disposizione riguarda la revoca del consenso al trattamento dei dati, non ogni forma di cancellazione di un account o recesso contrattuale.',
            ],
        ];

        $darkPatternRepository = $manager->getRepository(DarkPattern::class);
        $normativeRepository = $manager->getRepository(Normative::class);
        $provisionRepository = $manager->getRepository(NormativeProvision::class);
        $linkRepository = $manager->getRepository(PatternRegulationLink::class);

        foreach ($links as $data) {
            $darkPattern = $darkPatternRepository->findOneBy([
                'name' => $data['pattern'],
            ]);

            if (!$darkPattern) {
                throw new \RuntimeException(
                    'Dark pattern non trovato: ' . $data['pattern']
                );
            }

            $normative = $normativeRepository->findOneBy([
                'code' => $data['normative'],
            ]);

            if (!$normative) {
                throw new \RuntimeException(
                    'Normativa non trovata: ' . $data['normative']
                );
            }

            $provision = $provisionRepository->findOneBy([
                'normative' => $normative,
                'articleNumber' => $data['article'],
            ]);

            if (!$provision) {
                throw new \RuntimeException(
                    'Disposizione non trovata: '
                        . $data['normative']
                        . ' Art. '
                        . $data['article']
                );
            }

            $existingLink = $linkRepository->findOneBy([
                'darkPattern' => $darkPattern,
                'provision' => $provision,
            ]);

            if ($existingLink) {
                continue;
            }

            $link = new PatternRegulationLink();

            $link->setDarkPattern($darkPattern);
            $link->setProvision($provision);
            $link->setRelevance($data['relevance']);
            $link->setRationale($data['rationale']);
            $link->setConditions($data['conditions']);
            $link->setLimitations($data['limitations']);

            $manager->persist($link);
        }

        $manager->flush();
    }
}
