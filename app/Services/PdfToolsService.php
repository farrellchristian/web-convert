<?php

namespace App\Services;

use App\Exceptions\ConversionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\PdfParserException;
use ZipArchive;

class PdfToolsService
{
    public function __construct(
        private readonly ImageConverterService $imageService,
        private readonly NodePdfFallbackService $nodePdfFallback
    ) {
    }

    /**
     * Memisahkan PDF (extract rentang halaman atau burst semua halaman ke ZIP).
     * Otomatis fallback ke pdf-lib jika PDF menggunakan kompresi PDF 1.5+ (Object Stream).
     *
     * @return array{bytes: string, filename: string, mime: string, page_count: int, total_pages: int, original_size: int, output_size: int}
     */
    public function split(
        UploadedFile $file,
        string $mode = 'extract',
        ?string $ranges = null,
        ?string $outputName = null
    ): array {
        $displayName = $file->getClientOriginalName();
        $realPath = $this->assertReadablePdf($file);
        $originalSize = (int) $file->getSize();

        $baseName = $outputName !== null && trim($outputName) !== ''
            ? $this->imageService->sanitizeBaseName($outputName, 'split-pdf')
            : $this->imageService->sanitizeBaseName($displayName, 'split-pdf').'-split';

        try {
            $probe = new Fpdi();
            $totalPages = $probe->setSourceFile($realPath);

            if ($mode === 'burst') {
                return $this->burstAllPagesToZip($realPath, $displayName, $totalPages, $baseName, $originalSize);
            }

            $pages = $this->parsePageRanges($ranges ?? '', $totalPages, allowDuplicates: true);

            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pdf->SetCreator('WebConvert');
            $pdf->SetTitle($baseName);
            $pdf->setSourceFile($realPath);

            foreach ($pages as $pageNo) {
                $tplId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($tplId);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tplId);
            }

            $bytes = $pdf->Output('S');

            return [
                'bytes' => $bytes,
                'filename' => $baseName.'.pdf',
                'mime' => 'application/pdf',
                'page_count' => count($pages),
                'total_pages' => $totalPages,
                'original_size' => $originalSize,
                'output_size' => strlen($bytes),
            ];
        } catch (CrossReferenceException) {
            $fallback = $this->nodePdfFallback->split($file, $mode, $ranges, $baseName);
            $isBurst = $mode === 'burst';

            return [
                'bytes' => $fallback['bytes'],
                'filename' => $isBurst ? $baseName.'-pages.zip' : $baseName.'.pdf',
                'mime' => $isBurst ? 'application/zip' : 'application/pdf',
                'page_count' => $fallback['page_count'],
                'total_pages' => $fallback['total_pages'],
                'original_size' => $originalSize,
                'output_size' => strlen($fallback['bytes']),
            ];
        } catch (PdfParserException $e) {
            throw new ConversionException($this->parserErrorMessage($displayName, $e), 0, $e);
        }
    }

    /**
     * Memutar halaman PDF sebesar 90, 180, atau 270 derajat.
     * Otomatis fallback ke pdf-lib jika PDF menggunakan kompresi PDF 1.5+ (Object Stream).
     *
     * @return array{bytes: string, filename: string, mime: string, page_count: int, rotated_count: int, original_size: int, output_size: int}
     */
    public function rotate(
        UploadedFile $file,
        int $angle = 90,
        ?string $ranges = null,
        ?string $outputName = null
    ): array {
        if (! in_array($angle, [90, 180, 270], true)) {
            throw new ConversionException('Sudut rotasi harus 90, 180, atau 270 derajat.');
        }

        $displayName = $file->getClientOriginalName();
        $realPath = $this->assertReadablePdf($file);
        $originalSize = (int) $file->getSize();

        $baseName = $outputName !== null && trim($outputName) !== ''
            ? $this->imageService->sanitizeBaseName($outputName, 'rotated-pdf')
            : $this->imageService->sanitizeBaseName($displayName, 'rotated-pdf').'-rotated';

        try {
            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pdf->SetCreator('WebConvert');
            $totalPages = $pdf->setSourceFile($realPath);

            $targetSet = [];
            if ($ranges !== null && trim($ranges) !== '') {
                $parsed = $this->parsePageRanges($ranges, $totalPages, allowDuplicates: false);
                $targetSet = array_flip($parsed);
            }

            $rotatedCount = 0;

            for ($pageNo = 1; $pageNo <= $totalPages; $pageNo++) {
                $tplId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($tplId);

                $shouldRotate = $targetSet === [] || isset($targetSet[$pageNo]);
                $pageRotation = $shouldRotate ? $angle : 0;

                if ($shouldRotate) {
                    $rotatedCount++;
                }

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']], $pageRotation);
                $pdf->useTemplate($tplId);
            }

            $bytes = $pdf->Output('S');

            return [
                'bytes' => $bytes,
                'filename' => $baseName.'.pdf',
                'mime' => 'application/pdf',
                'page_count' => $totalPages,
                'rotated_count' => $rotatedCount,
                'original_size' => $originalSize,
                'output_size' => strlen($bytes),
            ];
        } catch (CrossReferenceException) {
            $fallback = $this->nodePdfFallback->rotate($file, $angle, $ranges);

            return [
                'bytes' => $fallback['bytes'],
                'filename' => $baseName.'.pdf',
                'mime' => 'application/pdf',
                'page_count' => $fallback['page_count'],
                'rotated_count' => $fallback['rotated_count'],
                'original_size' => $originalSize,
                'output_size' => strlen($fallback['bytes']),
            ];
        } catch (PdfParserException $e) {
            throw new ConversionException($this->parserErrorMessage($displayName, $e), 0, $e);
        }
    }

    /**
     * @return array{bytes: string, filename: string, mime: string, page_count: int, total_pages: int, original_size: int, output_size: int}
     */
    private function burstAllPagesToZip(
        string $realPath,
        string $displayName,
        int $totalPages,
        string $baseName,
        int $originalSize
    ): array {
        if (! class_exists(ZipArchive::class)) {
            Log::error('ZipArchive extension unavailable during PDF burst.');
            throw new ConversionException('Layanan pengemasan arsip ZIP sedang tidak tersedia.');
        }

        $tempZipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'wc_split_'.bin2hex(random_bytes(8)).'.zip';
        $zip = new ZipArchive();

        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new ConversionException('Gagal membuat file ZIP sementara.');
        }

        $padLength = max(2, strlen((string) $totalPages));

        try {
            for ($pageNo = 1; $pageNo <= $totalPages; $pageNo++) {
                $singlePdf = new Fpdi();
                $singlePdf->SetAutoPageBreak(false);
                $singlePdf->setSourceFile($realPath);

                $tplId = $singlePdf->importPage($pageNo);
                $size = $singlePdf->getTemplateSize($tplId);
                $singlePdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $singlePdf->useTemplate($tplId);

                $entryName = sprintf('%s-halaman-%0'.$padLength.'d.pdf', $baseName, $pageNo);
                $zip->addFromString($entryName, $singlePdf->Output('S'));
            }

            $zip->close();
            $zipBytes = file_get_contents($tempZipPath);

            if ($zipBytes === false) {
                throw new ConversionException("Gagal membaca hasil ZIP untuk '{$displayName}'.");
            }

            return [
                'bytes' => $zipBytes,
                'filename' => $baseName.'-pages.zip',
                'mime' => 'application/zip',
                'page_count' => $totalPages,
                'total_pages' => $totalPages,
                'original_size' => $originalSize,
                'output_size' => strlen($zipBytes),
            ];
        } finally {
            if (is_file($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }
    }

    /**
     * @return array<int, int>
     */
    private function parsePageRanges(string $raw, int $totalPages, bool $allowDuplicates): array
    {
        $cleaned = trim($raw);

        if ($cleaned === '') {
            throw new ConversionException("Masukkan rentang halaman yang diinginkan (misalnya: 1-3, 5). Dokumen ini memiliki {$totalPages} halaman.");
        }

        $tokens = array_filter(array_map('trim', explode(',', $cleaned)), fn (string $t): bool => $t !== '');
        $pages = [];

        foreach ($tokens as $token) {
            if (preg_match('/^(\d+)$/', $token, $m)) {
                $page = (int) $m[1];
                $this->assertValidPageNumber($page, $totalPages);
                $pages[] = $page;
            } elseif (preg_match('/^(\d+)\s*-\s*(\d+)$/', $token, $m)) {
                $start = (int) $m[1];
                $end = (int) $m[2];
                $this->assertValidPageNumber($start, $totalPages);
                $this->assertValidPageNumber($end, $totalPages);

                if ($start > $end) {
                    throw new ConversionException("Rentang halaman '{$token}' tidak valid (angka awal lebih besar dari akhir).");
                }

                for ($p = $start; $p <= $end; $p++) {
                    $pages[] = $p;
                }
            } else {
                throw new ConversionException("Format rentang halaman '{$token}' tidak dikenali. Gunakan format angka seperti 1-3, 5.");
            }
        }

        if ($pages === []) {
            throw new ConversionException('Tidak ada halaman valid yang dipilih.');
        }

        return $allowDuplicates ? $pages : array_values(array_unique($pages));
    }

    private function assertValidPageNumber(int $page, int $totalPages): void
    {
        if ($page < 1 || $page > $totalPages) {
            throw new ConversionException("Halaman {$page} berada di luar jangkauan (PDF ini memiliki {$totalPages} halaman).");
        }
    }

    private function assertReadablePdf(UploadedFile $file): string
    {
        $displayName = $file->getClientOriginalName();
        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_readable($realPath)) {
            throw new ConversionException("File PDF '{$displayName}' tidak dapat dibaca.");
        }

        $handle = @fopen($realPath, 'rb');
        $header = $handle !== false ? fread($handle, 1024) : false;
        if ($handle !== false) {
            fclose($handle);
        }

        if (! is_string($header) || ! str_contains($header, '%PDF-')) {
            throw new ConversionException("File '{$displayName}' bukan dokumen PDF yang valid.");
        }

        return $realPath;
    }

    private function parserErrorMessage(string $displayName, PdfParserException $e): string
    {
        Log::warning('PDF parser error', ['file' => $displayName, 'error' => $e->getMessage()]);

        return "File '{$displayName}' tidak dapat diproses. Pastikan dokumen PDF valid dan tidak terkunci password.";
    }
}
