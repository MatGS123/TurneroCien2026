<?php

namespace App\Services;

use App\Models\Estudio;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class DocumentTextExtractor
{
    private const MAX_FILE_BYTES = 10_485_760;
    private const MAX_TEXT_CHARS = 100_000;

    /**
     * Extrae texto sin aceptar rutas enviadas por el usuario.
     * La ruta y el disco siempre se resuelven desde un registro autorizado.
     *
     * @return array{text: string, pages: int|null, extension: string}
     */
    public function extract(Estudio $estudio): array
    {
        [$realPath] = $this->resolveDocument($estudio);

        if (filesize($realPath) > self::MAX_FILE_BYTES) {
            throw new RuntimeException('El documento supera el límite de 10 MB.');
        }

        $extension = strtolower((string) ($estudio->archivo_extension ?: pathinfo($realPath, PATHINFO_EXTENSION)));
        $result = match ($extension) {
            'pdf' => $this->extractPdf($realPath),
            'docx' => ['text' => $this->extractOpenXml($realPath, 'word/document.xml'), 'pages' => null],
            'doc' => ['text' => $this->extractWithLibreOffice($realPath), 'pages' => null],
            'odt' => ['text' => $this->extractOpenXml($realPath, 'content.xml'), 'pages' => null],
            'txt', 'md', 'csv' => ['text' => (string) file_get_contents($realPath), 'pages' => null],
            'rtf' => ['text' => $this->extractRtf($realPath), 'pages' => null],
            'png', 'jpg', 'jpeg', 'tif', 'tiff', 'webp', 'bmp' => ['text' => $this->extractImage($realPath), 'pages' => null],
            default => throw new RuntimeException('Tipo de documento no compatible para extracción de texto.'),
        };

        $text = $this->normalize($result['text']);

        if ($text === '') {
            throw new RuntimeException('No se pudo extraer texto legible del documento.');
        }

        return [
            'text' => function_exists('mb_substr')
                ? mb_substr($text, 0, self::MAX_TEXT_CHARS)
                : substr($text, 0, self::MAX_TEXT_CHARS),
            'pages' => $result['pages'],
            'extension' => $extension,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function resolveDocument(Estudio $estudio): array
    {
        $relativePath = ltrim((string) $estudio->archivo_pdf, '/');
        if ($relativePath === '') {
            throw new RuntimeException('El documento no tiene una ruta almacenada.');
        }

        // Los documentos nuevos se guardan en local; los registros antiguos pueden estar en public.
        $preferred = (string) ($estudio->archivo_disk ?: 'public');
        $diskNames = array_values(array_unique([$preferred, 'public', 'local']));

        foreach ($diskNames as $diskName) {
            if (! in_array($diskName, ['local', 'public'], true)) {
                continue;
            }

            try {
                $disk = Storage::disk($diskName);
                $absolutePath = $disk->path($relativePath);
                $root = realpath($disk->path(''));
                $realPath = realpath($absolutePath);
            } catch (\Throwable) {
                continue;
            }

            if ($root && $realPath
                && ($realPath === $root || str_starts_with($realPath, $root . DIRECTORY_SEPARATOR))
                && is_file($realPath)
                && is_readable($realPath)) {
                return [$realPath, $diskName];
            }
        }

        throw new RuntimeException('El documento no está disponible en el almacenamiento configurado.');
    }

    private function extractPdf(string $path): array
    {
        $pages = null;
        $info = $this->runCommand(['pdfinfo', $path], 20);
        if ($info !== null && preg_match('/^Pages:\s+(\d+)/mi', $info, $matches)) {
            $pages = (int) $matches[1];
        }

        $text = '';
        if ($this->commandExists('pdftotext')) {
            if ($pages && $pages <= 50) {
                for ($page = 1; $page <= $pages; $page++) {
                    $pageText = $this->runCommand([
                        'pdftotext', '-layout', '-f', (string) $page, '-l', (string) $page,
                        '-enc', 'UTF-8', $path, '-',
                    ], 45);
                    if ($pageText === null) {
                        throw new RuntimeException('No se pudo leer el PDF.');
                    }
                    $text .= "[Página {$page}]\n" . $pageText . "\n\n";
                }
            } else {
                $text = $this->runCommand(['pdftotext', '-layout', '-enc', 'UTF-8', $path, '-'], 45) ?? '';
            }
        }

        // No se bloquea toda la aplicación si Hostinger no tiene Poppler instalado.
        // Este fallback cubre PDFs sencillos con texto sin compresión; los escaneados requieren OCR.
        if (trim($text) === '') {
            $text = $this->extractBasicPdfText($path);
        }

        if (trim($text) === '' && $this->commandExists('pdftoppm') && $this->commandExists('tesseract')) {
            $text = $this->extractScannedPdf($path);
        }

        if (trim($text) === '') {
            throw new RuntimeException('No se pudo leer el PDF en este servidor. Instalá pdftotext o cargá un PDF con texto seleccionable.');
        }

        return ['text' => $text, 'pages' => $pages];
    }

    private function extractBasicPdfText(string $path): string
    {
        $contents = (string) file_get_contents($path);
        $parts = [];

        if (preg_match_all('/\((?:\\.|[^\\)])*\)/s', $contents, $matches)) {
            foreach ($matches[0] as $match) {
                $value = substr($match, 1, -1);
                $value = preg_replace_callback('/\\([\\()\\\\])/', fn ($m) => $m[1], $value) ?? $value;
                $value = preg_replace('/\\(?:n|r|t)/', ' ', $value) ?? $value;
                if (preg_match('/[[:alnum:]]/u', $value)) {
                    $parts[] = $value;
                }
            }
        }

        return implode("\n", $parts);
    }

    private function extractOpenXml(string $path, string $entry): string
    {
        $xml = null;

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path) === true) {
                $xml = $zip->getFromName($entry);
                $zip->close();
            }
        }

        if ($xml === false || $xml === null) {
            $xml = $this->runCommand(['unzip', '-p', $path, $entry], 20);
        }

        if ($xml === null || trim($xml) === '') {
            throw new RuntimeException('No se encontró el contenido textual del documento.');
        }

        $xml = preg_replace('/<w:tab\s*\/?\s*>/i', "\t", $xml) ?? $xml;
        $xml = preg_replace('/<w:(?:br|cr)\s*\/?\s*>/i', "\n", $xml) ?? $xml;
        $xml = preg_replace('/<text:line-break\s*\/?\s*>/i', "\n", $xml) ?? $xml;

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function extractRtf(string $path): string
    {
        $contents = (string) file_get_contents($path);
        $contents = preg_replace('/\\par[d]?\s*/i', "\n", $contents) ?? $contents;
        $contents = preg_replace("/\\\\'[0-9a-f]{2}/i", '', $contents) ?? $contents;
        $contents = preg_replace('/\\\\[a-z]+-?\d*\s?/i', '', $contents) ?? $contents;

        return trim(str_replace(['{', '}'], '', $contents));
    }

    private function extractImage(string $path): string
    {
        if (! $this->commandExists('tesseract')) {
            throw new RuntimeException('No se puede aplicar OCR porque tesseract no está instalado en el servidor.');
        }

        return $this->runCommand(['tesseract', $path, 'stdout', '-l', 'spa+eng'], 60) ?? '';
    }

    private function extractScannedPdf(string $path): string
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cien-consultant-ocr-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);

        try {
            if ($this->runCommand(['pdftoppm', '-jpeg', '-r', '150', $path, $directory . DIRECTORY_SEPARATOR . 'page'], 90) === null) {
                return '';
            }

            $pages = glob($directory . DIRECTORY_SEPARATOR . 'page-*.jpg') ?: [];
            sort($pages, SORT_NATURAL);
            $text = [];

            foreach ($pages as $index => $page) {
                $ocr = $this->runCommand(['tesseract', $page, 'stdout', '-l', 'spa+eng'], 60);
                if ($ocr !== null && trim($ocr) !== '') {
                    $text[] = '[Página ' . ($index + 1) . "]\n" . $ocr;
                }
            }

            return implode("\n\n", $text);
        } finally {
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }

    private function extractWithLibreOffice(string $path): string
    {
        if (! $this->commandExists('libreoffice')) {
            throw new RuntimeException('No se puede leer DOC porque libreoffice no está instalado. Convertí el archivo a DOCX o PDF.');
        }

        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cien-consultant-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);

        try {
            $converted = $directory . DIRECTORY_SEPARATOR . pathinfo($path, PATHINFO_FILENAME) . '.txt';
            if ($this->runCommand(['libreoffice', '--headless', '--convert-to', 'txt:Text', '--outdir', $directory, $path], 60) === null || ! is_readable($converted)) {
                throw new RuntimeException('No se pudo convertir el documento DOC.');
            }

            return (string) file_get_contents($converted);
        } finally {
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }

    private function commandExists(string $command): bool
    {
        try {
            return (new Process([$command, '--version']))->setTimeout(10)->run() === 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function runCommand(array $command, int $timeout): ?string
    {
        try {
            $process = new Process($command);
            $process->setTimeout($timeout);
            $process->run();

            return $process->isSuccessful() ? $process->getOutput() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;

        return trim($text);
    }
}
