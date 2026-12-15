<?php

namespace App\Service\Scanner;

use App\Entity\Scan;
use Doctrine\ORM\EntityManagerInterface;

class ScanManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ScannerService $scannerService
    ) {}

    public function start(string $url): array
    {
        // 1. Creiamo una nuova scansione
        $scan = new Scan();
        $scan->setUrl($url);

        // 2. Salviamo la scansione nel database
        $this->entityManager->persist($scan);
        $this->entityManager->flush();

        // 3. Avviamo il motore di scansione
        try {
            $results = $this->scannerService->scan($scan);

            return [
                'scan' => $scan,
                'results' => $results,
                'error' => null
            ];
        } catch (\Throwable $e) {
            return [
                'scan' => $scan,
                'results' => [],
                'error' => $e->getMessage()
            ];
        }
    }
    public function startFromHtml(string $sourceName, string $html): array
    {
        $scan = new Scan();
        // La colonna url è già usata dal report come identificativo della sorgente.
        $scan->setUrl('file://' . basename($sourceName));

        $this->entityManager->persist($scan);
        $this->entityManager->flush();

        try {
            $results = $this->scannerService->scanHtml($scan, $html, $sourceName);

            return ['scan' => $scan, 'results' => $results, 'error' => null];
        } catch (\Throwable $e) {
            return ['scan' => $scan, 'results' => [], 'error' => $e->getMessage()];
        }
    }

}
