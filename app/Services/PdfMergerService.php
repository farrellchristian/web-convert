<?php

namespace App\Services;

use App\Exceptions\ConversionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\PdfParserException;

class PdfMergerService
{
    public function __construct(
        private readonly ImageConverterService $imageService,
        private readonly NodePdfFallbackService $nodePdfFallback
    ) {
    }

    /**
     * Menggabungkan 2 atau lebih file PDF sesuai urutan unggahan.
     * Otomatis beralih ke engine pdf-lib untuk PDF 1.5+ (Object Stream / compressed XRef).
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{bytes: string, filename: string, page_count: int, file_count: int, original_size: int, output_size: int}
     */
    public function merge(array $files, ?string $outputName = null): array
    {
        if (count($files) < 2) {
            throw new ConversionException('Unggah minimal 2 file PDF untuk digabungkan.');
        }

        $originalTotal = 0;
        foreach ($files as $file) {
            $displayName = $file->getClientOriginalName();
            $realPath = $file->getRealPath();
            $originalTotal += (int) $file->getSize();

            if ($realPath === false || ! is_readable($realPath)) {
                throw new ConversionException("File PDF '{$displayName}' tidak dapat dibaca.");
            }

            if (! $this->hasPdfSignature($realPath)) {
                throw new ConversionException("File '{$displayName}' bukan file PDF yang valid.");
            }
        }

        $baseName = $outputName !== null && trim($outputName) !== ''
            ? $this->imageService->sanitizeBaseName($outputName, 'merged-pdf')
            : 'merged-pdf';

        try {
            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pdf->SetCreator('WebConvert');
            $pdf->SetTitle($baseName);

            $totalPages = 0;

            foreach ($files as $file) {
                $pageCount = $pdf->setSourceFile($file->getRealPath());

                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $templateId = $pdf->importPage($pageNo);
                    $size = $pdf->getTemplateSize($templateId);

                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($templateId);
                    $totalPages++;
                }
            }

            $bytes = $pdf->Output('S');

            return [
                'bytes' => $bytes,
                'filename' => $baseName.'.pdf',
                'page_count' => $totalPages,
                'file_count' => count($files),
                'original_size' => $originalTotal,
                'output_size' => strlen($bytes),
            ];
        } catch (CrossReferenceException) {
            // PDF 1.5+ compressed cross-reference / object streams -> fallback otomatis ke pdf-lib!
            $fallback = $this->nodePdfFallback->merge($files, $baseName);

            return [
                'bytes' => $fallback['bytes'],
                'filename' => $baseName.'.pdf',
                'page_count' => $fallback['page_count'],
                'file_count' => $fallback['file_count'],
                'original_size' => $originalTotal,
                'output_size' => strlen($fallback['bytes']),
            ];
        } catch (PdfParserException $e) {
            Log::warning('PDF merge parser error', ['error' => $e->getMessage()]);
            throw new ConversionException(
                'File PDF tidak dapat diproses. Pastikan dokumen valid dan tidak terkunci password.',
                0,
                $e
            );
        } catch (ConversionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('PDF merge unexpected error', ['error' => $e->getMessage()]);
            throw new ConversionException('Gagal menggabungkan file PDF. Pastikan semua berkas valid.', 0, $e);
        }
    }

    private function hasPdfSignature(string $path): bool
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 1024);
        fclose($handle);

        return is_string($header) && str_contains($header, '%PDF-');
    }
}
