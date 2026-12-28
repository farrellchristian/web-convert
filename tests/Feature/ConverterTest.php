<?php

namespace Tests\Feature;

use App\Support\ToolCatalog;
use FPDF;
use Illuminate\Http\UploadedFile;
use setasign\Fpdi\Fpdi;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use ZipArchive;

class ConverterTest extends TestCase
{
    private function makePngUploadedFile(string $name, int $width = 200, int $height = 100, bool $transparent = false): UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);

        if ($transparent) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $bg = imagecolorallocatealpha($img, 0, 0, 0, 127);
            imagefilledrectangle($img, 0, 0, $width, $height, $bg);
            $dot = imagecolorallocatealpha($img, 30, 144, 255, 0);
            imagefilledrectangle($img, 40, 20, $width - 40, $height - 20, $dot);
        } else {
            $bg = imagecolorallocate($img, 79, 70, 229);
            imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        }

        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_'.bin2hex(random_bytes(6)).'.png';
        imagepng($img, $tmp);

        return new UploadedFile($tmp, $name, 'image/png', null, true);
    }

    private function makeWebpUploadedFile(string $name, int $width = 160, int $height = 120): UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 16, 185, 129);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_'.bin2hex(random_bytes(6)).'.webp';
        imagewebp($img, $tmp, 85);

        return new UploadedFile($tmp, $name, 'image/webp', null, true);
    }

    private function makePdfUploadedFile(string $name, int $pages): UploadedFile
    {
        $pdf = new FPDF();
        for ($i = 1; $i <= $pages; $i++) {
            $pdf->AddPage($i % 2 === 0 ? 'L' : 'P', 'A4');
            $pdf->SetFont('Helvetica', 'B', 16);
            $pdf->Cell(0, 10, "File {$name} - Halaman {$i}", 0, 1);
        }

        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($tmp, $pdf->Output('S'));

        return new UploadedFile($tmp, $name, 'application/pdf', null, true);
    }

    /**
     * Membuat PDF 1.5+ asli dengan compressed Object Streams (/ObjStm & /XRef)
     * — tipe PDF yang sebelumnya gagal di parser gratis FPDI.
     */
    private function makeCompressedPdf15UploadedFile(string $name, int $pages): UploadedFile
    {
        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_pdf15_'.bin2hex(random_bytes(6)).'.pdf';
        $node = is_file('C:\\Node Js\\node.exe') ? 'C:\\Node Js\\node.exe' : 'node';
        $code = <<<'JS'
import fs from 'node:fs';
import { PDFDocument } from 'pdf-lib';
const [outPath, count] = process.argv.slice(1);
const doc = await PDFDocument.create();
for (let i = 0; i < Number(count); i++) doc.addPage([595, 842]);
const bytes = await doc.save({ useObjectStreams: true });
fs.writeFileSync(outPath, bytes);
JS;

        $process = new Process([$node, '--input-type=module', '-e', $code, $tmp, (string) $pages], base_path());
        $process->mustRun();

        return new UploadedFile($tmp, $name, 'application/pdf', null, true);
    }

    public function test_hub_homepage_renders_all_tools(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Studio konversi');
        foreach (ToolCatalog::all() as $tool) {
            $response->assertSee($tool['name']);
        }
    }

    public function test_every_tool_page_renders_and_unknown_slug_returns_404(): void
    {
        foreach (ToolCatalog::all() as $slug => $tool) {
            $response = $this->get('/tools/'.$slug);
            $response->assertOk();
            $response->assertSee($tool['name']);
            $response->assertSee($tool['action_label']);
        }

        $this->get('/tools/non-existent-tool')->assertNotFound();
    }

    public function test_local_pdf_vendor_bundles_exist(): void
    {
        $this->assertFileExists(public_path('vendor/pdf-lib.min.js'));
        $this->assertFileExists(public_path('vendor/jszip.min.js'));
        $this->assertFileExists(public_path('vendor/pdfjs/pdf.min.js'));
        $this->assertFileExists(public_path('vendor/pdfjs/pdf.worker.min.js'));
    }

    public function test_pwa_manifest_icons_and_command_palette_are_present(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon.svg'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('standalone', $manifest['display'] ?? null);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('manifest.webmanifest');
        $response->assertSee('id="cmd-palette"', false);
        $response->assertSee('id="wc-tool-index"', false);
    }

    public function test_single_image_converts_to_webp_with_proportional_resize(): void
    {
        $file = $this->makePngUploadedFile('banner.png', 400, 200);

        $response = $this->post('/convert/image', [
            'files' => [$file],
            'format' => 'webp',
            'quality' => 80,
            'max_width' => 200,
            'keep_aspect_ratio' => 1,
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/webp');
        $response->assertHeader('X-Output-Filename', 'banner.webp');
        $response->assertHeader('X-Converted-Count', '1');

        $decoded = imagecreatefromstring($response->getContent());
        $this->assertNotFalse($decoded);
        $this->assertSame(200, imagesx($decoded));
        $this->assertSame(100, imagesy($decoded));
    }

    public function test_image_resize_without_aspect_ratio_uses_exact_dimensions(): void
    {
        $file = $this->makePngUploadedFile('stretch.png', 400, 200);

        $response = $this->post('/convert/image', [
            'files' => [$file],
            'format' => 'png',
            'max_width' => 150,
            'max_height' => 150,
            'keep_aspect_ratio' => 0,
        ]);

        $response->assertOk();
        $decoded = imagecreatefromstring($response->getContent());
        $this->assertNotFalse($decoded);
        $this->assertSame(150, imagesx($decoded));
        $this->assertSame(150, imagesy($decoded));
    }

    public function test_image_rotate_flip_and_normalized_crop_work_accurately(): void
    {
        // Buat gambar 200x100 dengan separuh kiri MERAH dan separuh kanan BIRU
        $img = imagecreatetruecolor(200, 100);
        $red = imagecolorallocate($img, 240, 20, 20);
        $blue = imagecolorallocate($img, 20, 40, 240);
        imagefilledrectangle($img, 0, 0, 99, 99, $red);
        imagefilledrectangle($img, 100, 0, 199, 99, $blue);
        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_quad_'.bin2hex(random_bytes(6)).'.png';
        imagepng($img, $tmp);

        // 1. Uji Rotate 90° CW -> 200x100 menjadi 100x200; kiri merah berpindah ke ATAS
        $rotFile = new UploadedFile($tmp, 'quad.png', 'image/png', null, true);
        $rotResp = $this->post('/convert/image', [
            'files' => [$rotFile],
            'format' => 'png',
            'rotate' => 90,
        ]);

        $rotResp->assertOk();
        $rotResp->assertHeader('X-Output-Width', '100');
        $rotResp->assertHeader('X-Output-Height', '200');
        $rotImg = imagecreatefromstring($rotResp->getContent());
        $this->assertNotFalse($rotImg);
        $topRgb = imagecolorat($rotImg, 50, 20);
        $this->assertGreaterThan(200, ($topRgb >> 16) & 0xFF); // Merah di atas

        // 2. Uji Flip H + Crop separuh kanan (yang setelah flip berisi MERAH)
        $cropFile = new UploadedFile($tmp, 'quad.png', 'image/png', null, true);
        $cropResp = $this->post('/convert/image', [
            'files' => [$cropFile],
            'format' => 'png',
            'flip_h' => 1,
            'crop_x' => 0.5,
            'crop_y' => 0.0,
            'crop_w' => 0.5,
            'crop_h' => 1.0,
        ]);

        $cropResp->assertOk();
        $cropResp->assertHeader('X-Output-Width', '100');
        $cropResp->assertHeader('X-Output-Height', '100');
        $cropImg = imagecreatefromstring($cropResp->getContent());
        $this->assertNotFalse($cropImg);
        $centerRgb = imagecolorat($cropImg, 50, 50);
        $this->assertGreaterThan(200, ($centerRgb >> 16) & 0xFF); // Merah (karena di-flip dulu lalu di-crop kanan)
    }

    public function test_transparent_png_to_jpg_uses_selected_background_color(): void
    {
        $file = $this->makePngUploadedFile('logo.png', 120, 120, transparent: true);

        $response = $this->post('/convert/image', [
            'files' => [$file],
            'format' => 'jpg',
            'quality' => 95,
            'bg_color' => '#FF0000',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');

        $decoded = imagecreatefromstring($response->getContent());
        $this->assertNotFalse($decoded);

        $rgb = imagecolorat($decoded, 2, 2);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        $this->assertGreaterThan(230, $r);
        $this->assertLessThan(25, $g);
        $this->assertLessThan(25, $b);
    }

    public function test_multiple_images_convert_into_deduplicated_zip_archive(): void
    {
        $file1 = $this->makePngUploadedFile('photo.png', 100, 100);
        $file2 = $this->makeWebpUploadedFile('photo.webp', 120, 80);

        $response = $this->post('/convert/image', [
            'files' => [$file1, $file2],
            'format' => 'jpg',
            'quality' => 85,
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
        $response->assertHeader('X-Converted-Count', '2');

        $tmpZip = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_'.bin2hex(random_bytes(6)).'.zip';
        file_put_contents($tmpZip, $response->getContent());

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpZip) === true);
            $this->assertSame(2, $zip->numFiles);
            $this->assertNotFalse($zip->locateName('photo.jpg'));
            $this->assertNotFalse($zip->locateName('photo-2.jpg'));
            $zip->close();
        } finally {
            @unlink($tmpZip);
        }
    }

    public function test_images_to_pdf_combines_png_and_webp_into_valid_multipage_pdf(): void
    {
        $file1 = $this->makePngUploadedFile('halaman-1.png', 300, 200, transparent: true);
        $file2 = $this->makeWebpUploadedFile('halaman-2.webp', 200, 300);

        $response = $this->post('/convert/image-to-pdf', [
            'files' => [$file1, $file2],
            'page_size' => 'a4',
            'orientation' => 'auto',
            'margin' => 'small',
            'quality' => 85,
            'output_name' => 'album-liburan',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Output-Filename', 'album-liburan.pdf');
        $response->assertHeader('X-Page-Count', '2');

        $tmpPdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_img2pdf_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($tmpPdf, $response->getContent());

        try {
            $parser = new Fpdi();
            $this->assertSame(2, $parser->setSourceFile($tmpPdf));
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_merge_pdfs_combines_multiple_files_in_order(): void
    {
        $pdf1 = $this->makePdfUploadedFile('dokumen-a.pdf', 2);
        $pdf2 = $this->makePdfUploadedFile('dokumen-b.pdf', 3);

        $response = $this->post('/convert/merge-pdf', [
            'files' => [$pdf1, $pdf2],
            'output_name' => 'gabungan-laporan',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Output-Filename', 'gabungan-laporan.pdf');
        $response->assertHeader('X-Page-Count', '5');
        $response->assertHeader('X-Converted-Count', '2');

        $tmpPdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_merged_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($tmpPdf, $response->getContent());

        try {
            $parser = new Fpdi();
            $this->assertSame(5, $parser->setSourceFile($tmpPdf));
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_split_pdf_extracts_selected_page_ranges(): void
    {
        $pdf = $this->makePdfUploadedFile('buku.pdf', 5);

        $response = $this->post('/convert/split-pdf', [
            'files' => [$pdf],
            'mode' => 'extract',
            'ranges' => '1-2, 4',
            'output_name' => 'bab-pilihan',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Output-Filename', 'bab-pilihan.pdf');
        $response->assertHeader('X-Page-Count', '3');
        $response->assertHeader('X-Total-Pages', '5');

        $tmpPdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_split_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($tmpPdf, $response->getContent());

        try {
            $parser = new Fpdi();
            $this->assertSame(3, $parser->setSourceFile($tmpPdf));
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_split_pdf_burst_mode_creates_zip_of_individual_pages(): void
    {
        $pdf = $this->makePdfUploadedFile('slides.pdf', 3);

        $response = $this->post('/convert/split-pdf', [
            'files' => [$pdf],
            'mode' => 'burst',
            'output_name' => 'slide-pisah',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
        $response->assertHeader('X-Page-Count', '3');

        $tmpZip = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_burst_'.bin2hex(random_bytes(6)).'.zip';
        file_put_contents($tmpZip, $response->getContent());

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmpZip) === true);
            $this->assertSame(3, $zip->numFiles);
            $this->assertNotFalse($zip->locateName('slide-pisah-halaman-01.pdf'));
            $this->assertNotFalse($zip->locateName('slide-pisah-halaman-03.pdf'));
            $zip->close();
        } finally {
            @unlink($tmpZip);
        }
    }

    public function test_split_pdf_rejects_out_of_range_pages(): void
    {
        $pdf = $this->makePdfUploadedFile('kecil.pdf', 2);

        $response = $this->postJson('/convert/split-pdf', [
            'files' => [$pdf],
            'mode' => 'extract',
            'ranges' => '1-5',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message']);
    }

    public function test_rotate_pdf_rotates_selected_pages_only(): void
    {
        $pdf = $this->makePdfUploadedFile('scan.pdf', 3);

        $response = $this->post('/convert/rotate-pdf', [
            'files' => [$pdf],
            'angle' => 90,
            'ranges' => '1, 3',
            'output_name' => 'scan-rapi',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Output-Filename', 'scan-rapi.pdf');
        $response->assertHeader('X-Page-Count', '3');
        $response->assertHeader('X-Rotated-Count', '2');

        $tmpPdf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'assert_rotate_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($tmpPdf, $response->getContent());

        try {
            $parser = new Fpdi();
            $this->assertSame(3, $parser->setSourceFile($tmpPdf));
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function test_merge_pdf_requires_at_least_two_files(): void
    {
        $pdf1 = $this->makePdfUploadedFile('sendiri.pdf', 1);

        $response = $this->postJson('/convert/merge-pdf', [
            'files' => [$pdf1],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('files');
    }

    public function test_merge_pdf_rejects_corrupted_pdf_gracefully(): void
    {
        $valid = $this->makePdfUploadedFile('ok.pdf', 1);
        $fakeTmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fake_'.bin2hex(random_bytes(6)).'.pdf';
        file_put_contents($fakeTmp, "%PDF-1.4\nthis is corrupted pdf content");
        $corrupt = new UploadedFile($fakeTmp, 'rusak.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/convert/merge-pdf', [
            'files' => [$valid, $corrupt],
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message']);
    }

    public function test_merge_pdf_supports_pdf15_compressed_object_streams(): void
    {
        $pdf15 = $this->makeCompressedPdf15UploadedFile('sertifikat-akreditasi.pdf', 2);
        $pdf14 = $this->makePdfUploadedFile('lampiran.pdf', 1);

        $response = $this->post('/convert/merge-pdf', [
            'files' => [$pdf15, $pdf14],
            'output_name' => 'gabungan-sertifikat',
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Output-Filename', 'gabungan-sertifikat.pdf');
        $response->assertHeader('X-Page-Count', '3');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_split_and_rotate_support_pdf15_compressed_object_streams(): void
    {
        $pdf15 = $this->makeCompressedPdf15UploadedFile('dokumen-modern.pdf', 4);

        $splitResp = $this->post('/convert/split-pdf', [
            'files' => [$pdf15],
            'mode' => 'extract',
            'ranges' => '1-2, 4',
            'output_name' => 'ekstrak-modern',
        ]);

        $splitResp->assertOk();
        $splitResp->assertHeader('Content-Type', 'application/pdf');
        $splitResp->assertHeader('X-Page-Count', '3');
        $splitResp->assertHeader('X-Total-Pages', '4');

        $pdf15ForRotate = $this->makeCompressedPdf15UploadedFile('dokumen-miring.pdf', 3);
        $rotateResp = $this->post('/convert/rotate-pdf', [
            'files' => [$pdf15ForRotate],
            'angle' => 90,
            'ranges' => '2',
            'output_name' => 'putar-modern',
        ]);

        $rotateResp->assertOk();
        $rotateResp->assertHeader('Content-Type', 'application/pdf');
        $rotateResp->assertHeader('X-Page-Count', '3');
        $rotateResp->assertHeader('X-Rotated-Count', '1');
    }

    public function test_security_headers_are_applied_and_server_fingerprints_removed(): void
    {
        foreach (['/', '/tools/image-converter', '/tools/watermark-image'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
            $response->assertHeaderMissing('X-Powered-By');

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self' 'wasm-unsafe-eval'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);

            $perm = (string) $response->headers->get('Permissions-Policy');
            $this->assertStringContainsString('camera=()', $perm);
        }
    }

    public function test_pages_do_not_leak_framework_version_or_local_environment_details(): void
    {
        $forbiddenTokens = [
            'Laravel',
            'Laragon',
            'PHP 8',
            'FPDI',
            'upload_max_filesize',
            'post_max_size',
            'php.ini',
            'php artisan',
            '100% Lokal',
            'komputermu',
            '>L13<',
        ];

        $uris = array_merge(
            ['/'],
            array_map(fn (string $slug): string => '/tools/'.$slug, array_keys(ToolCatalog::all()))
        );

        foreach ($uris as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $html = (string) $response->getContent();

            foreach ($forbiddenTokens as $token) {
                $this->assertStringNotContainsStringIgnoringCase(
                    $token,
                    $html,
                    "Unexpected disclosure '{$token}' found on {$uri}"
                );
            }
        }

        // Default Laravel health endpoint (/up) tidak aktif agar tidak membeberkan branding framework
        $this->get('/up')->assertNotFound();

        // Script tema eksternal tersedia & view bawaan lama sudah dihapus
        $this->assertFileExists(public_path('js/theme-init.js'));
        $this->assertFileDoesNotExist(resource_path('views/converter.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
    }

    public function test_conversion_endpoints_enforce_rate_limiting_headers(): void
    {
        $file = $this->makePngUploadedFile('rate-check.png', 64, 64);

        $response = $this->post('/convert/image', [
            'files' => [$file],
            'format' => 'webp',
        ]);

        $response->assertOk();
        $response->assertHeader('X-RateLimit-Limit', '30');
        $this->assertNotNull($response->headers->get('X-RateLimit-Remaining'));
    }

    public function test_image_converter_blocks_decompression_pixel_bomb(): void
    {
        // Buat PNG valid 45 byte yang mengklaim dimensi 12000 x 12000 (144 MP) tanpa benar-benar mengalokasikan piksel
        $ihdrData = pack('NNCCCCC', 12000, 12000, 8, 2, 0, 0, 0);
        $pngBytes = "\x89PNG\r\n\x1a\n"
            .pack('N', strlen($ihdrData)).'IHDR'.$ihdrData.pack('N', crc32('IHDR'.$ihdrData))
            .pack('N', 0).'IEND'.pack('N', crc32('IEND'));

        $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bomb_'.bin2hex(random_bytes(6)).'.png';
        file_put_contents($tmp, $pngBytes);

        try {
            $bombFile = new UploadedFile($tmp, 'pixel-bomb.png', 'image/png', null, true);

            $response = $this->postJson('/convert/image', [
                'files' => [$bombFile],
                'format' => 'webp',
            ]);

            $response->assertStatus(422);
            $response->assertJsonStructure(['message']);
            $this->assertStringContainsString('terlalu besar', (string) $response->json('message'));
        } finally {
            @unlink($tmp);
        }
    }

    public function test_static_site_export_generates_all_pages_without_local_urls_or_server_leaks(): void
    {
        $relDir = 'storage/framework/testing/static-export-test';
        $absDir = base_path($relDir);

        try {
            $this->artisan('app:export-static', ['--output' => $relDir])
                ->assertSuccessful();

            $this->assertFileExists($absDir.'/index.html');
            $this->assertFileExists($absDir.'/404.html');
            $this->assertFileExists($absDir.'/_headers');
            $this->assertFileExists($absDir.'/manifest.webmanifest');
            $this->assertFileExists($absDir.'/sw.js');
            $this->assertFileExists($absDir.'/js/converter.js');
            $this->assertFileExists($absDir.'/js/theme-init.js');
            $this->assertFileExists($absDir.'/vendor/pdf-lib.min.js');
            $this->assertFileExists($absDir.'/vendor/jszip.min.js');
            $this->assertFileDoesNotExist($absDir.'/index.php');
            $this->assertFileDoesNotExist($absDir.'/.htaccess');

            $headersContent = (string) file_get_contents($absDir.'/_headers');
            $this->assertStringContainsString("script-src 'self' 'wasm-unsafe-eval'", $headersContent);
            $this->assertStringContainsString('X-Frame-Options: DENY', $headersContent);
            $this->assertStringContainsString('X-Content-Type-Options: nosniff', $headersContent);

            $homeHtml = (string) file_get_contents($absDir.'/index.html');
            $this->assertStringNotContainsString('__STATIC_ROOT__', $homeHtml);
            $this->assertStringNotContainsString('web-convert.test', $homeHtml);
            $this->assertStringNotContainsString('http://localhost', $homeHtml);
            $this->assertStringContainsString('href="/css/converter.css"', $homeHtml);
            $this->assertStringContainsString('href="/tools/image-converter"', $homeHtml);

            foreach (array_keys(ToolCatalog::all()) as $slug) {
                $toolFile = $absDir.'/tools/'.$slug.'/index.html';
                $this->assertFileExists($toolFile);
                $toolHtml = (string) file_get_contents($toolFile);
                $this->assertStringContainsString('data-static-mode="1"', $toolHtml);
                $this->assertStringNotContainsString('__STATIC_ROOT__', $toolHtml);
                $this->assertStringNotContainsString('web-convert.test', $toolHtml);
                $this->assertStringNotContainsStringIgnoringCase('Laragon', $toolHtml);
                $this->assertStringNotContainsStringIgnoringCase('Laravel', $toolHtml);
            }

            // Image Converter static page memakai JSZip & 4 format browser (JPG, PNG, WebP, BMP)
            $imgHtml = (string) file_get_contents($absDir.'/tools/image-converter/index.html');
            $this->assertStringContainsString('/vendor/jszip.min.js', $imgHtml);
            $this->assertStringContainsString('value="webp"', $imgHtml);
            $this->assertStringContainsString('value="bmp"', $imgHtml);
            $this->assertStringNotContainsString('value="avif"', $imgHtml);

            // Images ke PDF static page memuat pdf-lib untuk pemrosesan penuh di browser
            $img2PdfHtml = (string) file_get_contents($absDir.'/tools/images-to-pdf/index.html');
            $this->assertStringContainsString('/vendor/pdf-lib.min.js', $img2PdfHtml);
        } finally {
            app(\Illuminate\Filesystem\Filesystem::class)->deleteDirectory($absDir);
        }
    }
}
