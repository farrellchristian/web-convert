<?php

namespace App\Services;

use App\Exceptions\ConversionException;
use FPDF;
use Illuminate\Http\UploadedFile;

class ImageToPdfService
{
    /** @var array<string, array{0: float, 1: float}> Ukuran halaman dalam milimeter [lebar, tinggi] portrait */
    private const PAGE_SIZES = [
        'a4' => [210.0, 297.0],
        'letter' => [215.9, 279.4],
        'legal' => [215.9, 355.6],
        'f4' => [215.0, 330.0],
    ];

    /** @var array<string, float> Margin dalam milimeter */
    private const MARGINS = [
        'none' => 0.0,
        'small' => 8.0,
        'normal' => 15.0,
    ];

    public function __construct(
        private readonly ImageConverterService $imageService
    ) {
    }

    /**
     * Menggabungkan satu atau beberapa gambar menjadi satu file PDF.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{bytes: string, filename: string, page_count: int, original_size: int, output_size: int}
     */
    public function convert(
        array $files,
        string $pageSize = 'a4',
        string $orientation = 'auto',
        string $marginMode = 'small',
        int $quality = 88,
        ?string $outputName = null
    ): array {
        if ($files === []) {
            throw new ConversionException('Minimal unggah 1 file gambar untuk dibuat PDF.');
        }

        $pageSize = strtolower($pageSize);
        $orientation = strtolower($orientation);
        $margin = self::MARGINS[$marginMode] ?? self::MARGINS['small'];
        $quality = max(60, min(100, $quality));

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetCreator('WebConvert');
        $pdf->SetTitle($outputName ?: 'Images to PDF');

        $tempFiles = [];
        $originalTotal = 0;

        try {
            foreach ($files as $file) {
                $originalTotal += (int) $file->getSize();
                $realPath = $file->getRealPath();

                if ($realPath === false) {
                    throw new ConversionException("File '{$file->getClientOriginalName()}' gagal dibaca.");
                }

                // Normalisasi semua format (PNG, WebP, AVIF, BMP, GIF, progressive JPG) ke baseline JPEG via GD
                // agar FPDF dapat menyematkan semua gambar dengan aman tanpa error format.
                $gdImage = $this->imageService->loadGdImage($realPath, $file->getClientOriginalName());
                $flatImage = $this->imageService->flattenBackground($gdImage, '#FFFFFF');
                imageinterlace($flatImage, false);

                $imgW = imagesx($flatImage);
                $imgH = imagesy($flatImage);

                $tempJpg = sys_get_temp_dir().DIRECTORY_SEPARATOR.'wc_pdf_img_'.bin2hex(random_bytes(8)).'.jpg';
                $tempFiles[] = $tempJpg;

                if (! imagejpeg($flatImage, $tempJpg, $quality)) {
                    throw new ConversionException("Gagal memproses gambar '{$file->getClientOriginalName()}' untuk PDF.");
                }

                if ($pageSize === 'fit') {
                    [$drawW, $drawH] = $this->calculateFitDimensionsMm($imgW, $imgH);
                    $pageW = $drawW + ($margin * 2);
                    $pageH = $drawH + ($margin * 2);
                    $pageOrientation = $pageW > $pageH ? 'L' : 'P';

                    $pdf->AddPage($pageOrientation, [$pageW, $pageH]);
                    $pdf->Image($tempJpg, $margin, $margin, $drawW, $drawH, 'JPG');
                } else {
                    [$shortSide, $longSide] = self::PAGE_SIZES[$pageSize] ?? self::PAGE_SIZES['a4'];

                    $pageOrientation = match ($orientation) {
                        'p', 'portrait' => 'P',
                        'l', 'landscape' => 'L',
                        default => $imgW > $imgH ? 'L' : 'P',
                    };

                    $pageW = $pageOrientation === 'L' ? $longSide : $shortSide;
                    $pageH = $pageOrientation === 'L' ? $shortSide : $longSide;

                    $availW = max(10.0, $pageW - ($margin * 2));
                    $availH = max(10.0, $pageH - ($margin * 2));

                    $scale = min($availW / $imgW, $availH / $imgH);
                    $drawW = $imgW * $scale;
                    $drawH = $imgH * $scale;

                    $x = ($pageW - $drawW) / 2;
                    $y = ($pageH - $drawH) / 2;

                    $pdf->AddPage($pageOrientation, [$pageW, $pageH]);
                    $pdf->Image($tempJpg, $x, $y, $drawW, $drawH, 'JPG');
                }
            }

            $bytes = $pdf->Output('S');
            $baseName = $outputName !== null && trim($outputName) !== ''
                ? $this->imageService->sanitizeBaseName($outputName, 'images-to-pdf')
                : 'images-to-pdf';

            return [
                'bytes' => $bytes,
                'filename' => $baseName.'.pdf',
                'page_count' => count($files),
                'original_size' => $originalTotal,
                'output_size' => strlen($bytes),
            ];
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Menghitung ukuran halaman (mm) yang proporsional dengan gambar pada mode "Fit".
     *
     * @return array{0: float, 1: float}
     */
    private function calculateFitDimensionsMm(int $imgW, int $imgH): array
    {
        // Konversi 96 DPI -> mm, lalu skala agar tidak terlalu besar atau terlalu kecil di PDF viewer
        $wMm = $imgW * 25.4 / 96.0;
        $hMm = $imgH * 25.4 / 96.0;

        $maxSide = 297.0;
        $minSide = 30.0;

        if (max($wMm, $hMm) > $maxSide) {
            $factor = $maxSide / max($wMm, $hMm);
            $wMm *= $factor;
            $hMm *= $factor;
        } elseif (max($wMm, $hMm) < $minSide) {
            $factor = $minSide / max($wMm, $hMm);
            $wMm *= $factor;
            $hMm *= $factor;
        }

        return [$wMm, $hMm];
    }
}
