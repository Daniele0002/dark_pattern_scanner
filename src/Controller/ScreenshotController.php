<?php

namespace App\Controller;

use App\Service\Screenshot\ScreenshotOcrService;
use App\Service\Scanner\SemanticPatternDetector;
use App\Entity\Scan;
use App\Form\ScanType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ScreenshotController extends AbstractController
{
    #[Route('/screenshot/analyze', name: 'screenshot_analyze_legacy', methods: ['GET'])]
    public function legacy(): Response
    {
        return $this->redirectToRoute('scan_new');
    }

    #[Route('/scan/new/screenshot', name: 'screenshot_analyze', methods: ['POST'])]
    public function analyze(
        Request $request,
        ScreenshotOcrService $ocrService,
        SemanticPatternDetector $semanticDetector
    ): Response {
        $text = null;
        $screenshotPreview = null;
        $ocrWords = [];
        $visualDetections = [];

        $detections = [
            'semantic' => [],
        ];

        $error = null;

        if ($request->isMethod('POST')) {

            // Verifica CSRF
            if (!$this->isCsrfTokenValid(
                'screenshot_analyze',
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException();
            }

            // Recupera il file caricato
            $file = $request->files->get('screenshot');

            if (!$file instanceof UploadedFile) {

                $error = 'Seleziona uno screenshot.';
            } elseif ($file->getSize() > 10 * 1024 * 1024) {

                $error = 'Il file non può superare 10 MB.';
            } elseif (!in_array(
                strtolower($file->getClientOriginalExtension()),
                ['png', 'jpg', 'jpeg', 'webp'],
                true
            )) {

                $error = 'Formato non supportato. Usa PNG, JPG o WEBP.';
            } else {

                try {
                    $path = $file->getPathname();

                    if (!$file->isValid()) {
                        throw new \RuntimeException(
                            'Upload non valido: ' . $file->getErrorMessage()
                        );
                    }

                    if (!is_file($path) || !is_readable($path)) {
                        throw new \RuntimeException(
                            'Percorso upload: ' . $path .
                                ' | File esistente: ' . (file_exists($path) ? 'SI' : 'NO') .
                                ' | Leggibile: ' . (is_readable($path) ? 'SI' : 'NO')
                        );
                    }
                    // Prepara lo screenshot per mostrarlo anche dopo l'analisi
                    $imageContent = file_get_contents($file->getPathname());

                    if ($imageContent !== false) {
                        $mimeType = $file->getMimeType();

                        $screenshotPreview = sprintf(
                            'data:%s;base64,%s',
                            $mimeType,
                            base64_encode($imageContent)
                        );
                    }

                    // OCR dello screenshot
                    $text = $ocrService->extractText(
                        $file->getPathname(),
                        $file->getClientOriginalExtension()
                    );
                    $ocrWords = $ocrService->extractWords(
                        $file->getPathname(),
                        $file->getClientOriginalExtension()
                    );



                    // Suddivide il testo OCR in singole righe
                    $lines = preg_split('/\R/u', $text);

                    $blocks = [];

                    foreach ($lines as $line) {
                        $line = trim($line);

                        // Normalizza gli spazi
                        $line = preg_replace('/\s+/u', ' ', $line);

                        // Ignora righe troppo brevi
                        if (mb_strlen($line) < 5) {
                            continue;
                        }

                        // Ignora righe senza lettere
                        if (!preg_match('/\p{L}/u', $line)) {
                            continue;
                        }

                        // Elimina dettagli tecnici del prodotto
                        if (preg_match(
                            '/\b(Color|Material|Heel Height|Shaft Height|Fit Guide)\s*:/iu',
                            $line
                        )) {
                            continue;
                        }

                        // Elimina menu e navigazione del sito
                        $navigationTerms = [
                            'Women',
                            'Men',
                            'Kids',
                            'Best Sellers',
                            'Boot Shop',
                            'Shoes',
                            'Clothing',
                            'Bags',
                            'Accessories',
                            'Bundles',
                            'Clearance',
                            'Brands'
                        ];

                        $navigationCount = 0;

                        foreach ($navigationTerms as $term) {
                            if (stripos($line, $term) !== false) {
                                $navigationCount++;
                            }
                        }

                        // Se una riga contiene molti elementi di menu,
                        // probabilmente è navigazione e non un messaggio
                        if ($navigationCount >= 4) {
                            continue;
                        }

                        // Elimina elementi della barra dei preferiti
                        $browserTerms = [
                            'YouTube',
                            'Twitch',
                            'Meteo',
                            'ChatGPT',
                            'Claude',
                            'Gemini',
                            'Perplexity',
                            'Traduttore',
                            'Tutti i preferiti'
                        ];

                        $browserCount = 0;

                        foreach ($browserTerms as $term) {
                            if (stripos($line, $term) !== false) {
                                $browserCount++;
                            }
                        }

                        if ($browserCount >= 3) {
                            continue;
                        }

                        // Elimina tab generiche come "Detail Shipping & Returns"
                        if (preg_match(
                            '/^(Detail|Shipping|Returns)\b.*$/iu',
                            $line
                        )) {
                            continue;
                        }

                        // Mantiene le righe potenzialmente commerciali
                        $blocks[] = [
                            'text' => $line,
                            'tag' => 'ocr',
                        ];
                    }


                    // Rilevamento semantico
                    $semanticDetections = array_slice(
                        $semanticDetector->detect($blocks),
                        0,
                        15
                    );

                    // Risultati finali
                    $detections = [
                        'semantic' => array_values($semanticDetections),
                    ];
                } catch (\Throwable $exception) {

                    // Messaggio utile per individuare eventuali errori
                    $error = $exception->getMessage();
                }
            }
        }
        return $this->render('scan/new.html.twig', [
            'form' => $this->createForm(ScanType::class, new Scan())->createView(),
            'text' => $text,
            'detections' => $detections,
            'error' => $error,
            'screenshotPreview' => $screenshotPreview,
            'ocrWords' => $ocrWords,
            'visualDetections' => $visualDetections,
        ]);
    }
}
