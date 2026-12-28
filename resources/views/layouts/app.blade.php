<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WEBCONVERT — Studio Konversi Gambar & PDF Gratis')</title>
    <meta name="theme-color" content="#111113">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="{{ asset('js/theme-init.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/converter.css') }}">
</head>
<body>
    <div class="paper-grain" aria-hidden="true"></div>

    <header class="topbar">
        <div class="frame topbar-inner">
            <a href="{{ route('home') }}" class="brand" aria-label="WEBCONVERT Beranda">
                <span class="brand-glyph" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="2" y="2" width="20" height="20" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M2 12H22M12 2V22" stroke="currentColor" stroke-width="1.2" opacity="0.28"/>
                        <rect x="12" y="2" width="10" height="10" fill="var(--accent)"/>
                    </svg>
                </span>
                <span class="brand-wordmark">WEBCONVERT</span>
            </a>

            <nav class="nav-menu" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" class="nav-item {{ request()->routeIs('home') ? 'is-active' : '' }}">
                    <span class="nav-idx">00</span> Indeks Tools
                </a>
                <a href="{{ route('tools.show', 'image-converter') }}" class="nav-item {{ request()->is('tools/image-converter', 'tools/png-to-jpg', 'tools/jpg-to-png', 'tools/image-to-webp', 'tools/compress-resize', 'tools/crop-image', 'tools/watermark-image') ? 'is-active' : '' }}">
                    <span class="nav-idx">01</span> Imaging
                </a>
                <a href="{{ route('tools.show', 'pdf-to-image') }}" class="nav-item {{ request()->is('tools/pdf-to-image', 'tools/pdf-to-text', 'tools/images-to-pdf', 'tools/jpg-to-pdf', 'tools/png-to-pdf') ? 'is-active' : '' }}">
                    <span class="nav-idx">02</span> Konversi PDF
                </a>
                <a href="{{ route('tools.show', 'compress-pdf') }}" class="nav-item {{ request()->is('tools/compress-pdf', 'tools/organize-pdf', 'tools/merge-pdf', 'tools/split-pdf', 'tools/rotate-pdf', 'tools/watermark-pdf', 'tools/sign-pdf') ? 'is-active' : '' }}">
                    <span class="nav-idx">03</span> Dokumen
                </a>
            </nav>

            <div class="topbar-meta">
                <button type="button" class="cmd-trigger" id="open-cmd-palette" aria-label="Buka pencarian cepat (Ctrl+K)" title="Lompat cepat antar tool (Ctrl+K)">
                    <svg class="cmd-trigger-icon" viewBox="0 0 16 16" fill="none" width="13" height="13" aria-hidden="true">
                        <circle cx="7" cy="7" r="4.8" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M10.7 10.7L14 14" stroke="currentColor" stroke-width="1.6" stroke-linecap="square"/>
                    </svg>
                    <span class="cmd-trigger-slash">/</span>
                    <span class="cmd-trigger-label">CARI</span>
                    <kbd>Ctrl K</kbd>
                </button>
                <button type="button" class="install-btn" id="pwa-install-btn" hidden>INSTALL<span class="install-app-suffix"> APP</span></button>
                <span class="status-chip" title="Privasi terjaga — berkas tidak disimpan permanen">
                    <span class="status-led" aria-hidden="true"></span>
                    <span>PRIVASI AMAN</span>
                </span>
                <button type="button" class="mode-switch" id="theme-toggle" aria-label="Ganti tema terang atau ruang gelap" title="Paper / Darkroom">
                    <span class="mode-label-light">DARKROOM</span>
                    <span class="mode-label-dark">PAPER</span>
                </button>
            </div>
        </div>
    </header>

    <main class="main-stage">
        @yield('content')
    </main>

    <footer class="colophon">
        <div class="frame colophon-grid">
            <div class="colophon-lead">
                <div class="colophon-mark">WEBCONVERT STUDIO</div>
                <p>Instrumen web untuk konversi gambar &amp; penyusunan dokumen PDF. Gratis tanpa akun, tanpa watermark, dan berkas tidak pernah disimpan permanen.</p>
            </div>

            <div class="colophon-specs">
                <div class="spec-row"><span>PRIVASI</span><strong>Berkas Tidak Disimpan</strong></div>
                <div class="spec-row"><span>AKSES</span><strong>100% Gratis · Tanpa Akun</strong></div>
                <div class="spec-row"><span>DUKUNGAN</span><strong>Gambar &amp; PDF 1.0 &ndash; 2.0</strong></div>
            </div>

            <div class="colophon-links">
                <a href="{{ route('tools.show', 'image-converter') }}">Image Converter ↗</a>
                <a href="{{ route('tools.show', 'pdf-to-image') }}">PDF ke Gambar ↗</a>
                <a href="{{ route('tools.show', 'compress-pdf') }}">Compress PDF ↗</a>
                <a href="{{ route('tools.show', 'sign-pdf') }}">Tanda Tangan PDF ↗</a>
                <a href="{{ route('tools.show', 'watermark-pdf') }}">Watermark PDF ↗</a>
            </div>
        </div>
    </footer>

    @php
        $paletteCategories = \App\Support\ToolCatalog::categories();
        $paletteTools = [];
        $idxCounter = 0;
        foreach (\App\Support\ToolCatalog::all() as $tSlug => $tInfo) {
            $idxCounter++;
            $paletteTools[] = [
                'num' => str_pad((string) $idxCounter, 2, '0', STR_PAD_LEFT),
                'slug' => $tSlug,
                'name' => $tInfo['name'],
                'desc' => $tInfo['short_desc'],
                'category' => $paletteCategories[$tInfo['category']]['title'] ?? '',
                'url' => route('tools.show', $tSlug),
            ];
        }
    @endphp

    <div class="cmd-modal" id="cmd-palette" role="dialog" aria-modal="true" aria-label="Command Palette" hidden>
        <div class="cmd-backdrop" data-cmd-close></div>
        <div class="cmd-dialog">
            <div class="cmd-head">
                <span class="cmd-prompt" aria-hidden="true">&gt;</span>
                <input type="search" id="cmd-palette-input" class="cmd-dialog-input" placeholder="Ketik nama tool... (mis. Compress, Watermark, Crop, WebP, Merge)" autocomplete="off">
                <button type="button" class="cmd-esc" data-cmd-close>ESC</button>
            </div>
            <ul class="cmd-list" id="cmd-palette-list" role="listbox"></ul>
            <div class="cmd-foot">
                <span><kbd>&uarr;</kbd> <kbd>&darr;</kbd> pilih</span>
                <span><kbd>Enter</kbd> buka</span>
                <span><kbd>Esc</kbd> tutup</span>
            </div>
        </div>
    </div>

    <script type="application/json" id="wc-tool-index">@json($paletteTools)</script>

    @stack('scripts')
    <script src="{{ asset('js/converter.js') }}"></script>
</body>
</html>
