<?php

namespace App\Controller;

use App\Entity\Scan;
use App\Form\ScanType;
use App\Repository\ScanRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\Scanner\ScanManager;
use Doctrine\ORM\EntityManagerInterface;

final class ScanController extends AbstractController
{
    // Mostra tutte le scansioni
    // Mostra la dashboard e lo storico delle scansioni
    #[Route('/scan/dashboard', name: 'app_scan')]
    public function index(ScanRepository $scanRepository): Response
    {
        $scans = $scanRepository->findBy(
            [],
            ['startedAt' => 'DESC']
        );

        $stats = [
            'totalScans' => count($scans),
            'completedScans' => 0,
            'failedScans' => 0,
            'totalDetections' => 0,
        ];

        foreach ($scans as $scan) {

            if ($scan->getStatus() === 'completed') {
                $stats['completedScans']++;
            }

            if ($scan->getStatus() === 'failed') {
                $stats['failedScans']++;
            }

            $stats['totalDetections'] += $scan->getScanResults()->count();
        }

        return $this->render('scan/index.html.twig', [
            'scans' => $scans,
            'stats' => $stats,
        ]);
    }
    // Crea una nuova scansione
    #[Route('/scan/new', name: 'scan_new')]
    public function new(
        Request $request,
        ScanManager $scanManager,
    ): Response {
        $scan = new Scan();

        $form = $this->createForm(ScanType::class, $scan);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $uploadedFile */
            $uploadedFile = $form->get('projectFile')->getData();

            if ($uploadedFile instanceof UploadedFile) {
                try {
                    $originalName = basename($uploadedFile->getClientOriginalName());
                    $extension = strtolower($uploadedFile->getClientOriginalExtension());
                    $allowed = ['html', 'htm', 'php', 'css', 'js', 'zip'];

                    if (!in_array($extension, $allowed, true)) {
                        throw new \RuntimeException('Formato non supportato. Carica HTML, PHP, CSS, JS o ZIP.');
                    }

                    $content = $uploadedFile->getContent();
                    if ($extension === 'zip') {
                        if (!class_exists(\ZipArchive::class)) {
                            throw new \RuntimeException('Estensione PHP zip non disponibile.');
                        }
                        $zip = new \ZipArchive();
                        if ($zip->open($uploadedFile->getPathname()) !== true) {
                            throw new \RuntimeException('Impossibile aprire l’archivio ZIP.');
                        }
                        $parts = [];
                        $totalBytes = 0;
                        $count = 0;
                        for ($i = 0; $i < $zip->numFiles; $i++) {
                            $entry = $zip->getNameIndex($i);
                            if (!$entry || str_contains($entry, '../') || str_starts_with($entry, '/')) continue;
                            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                            if (!in_array($ext, ['html', 'htm', 'php', 'css', 'js'], true)) continue;
                            $stream = $zip->getStream($entry);
                            if (!$stream) continue;
                            $fileContent = stream_get_contents($stream);
                            fclose($stream);
                            $totalBytes += strlen($fileContent);
                            if (++$count > 80 || $totalBytes > 20000000) {
                                $zip->close();
                                throw new \RuntimeException('ZIP troppo grande o contiene troppi file analizzabili (limite: 80 file / 20 MB).');
                            }
                            $parts[] = $this->sourceAsHtml($entry, $fileContent, $ext);
                        }
                        $zip->close();
                        if (!$parts) throw new \RuntimeException('Nel ZIP non sono stati trovati file HTML, PHP, CSS o JS.');
                        $content = implode("\n", $parts);
                    } else {
                        $content = $this->sourceAsHtml($originalName, $content, $extension);
                    }

                    $result = $scanManager->startFromHtml($originalName, $content);
                } catch (\RuntimeException $e) {
                    $this->addFlash('error', $e->getMessage());
                    return $this->redirectToRoute('scan_new');
                }
            } elseif ($scan->getUrl()) {
                $result = $scanManager->start($scan->getUrl());
            } else {
                $this->addFlash('error', 'Inserisci un URL oppure carica un file di progetto.');
                return $this->redirectToRoute('scan_new');
            }

            return $this->redirectToRoute('scan_show', [
                'id' => $result['scan']->getId(),
            ]);
        }

        return $this->render('scan/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function sourceAsHtml(string $name, string $content, string $extension): string
    {
        if (in_array($extension, ['html', 'htm'], true)) {
            return $content;
        }
        // Per i sorgenti di codice rendiamo il testo leggibile dai detector
        // senza eseguirlo: è un'analisi statica, non un runtime browser/PHP.
        return '<section><h2>' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</h2><pre>' . htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</pre></section>';
    }

    // Mostra i dettagli di una scansione
    #[Route('/scan/{id}', name: 'scan_show', requirements: ['id' => '\d+'])]
    public function show(Scan $scan): Response
    {
        return $this->render('scan/show.html.twig', [
            'scan' => $scan,
        ]);
    }
    #[Route('/scan/{id}/delete', name: 'app_scan_delete', methods: ['POST'])]
    public function delete(
        Scan $scan,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {

        if (!$this->isCsrfTokenValid(
            'delete' . $scan->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException();
        }

        $entityManager->remove($scan);
        $entityManager->flush();

        $this->addFlash('success', 'Scansione eliminata correttamente.');

        return $this->redirectToRoute('app_scan');
    }
}
