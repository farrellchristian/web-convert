<?php

namespace App\Console\Commands;

use App\Support\ToolCatalog;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ExportStaticSite extends Command
{
    protected $signature = 'app:export-static {--output=dist : Direktori output relatif terhadap root proyek}';

    protected $description = 'Mengekspor seluruh halaman WebConvert Studio menjadi situs statis 100% client-side siap deploy (Cloudflare Pages / GitHub Pages).';

    private const PLACEHOLDER_HOST = '__STATIC_ROOT__';

    public function handle(Kernel $kernel, Filesystem $files): int
    {
        $outputOption = trim((string) $this->option('output'), "/\\ \t\n\r");
        if ($outputOption === '' || str_contains($outputOption, '..')) {
            $this->error('Direktori output tidak valid.');

            return self::FAILURE;
        }

        $outDir = base_path($outputOption);
        $origUrl = config('app.url');
        $origStatic = config('app.static_export', false);
        $origRequest = app()->bound('request') ? app('request') : null;

        try {
            // Bersihkan & buat ulang folder output
            if ($files->isDirectory($outDir)) {
                $files->deleteDirectory($outDir);
            }
            $files->makeDirectory($outDir, 0755, true);

            config([
                'app.static_export' => true,
                'app.url' => 'https://'.self::PLACEHOLDER_HOST,
            ]);
            URL::forceRootUrl('https://'.self::PLACEHOLDER_HOST);
            URL::forceScheme('https');

            // 1. Render halaman beranda
            $homeHtml = $this->renderPath($kernel, '/');
            $files->put($outDir.DIRECTORY_SEPARATOR.'index.html', $homeHtml);

            // 2. Render seluruh 19 halaman instrumen
            $tools = ToolCatalog::all();
            foreach (array_keys($tools) as $slug) {
                $html = $this->renderPath($kernel, '/tools/'.$slug);
                $toolDir = $outDir.DIRECTORY_SEPARATOR.'tools'.DIRECTORY_SEPARATOR.$slug;
                $files->makeDirectory($toolDir, 0755, true);
                $files->put($toolDir.DIRECTORY_SEPARATOR.'index.html', $html);
            }

            // 3. Buat halaman 404.html kustom tanpa branding framework
            $files->put($outDir.DIRECTORY_SEPARATOR.'404.html', $this->buildNotFoundHtml());

            // 4. Salin aset publik statis (tanpa index.php & .htaccess)
            foreach (['css', 'js', 'icons', 'vendor'] as $assetDir) {
                $src = public_path($assetDir);
                if ($files->isDirectory($src)) {
                    $files->copyDirectory($src, $outDir.DIRECTORY_SEPARATOR.$assetDir);
                }
            }

            foreach (['manifest.webmanifest', 'sw.js', 'robots.txt', 'favicon.ico'] as $assetFile) {
                $src = public_path($assetFile);
                if ($files->isFile($src)) {
                    $files->copy($src, $outDir.DIRECTORY_SEPARATOR.$assetFile);
                }
            }

            // 5. Tulis file _headers untuk Cloudflare Pages (strict security headers & cache)
            $files->put($outDir.DIRECTORY_SEPARATOR.'_headers', $this->buildCloudflareHeaders());

            $pageCount = count($tools) + 1;
            $this->info("Ekspor situs statis selesai: {$pageCount} halaman + aset + _headers ditulis ke {$outputOption}/");

            return self::SUCCESS;
        } finally {
            config([
                'app.static_export' => $origStatic,
                'app.url' => $origUrl,
            ]);
            URL::forceRootUrl(null);
            URL::forceScheme(null);

            if ($origRequest !== null) {
                app()->instance('request', $origRequest);
            }
        }
    }

    private function renderPath(Kernel $kernel, string $uri): string
    {
        $request = Request::create($uri, 'GET', [], [], [], [
            'HTTPS' => 'on',
            'HTTP_HOST' => self::PLACEHOLDER_HOST,
            'SERVER_PORT' => 443,
        ]);

        $response = $kernel->handle($request);
        $status = $response->getStatusCode();
        $content = (string) $response->getContent();
        $kernel->terminate($request, $response);

        if ($status !== 200) {
            throw new \RuntimeException("Gagal merender {$uri} (HTTP {$status}).");
        }

        return $this->normalizeStaticHtml($content);
    }

    private function normalizeStaticHtml(string $html): string
    {
        $host = self::PLACEHOLDER_HOST;

        // Ubah seluruh URL absolut hasil asset()/route()/@json() menjadi root-relative bersih
        $html = str_replace(
            [
                'https:\\/\\/'.$host.'\\/',
                'https:\\/\\/'.$host,
                'http:\\/\\/'.$host.'\\/',
                'http:\\/\\/'.$host,
                'https://'.$host.'/',
                'https://'.$host.'"',
                'https://'.$host."'",
                'http://'.$host.'/',
                'http://'.$host.'"',
                'http://'.$host."'",
            ],
            [
                '\\/',
                '\\/',
                '\\/',
                '\\/',
                '/',
                '/"',
                "/'",
                '/',
                '/"',
                "/'",
            ],
            $html
        );

        // Kosongkan meta CSRF token & hapus hidden _token form yang tidak dipakai pada situs statis
        $html = (string) preg_replace(
            '/<meta name="csrf-token" content="[^"]*">/',
            '<meta name="csrf-token" content="">',
            $html
        );
        $html = (string) preg_replace(
            '/<input type="hidden" name="_token" value="[^"]*"[^>]*>\s*/',
            '',
            $html
        );

        return $html;
    }

    private function buildCloudflareHeaders(): string
    {
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'wasm-unsafe-eval'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob:",
            "worker-src 'self' blob:",
            "connect-src 'self' blob: data:",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        return <<<HEADERS
/*
  X-Content-Type-Options: nosniff
  X-Frame-Options: DENY
  Referrer-Policy: strict-origin-when-cross-origin
  Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()
  Cross-Origin-Opener-Policy: same-origin
  Strict-Transport-Security: max-age=31536000; includeSubDomains
  Content-Security-Policy: {$csp}

/sw.js
  Cache-Control: no-cache

/manifest.webmanifest
  Content-Type: application/manifest+json

/vendor/*
  Cache-Control: public, max-age=31536000, immutable

/icons/*
  Cache-Control: public, max-age=31536000, immutable
HEADERS;
    }

    private function buildNotFoundHtml(): string
    {
        return <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan · WEBCONVERT</title>
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <script src="/js/theme-init.js"></script>
    <link rel="stylesheet" href="/css/converter.css">
</head>
<body>
    <main class="main-stage" style="min-height:100vh;display:grid;place-items:center;padding:32px;">
        <div style="max-width:460px;text-align:center;">
            <span class="chapter-num">[ 404 ]</span>
            <h1 class="tool-title" style="margin:12px 0 10px;">Halaman tidak ditemukan.</h1>
            <p class="tool-desc" style="margin:0 0 24px;">Alamat yang kamu buka tidak tersedia atau sudah dipindahkan.</p>
            <a href="/" class="btn-trigger" style="display:inline-flex;text-decoration:none;">
                <span>Kembali ke Semua Instrumen</span>
                <span class="btn-trigger-arrow" aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </main>
</body>
</html>
HTML;
    }
}
