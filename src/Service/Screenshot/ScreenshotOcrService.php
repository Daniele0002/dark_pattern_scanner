<?php

namespace App\Service\Screenshot;

use Symfony\Component\Process\Process;

class ScreenshotOcrService
{
    public function extractText(
        string $imagePath,
        string $extension = 'png'
    ): string {
        // Verifica che il file temporaneo ricevuto da Symfony esista
        if (!is_file($imagePath) || !is_readable($imagePath)) {
            throw new \RuntimeException(
                'Il file temporaneo ricevuto da Symfony non esiste o non è leggibile.'
            );
        }

        // Normalizza l'estensione
        $extension = strtolower($extension);

        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $extension = 'png';
        }

        // Crea un percorso temporaneo con estensione riconoscibile
        $ocrPath = sys_get_temp_dir()
            . '/dark_audit_'
            . bin2hex(random_bytes(8))
            . '.'
            . $extension;

        // Copia l'immagine nel nuovo file temporaneo
        if (!copy($imagePath, $ocrPath)) {
            throw new \RuntimeException(
                'Impossibile creare una copia temporanea dello screenshot.'
            );
        }

        try {
            // Avvia Tesseract OCR
            $process = new Process([
                'tesseract',
                $ocrPath,
                'stdout',
                '-l',
                'ita+eng'
            ]);

            $process->run();

            // Controlla eventuali errori di Tesseract
            if (!$process->isSuccessful()) {
                throw new \RuntimeException(
                    'Errore OCR: ' . $process->getErrorOutput()
                );
            }

            // Restituisce il testo riconosciuto
            return trim($process->getOutput());
        } finally {
            // Elimina il file temporaneo al termine dell'analisi
            if (file_exists($ocrPath)) {
                unlink($ocrPath);
            }
        }
    }

    public function extractWords(string $imagePath, string $extension = 'png'): array
    {
        if (!is_file($imagePath) || !is_readable($imagePath)) {
            throw new \RuntimeException('Immagine OCR non leggibile.');
        }

        $extension = strtolower($extension);

        if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $extension = 'png';
        }

        $ocrPath = sys_get_temp_dir()
            . '/dark_audit_words_'
            . bin2hex(random_bytes(8))
            . '.'
            . $extension;

        if (!copy($imagePath, $ocrPath)) {
            throw new \RuntimeException('Impossibile creare il file OCR temporaneo.');
        }

        try {
            $imageSize = getimagesize($ocrPath);

            if ($imageSize === false) {
                throw new \RuntimeException('Dimensioni immagine non leggibili.');
            }

            $imageWidth = $imageSize[0];
            $imageHeight = $imageSize[1];

            $process = new Process([
                'tesseract',
                $ocrPath,
                'stdout',
                '-l',
                'ita+eng',
                'tsv'
            ]);

            $process->run();

            if (!$process->isSuccessful()) {
                throw new \RuntimeException(
                    'Errore OCR coordinate: ' . $process->getErrorOutput()
                );
            }

            $words = [];
            $lines = preg_split('/\R/', trim($process->getOutput()));

            foreach ($lines as $index => $line) {
                // La prima riga del TSV contiene le intestazioni
                if ($index === 0 || trim($line) === '') {
                    continue;
                }

                $columns = explode("\t", $line);

                // Tesseract TSV: livello 5 = singola parola
                if (($columns[0] ?? null) !== '5') {
                    continue;
                }

                $text = trim($columns[11] ?? '');

                if ($text === '') {
                    continue;
                }

                $left = (int) ($columns[6] ?? 0);
                $top = (int) ($columns[7] ?? 0);
                $width = (int) ($columns[8] ?? 0);
                $height = (int) ($columns[9] ?? 0);
                $confidence = (float) ($columns[10] ?? 0);

                if ($width <= 0 || $height <= 0) {
                    continue;
                }

                $words[] = [
                    'text' => $text,
                    'confidence' => round($confidence, 2),

                    // Coordinate in pixel originali
                    'left' => $left,
                    'top' => $top,
                    'width' => $width,
                    'height' => $height,

                    // Coordinate percentuali per il canvas responsive
                    'x' => round(($left / $imageWidth) * 100, 4),
                    'y' => round(($top / $imageHeight) * 100, 4),
                    'w' => round(($width / $imageWidth) * 100, 4),
                    'h' => round(($height / $imageHeight) * 100, 4),
                ];
            }

            return $words;
        } finally {
            if (file_exists($ocrPath)) {
                unlink($ocrPath);
            }
        }
    }
}
