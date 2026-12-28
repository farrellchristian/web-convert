@extends('layouts.app')

@section('title', $tool['name'].' — WEBCONVERT')

@php
    $engine = $tool['engine'];
    $defaults = $tool['defaults'] ?? [];
    $staticMode = (bool) ($staticMode ?? false);
    $actionUrl = $staticMode ? '#' : match ($engine) {
        'image' => route('convert.image'),
        'image-to-pdf' => route('convert.image-to-pdf'),
        'merge-pdf' => route('convert.merge-pdf'),
        'split-pdf' => route('convert.split-pdf'),
        'rotate-pdf' => route('convert.rotate-pdf'),
        default => route('home'),
    };
    $isMultiple = in_array($engine, ['image', 'watermark-image', 'image-to-pdf', 'merge-pdf'], true);
    $minFiles = $engine === 'merge-pdf' ? 2 : 1;
    $maxFiles = match ($engine) {
        'image', 'watermark-image' => 20,
        'image-to-pdf' => 30,
        'merge-pdf' => 20,
        default => 1,
    };
    $reorderable = in_array($engine, ['image-to-pdf', 'merge-pdf'], true);
    $fileKind = in_array($engine, ['image', 'watermark-image', 'image-to-pdf'], true) ? 'image' : 'pdf';
    $hasVisualPages = in_array($engine, ['pdf-to-image', 'pdf-to-text', 'organize-pdf', 'split-pdf', 'rotate-pdf', 'compress-pdf', 'watermark-pdf'], true);
    $hasSignStudio = $engine === 'sign-pdf';
    $hasImageStudio = $engine === 'image';
    $hasWmImageStudio = $engine === 'watermark-image';
    $defaultStudioMode = $defaults['studio_mode'] ?? 'compare';
    $needsPdfLib = in_array($engine, ['image-to-pdf', 'compress-pdf', 'organize-pdf', 'merge-pdf', 'split-pdf', 'rotate-pdf', 'watermark-pdf', 'sign-pdf'], true);
    $needsJsZip = in_array($engine, ['image', 'split-pdf', 'pdf-to-image', 'watermark-image'], true);

    $allSlugs = array_keys(\App\Support\ToolCatalog::all());
    $toolPos = array_search($tool['slug'], $allSlugs, true);
    $toolCode = str_pad((string) ($toolPos !== false ? $toolPos + 1 : 1), 2, '0', STR_PAD_LEFT);
@endphp

@section('content')
    <section class="tool-banner">
        <div class="frame">
            <div class="tool-crumbs">
                <a href="{{ route('home') }}" class="back-link">&larr; Semua Instrumen</a>
                <span class="crumb-sep">/</span>
                <span class="crumb-cat">{{ strtoupper($category['title']) }}</span>
                <span class="crumb-code">INSTRUMEN {{ $toolCode }} / {{ str_pad((string) count($allSlugs), 2, '0', STR_PAD_LEFT) }}</span>
            </div>

            <div class="tool-header-grid reveal">
                <div class="tool-header-main">
                    <div class="tool-art-badge">
                        @include('partials.tool-icon', ['name' => $tool['icon']])
                    </div>
                    <div>
                        <h1 class="tool-title">{{ $tool['name'] }}</h1>
                        <p class="tool-desc">{{ $tool['hero_desc'] }}</p>
                    </div>
                </div>

                <div class="tool-specs-mini">
                    <div class="mini-spec">
                        <span>BATAS FILE</span>
                        <strong>{{ $maxFiles === 1 ? '1 File' : 'Hingga '.$maxFiles.' File' }}</strong>
                    </div>
                    <div class="mini-spec">
                        <span>MODE</span>
                        <strong>
                            @if ($hasWmImageStudio)
                                Privat di Browser · Aman KTP
                            @elseif ($hasSignStudio)
                                Tanda Tangan Visual
                            @elseif ($hasVisualPages)
                                Pratinjau Visual
                            @elseif ($fileKind === 'image')
                                Gambar · Ctrl+V
                            @else
                                PDF 1.0 – 2.0
                            @endif
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="workbench-band">
        <div class="frame">
            <form
                id="tool-workspace"
                class="workbench-frame reveal"
                style="--delay: 80ms"
                action="{{ $actionUrl }}"
                method="POST"
                enctype="multipart/form-data"
                data-engine="{{ $engine }}"
                data-static-mode="{{ $staticMode ? '1' : '0' }}"
                data-tool-slug="{{ $tool['slug'] }}"
                data-tool-name="{{ $tool['name'] }}"
                data-file-kind="{{ $fileKind }}"
                data-min-files="{{ $minFiles }}"
                data-max-files="{{ $maxFiles }}"
                data-reorderable="{{ $reorderable ? '1' : '0' }}"
                data-visual-pages="{{ $hasVisualPages ? '1' : '0' }}"
                data-sign-studio="{{ $hasSignStudio ? '1' : '0' }}"
                data-image-studio="{{ $hasImageStudio ? '1' : '0' }}"
                data-wm-image-studio="{{ $hasWmImageStudio ? '1' : '0' }}"
                data-default-studio-mode="{{ $defaultStudioMode }}"
                data-pdfjs-base="{{ asset('vendor/pdfjs') }}"
                data-action-label="{{ $tool['action_label'] }}"
                data-loading-label="{{ $tool['loading_label'] }}"
                novalidate
            >
                @csrf
                <input
                    type="file"
                    id="ws-file-input"
                    accept="{{ $tool['accept'] }}"
                    @if ($isMultiple) multiple @endif
                    hidden
                >

                {{-- STATE 1: PRECISION DRAFTING MAT DROPZONE --}}
                <div class="drafting-mat" id="ws-dropzone" tabindex="0" role="button" aria-label="{{ $tool['upload_label'] }}">
                    <span class="crop-mark cm-tl" aria-hidden="true"></span>
                    <span class="crop-mark cm-tr" aria-hidden="true"></span>
                    <span class="crop-mark cm-bl" aria-hidden="true"></span>
                    <span class="crop-mark cm-br" aria-hidden="true"></span>

                    <div class="drafting-center">
                        <span class="drafting-kicker">DROP ZONE · {{ strtoupper($fileKind) }}</span>

                        <h2 class="drafting-heading">
                            Tarik &amp; lepas file di sini,<br>
                            atau <em class="serif-accent">pilih dari perangkat.</em>
                        </h2>

                        <div class="drafting-actions">
                            <button type="button" class="btn-trigger" id="ws-browse-btn">
                                <span>{{ $tool['upload_label'] }}</span>
                                <span class="btn-trigger-arrow" aria-hidden="true">&rarr;</span>
                            </button>
                            @if ($fileKind === 'image')
                                <span class="paste-hint"><kbd>Ctrl</kbd> + <kbd>V</kbd> tempel screenshot</span>
                            @endif
                        </div>

                        <p class="drafting-spec">{{ $tool['upload_hint'] }}</p>
                    </div>
                </div>

                {{-- STATE 2: ACTIVE 2-COLUMN STUDIO WORKBENCH --}}
                <div class="studio-split {{ ($hasVisualPages || $hasImageStudio || $hasSignStudio || $hasWmImageStudio) ? 'studio-split-wide' : '' }}" id="ws-workbench" hidden>
                    <div class="studio-canvas">
                        <div class="studio-bar">
                            <div>
                                <span class="bar-label">{{ $hasWmImageStudio ? 'PRATINJAU WATERMARK GAMBAR LIVE' : ($hasSignStudio ? 'MEJA TANDA TANGAN DOKUMEN' : ($hasImageStudio ? 'MEJA PRATINJAU & CROP LIVE' : ($hasVisualPages ? 'MEJA PRATINJAU HALAMAN' : 'ANTRIAN BERKAS'))) }}</span>
                                <p class="bar-meta" id="ws-meta"></p>
                            </div>
                            <div class="bar-actions">
                                <button type="button" class="btn-editorial btn-sm" id="ws-add-more-btn">
                                    {{ $isMultiple ? '+ Tambah File' : 'Ganti File' }}
                                </button>
                                <button type="button" class="btn-ghost-rm" id="ws-clear-btn">Kosongkan</button>
                            </div>
                        </div>

                        {{-- LIVE IMAGE WATERMARK PREVIEW STAGE --}}
                        @if ($hasWmImageStudio)
                            <div class="wm-img-studio" id="wm-img-studio" hidden>
                                <div class="img-studio-bar">
                                    <span class="bar-label" id="wmi-preview-name">PRATINJAU LIVE</span>
                                    <span class="telemetry-pill" id="wmi-preview-dim">—</span>
                                </div>
                                <div class="wmi-stage">
                                    <canvas id="wmi-preview-canvas" class="wmi-preview-canvas"></canvas>
                                </div>
                            </div>
                        @endif

                        {{-- INTERACTIVE PDF SIGNING STAGE --}}
                        @if ($hasSignStudio)
                            <div class="sign-studio" id="sign-studio" hidden>
                                <div class="sign-pager-bar">
                                    <div class="sign-pager-nav">
                                        <button type="button" class="sheet-btn" id="sign-prev-page" disabled>&larr; Prev</button>
                                        <span class="sign-page-indicator" id="sign-page-indicator">HAL 1 / 1</span>
                                        <button type="button" class="sheet-btn" id="sign-next-page" disabled>Next &rarr;</button>
                                    </div>
                                    <div class="sign-pager-meta">
                                        <span class="telemetry-pill" id="sign-count-pill">0 TTD ditempel</span>
                                        <button type="button" class="sheet-btn" id="sign-dup-all-btn" hidden title="Salin tanda tangan di halaman ini ke seluruh halaman">Duplikat ke Semua Hal</button>
                                    </div>
                                </div>

                                <div class="sign-canvas-stage" id="sign-canvas-stage">
                                    <div class="sign-page-wrap" id="sign-page-wrap">
                                        <canvas id="sign-pdf-canvas" class="sign-pdf-canvas"></canvas>
                                        <div class="sign-overlay-layer" id="sign-overlay-layer"></div>
                                    </div>
                                </div>

                                <p class="sign-stage-hint">
                                    Seret tanda tangan untuk memindahkan posisi, tarik sudut kanan-bawah untuk ubah ukuran, atau klik <strong>&times;</strong> untuk menghapus.
                                </p>
                            </div>
                        @endif

                        {{-- LIVE IMAGE STUDIO (BEFORE/AFTER COMPARATOR + INTERACTIVE CROPPER) --}}
                        @if ($hasImageStudio)
                            <div class="img-studio" id="img-studio" hidden>
                                <div class="img-studio-bar">
                                    <div class="studio-mode-switch" role="tablist" aria-label="Mode meja gambar">
                                        <button type="button" class="studio-mode-btn {{ $defaultStudioMode === 'compare' ? 'is-active' : '' }}" data-studio-mode="compare">
                                            Bandingkan (Asli / Hasil)
                                        </button>
                                        <button type="button" class="studio-mode-btn {{ $defaultStudioMode === 'crop' ? 'is-active' : '' }}" data-studio-mode="crop">
                                            Crop &amp; Putar
                                        </button>
                                    </div>

                                    <div class="studio-telemetry">
                                        <span class="telemetry-pill" id="studio-delta-pill">Memuat pratinjau...</span>
                                        <button type="button" class="sheet-btn" id="cmp-zoom-btn" title="Perbesar 2× untuk cek detail kompresi">Zoom 1&times;</button>
                                    </div>
                                </div>

                                {{-- PANE A: BEFORE / AFTER SPLIT SLIDER --}}
                                <div class="img-pane {{ $defaultStudioMode === 'compare' ? 'is-active' : '' }}" id="img-compare-pane" data-studio-pane="compare">
                                    <div class="compare-stage" id="cmp-stage" style="--split: 50%;">
                                        <div class="compare-canvas-wrap" id="cmp-canvas-wrap">
                                            <img id="cmp-after-img" class="compare-img compare-after" alt="Preview hasil konversi" draggable="false">
                                            <div class="compare-before-clip" id="cmp-before-clip">
                                                <img id="cmp-before-img" class="compare-img compare-before" alt="Gambar asli" draggable="false">
                                            </div>
                                        </div>

                                        <span class="cmp-badge cmp-badge-left" id="cmp-before-label">ASLI</span>
                                        <span class="cmp-badge cmp-badge-right" id="cmp-after-label">HASIL</span>

                                        <div class="compare-divider" id="cmp-divider" role="slider" aria-label="Geser pemisah Asli dan Hasil" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50" tabindex="0">
                                            <span class="compare-handle" aria-hidden="true">&#9664; &#9654;</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- PANE B: INTERACTIVE CROP & TRANSFORM --}}
                                <div class="img-pane {{ $defaultStudioMode === 'crop' ? 'is-active' : '' }}" id="img-crop-pane" data-studio-pane="crop">
                                    <div class="crop-toolbar">
                                        <div class="crop-ratios" role="group" aria-label="Preset rasio crop">
                                            <button type="button" class="sheet-btn is-active" data-crop-ratio="free">Bebas</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="1:1">1:1</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="16:9">16:9</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="4:5">4:5</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="9:16">9:16</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="3:4">3&times;4 Pas Foto</button>
                                            <button type="button" class="sheet-btn" data-crop-ratio="2:3">4&times;6 Pas Foto</button>
                                        </div>

                                        <div class="crop-transforms">
                                            <button type="button" class="sheet-btn" data-img-transform="rot-l" title="Putar 90° kiri">&olarr; 90&deg;</button>
                                            <button type="button" class="sheet-btn" data-img-transform="rot-r" title="Putar 90° kanan">&orarr; 90&deg;</button>
                                            <button type="button" class="sheet-btn" data-img-transform="flip-h" title="Balik horizontal">&#8644; Flip H</button>
                                            <button type="button" class="sheet-btn" data-img-transform="flip-v" title="Balik vertikal">&#8645; Flip V</button>
                                            <button type="button" class="sheet-btn" data-img-transform="reset">Reset</button>
                                        </div>
                                    </div>

                                    <div class="crop-stage" id="crop-stage">
                                        <div class="crop-viewport" id="crop-viewport">
                                            <img id="crop-preview-img" class="crop-preview-img" alt="Kanvas crop" draggable="false">
                                            <div class="crop-box" id="crop-box">
                                                <span class="crop-grid-h" aria-hidden="true"></span>
                                                <span class="crop-grid-v" aria-hidden="true"></span>
                                                <span class="crop-handle ch-nw" data-crop-handle="nw"></span>
                                                <span class="crop-handle ch-ne" data-crop-handle="ne"></span>
                                                <span class="crop-handle ch-sw" data-crop-handle="sw"></span>
                                                <span class="crop-handle ch-se" data-crop-handle="se"></span>
                                                <span class="crop-dim-pill" id="crop-dim-pill">0 &times; 0 px</span>
                                            </div>
                                        </div>
                                    </div>

                                    <p class="crop-batch-note" id="crop-batch-note" hidden>
                                        Mode batch aktif: putar &amp; flip berlaku ke semua gambar; crop visual hanya diterapkan saat mengonversi 1 gambar.
                                    </p>
                                </div>
                            </div>
                        @endif

                        @if ($reorderable)
                            <div class="studio-note">
                                Urutan halaman mengikuti daftar di bawah &mdash; seret baris atau pakai <code>&uarr;</code> <code>&darr;</code> untuk menyusun ulang.
                            </div>
                        @endif

                        {{-- File list (compact summary row for visual-page / studio tools) --}}
                        <ul class="queue-list {{ ($hasVisualPages || $hasImageStudio || $hasSignStudio || $hasWmImageStudio) ? 'queue-list-compact' : '' }}" id="ws-file-list" aria-live="polite"></ul>

                        {{-- LIVE EXTRACTED TEXT READER (PDF TO TEXT) --}}
                        @if ($engine === 'pdf-to-text')
                            <div class="text-reader" id="p2t-reader" hidden>
                                <div class="text-reader-bar">
                                    <div class="text-reader-stats" id="p2t-stats">Mengekstrak teks...</div>
                                    <div class="text-reader-actions">
                                        <button type="button" class="sheet-btn" id="p2t-font-toggle" title="Ganti font Sans / Monospace">Font: Sans</button>
                                        <button type="button" class="btn-editorial btn-sm" id="p2t-copy-btn">Salin Teks</button>
                                    </div>
                                </div>
                                <textarea id="p2t-output" class="text-reader-area" readonly spellcheck="false" placeholder="Teks hasil ekstraksi akan tampil di sini..."></textarea>
                                <p class="text-reader-warn" id="p2t-scan-warn" hidden>
                                    Teks yang terbaca sangat sedikit atau kosong. Kemungkinan besar PDF ini adalah hasil scan gambar (tanpa lapisan teks).
                                </p>
                            </div>
                        @endif

                        {{-- VISUAL PDF PAGE CONTACT SHEET --}}
                        @if ($hasVisualPages)
                            <div class="page-sheet-wrap" id="ws-page-sheet" hidden>
                                <div class="page-sheet-toolbar">
                                    <span class="sheet-progress" id="ws-sheet-status">Memuat halaman...</span>
                                    <div class="sheet-actions">
                                        @if ($engine === 'organize-pdf')
                                            <button type="button" class="sheet-btn" data-sheet-action="rotate-all">Putar Semua &orarr;</button>
                                            <button type="button" class="sheet-btn" data-sheet-action="reverse">Balik Urutan</button>
                                            <button type="button" class="sheet-btn" data-sheet-action="reset">Reset</button>
                                        @elseif ($engine !== 'compress-pdf')
                                            <button type="button" class="sheet-btn" data-sheet-action="select-all">Pilih Semua</button>
                                            <button type="button" class="sheet-btn" data-sheet-action="select-odd">Ganjil</button>
                                            <button type="button" class="sheet-btn" data-sheet-action="select-even">Genap</button>
                                            <button type="button" class="sheet-btn" data-sheet-action="select-none">Hapus Pilihan</button>
                                        @endif
                                    </div>
                                </div>

                                <div class="page-grid" id="ws-page-grid" aria-live="polite"></div>
                            </div>
                        @endif

                        <div class="drop-strip">
                            <span>Tarik file {{ $isMultiple ? 'tambahan' : 'pengganti' }} ke panel ini</span>
                            @if ($fileKind === 'image')
                                <span>atau tekan <kbd>Ctrl+V</kbd></span>
                            @endif
                        </div>
                    </div>

                    <div class="studio-console">
                        <div class="console-head">
                            <span class="bar-label">PANEL PARAMETER</span>
                            <span class="console-tag">{{ strtoupper($engine) }}</span>
                        </div>

                        @if ($engine === 'image')
                            <div class="ctrl-group">
                                <label class="ctrl-label">FORMAT TUJUAN</label>
                                <div class="seg-grid">
                                    @foreach ($formats as $key => $info)
                                        <label class="seg-opt">
                                            <input
                                                type="radio"
                                                name="format"
                                                value="{{ $key }}"
                                                data-supports-quality="{{ $info['supports_quality'] ? '1' : '0' }}"
                                                data-supports-alpha="{{ $info['supports_alpha'] ? '1' : '0' }}"
                                                @checked($key === ($defaults['format'] ?? 'webp'))
                                            >
                                            <span>.{{ strtoupper($key) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="ctrl-group" id="field-img-quality">
                                <div class="ctrl-row">
                                    <label class="ctrl-label" for="img-quality">KUALITAS</label>
                                    <span class="ctrl-readout" id="img-quality-value">{{ $defaults['quality'] ?? 85 }}%</span>
                                </div>
                                <input
                                    type="range"
                                    id="img-quality"
                                    name="quality"
                                    min="10"
                                    max="100"
                                    value="{{ $defaults['quality'] ?? 85 }}"
                                    class="studio-slider"
                                >
                                <p class="ctrl-hint" id="img-quality-hint">Keseimbangan ketajaman &amp; ukuran file.</p>
                            </div>

                            <div class="ctrl-group" id="field-img-bg" hidden>
                                <label class="ctrl-label" for="img-bg-color">LATAR TRANSPARANSI</label>
                                <div class="swatch-row">
                                    <input type="color" id="img-bg-color" name="bg_color" value="#FFFFFF">
                                    <span class="swatch-hex" id="img-bg-code">#FFFFFF</span>
                                    <small class="ctrl-hint">Pengganti kanal alpha untuk JPG/BMP.</small>
                                </div>
                            </div>

                            <div class="ctrl-group {{ !empty($defaults['highlight_resize']) ? 'ctrl-focus' : '' }}">
                                <label class="ctrl-label">DIMENSI MAKSIMAL (PX · OPSIONAL)</label>
                                <div class="dim-grid">
                                    <input type="number" name="max_width" min="16" max="8000" placeholder="Lebar (W)" class="studio-input">
                                    <input type="number" name="max_height" min="16" max="8000" placeholder="Tinggi (H)" class="studio-input">
                                </div>
                                <label class="studio-check">
                                    <input type="hidden" name="keep_aspect_ratio" value="0">
                                    <input type="checkbox" name="keep_aspect_ratio" value="1" checked>
                                    <span>Kunci rasio aspek proporsional</span>
                                </label>
                            </div>

                            <p class="console-footnote">1 gambar &rarr; unduh langsung &middot; &gt;1 gambar &rarr; otomatis dikemas <code>.zip</code></p>
                        @elseif ($engine === 'watermark-image')
                            {{-- SECTION A: WATERMARK TEKS (STEMPEL KTP / ANTI-CROP) --}}
                            <div class="wm-section">
                                <label class="studio-check wm-toggle-head">
                                    <input type="checkbox" id="wmi-enable-text" checked>
                                    <span><strong>Watermark Teks (Stempel KTP / Karya)</strong></span>
                                </label>

                                <div id="wmi-text-controls">
                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wmi-text">TEKS WATERMARK</label>
                                        <input type="text" id="wmi-text" maxlength="120" value="HANYA UNTUK VERIFIKASI" placeholder="Mis. SEWA KOS • KOS MELATI" class="studio-input">
                                        <div class="preset-chips" style="margin-top: 8px; margin-bottom: 0;">
                                            <button type="button" class="sheet-btn" data-wmi-preset="HANYA UNTUK VERIFIKASI">Verifikasi KTP</button>
                                            <button type="button" class="sheet-btn" data-wmi-preset="SEWA KOS • KOS MELATI">Sewa Kos</button>
                                            <button type="button" class="sheet-btn" data-wmi-preset="KHUSUS LAMARAN KERJA">Lamaran Kerja</button>
                                            <button type="button" class="sheet-btn" data-wmi-preset="VERIFIKASI BANK">Perbankan</button>
                                            <button type="button" class="sheet-btn" data-wmi-preset="SAMPLE">SAMPLE</button>
                                        </div>
                                        <label class="studio-check">
                                            <input type="checkbox" id="wmi-append-date" checked>
                                            <span>Tambahkan tanggal hari ini otomatis (mis. &bull; 26 Desember 2026)</span>
                                        </label>
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wmi-position">POLA / POSISI</label>
                                        <select id="wmi-position" class="studio-select">
                                            <option value="tile" selected>Pola Ubin Miring Berulang (Stempel KTP)</option>
                                            <option value="diagonal">Diagonal Besar di Tengah</option>
                                            <option value="center">Horizontal Tengah</option>
                                            <option value="bottom-right">Pojok Kanan Bawah</option>
                                            <option value="bottom-left">Pojok Kiri Bawah</option>
                                            <option value="bottom-center">Tengah Bawah</option>
                                            <option value="top-right">Pojok Kanan Atas</option>
                                            <option value="top-left">Pojok Kiri Atas</option>
                                        </select>
                                    </div>

                                    <div class="ctrl-group" id="field-wmi-angle">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wmi-angle">SUDUT KEMIRINGAN</label>
                                            <span class="ctrl-readout" id="wmi-angle-value">-24&deg;</span>
                                        </div>
                                        <input type="range" id="wmi-angle" min="-60" max="60" step="2" value="-24" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wmi-size">SKALA UKURAN TEKS</label>
                                            <span class="ctrl-readout" id="wmi-size-value">4.5%</span>
                                        </div>
                                        <input type="range" id="wmi-size" min="2" max="14" step="0.5" value="4.5" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group" id="field-wmi-spacing">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wmi-spacing">JARAK ANTAR BARIS (UBIN)</label>
                                            <span class="ctrl-readout" id="wmi-spacing-value">2.4&times;</span>
                                        </div>
                                        <input type="range" id="wmi-spacing" min="1.5" max="4.5" step="0.1" value="2.4" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wmi-opacity">TRANSPARANSI (OPACITY)</label>
                                            <span class="ctrl-readout" id="wmi-opacity-value">42%</span>
                                        </div>
                                        <input type="range" id="wmi-opacity" min="8" max="100" value="42" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wmi-color">WARNA &amp; KONTRAS</label>
                                        <div class="swatch-row">
                                            <input type="color" id="wmi-color" value="#D92D20">
                                            <span class="swatch-hex" id="wmi-color-code">#D92D20</span>
                                            <button type="button" class="color-dot is-active" data-wmi-color="#D92D20" style="background:#D92D20" title="Merah Stempel"></button>
                                            <button type="button" class="color-dot" data-wmi-color="#111113" style="background:#111113" title="Hitam"></button>
                                            <button type="button" class="color-dot" data-wmi-color="#FFFFFF" style="background:#FFFFFF" title="Putih"></button>
                                            <button type="button" class="color-dot" data-wmi-color="#1D4ED8" style="background:#1D4ED8" title="Biru"></button>
                                        </div>
                                        <label class="studio-check">
                                            <input type="checkbox" id="wmi-shadow">
                                            <span>Bayangan / outline halus (lebih kontras di foto gelap/ramai)</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            {{-- SECTION B: WATERMARK LOGO PNG --}}
                            <div class="wm-section">
                                <label class="studio-check wm-toggle-head">
                                    <input type="checkbox" id="wmi-enable-logo">
                                    <span><strong>Watermark Logo (PNG / Gambar)</strong></span>
                                </label>

                                <div id="wmi-logo-controls" hidden>
                                    <div class="ctrl-group">
                                        <input type="file" id="wmi-logo-input" accept=".png,.webp,.jpg,.jpeg,image/*" hidden>
                                        <button type="button" class="btn-editorial" id="wmi-logo-pick-btn" style="width:100%;">Pilih File Logo (PNG Transparan)</button>
                                        <div class="sign-upload-preview" id="wmi-logo-preview" hidden>
                                            <img id="wmi-logo-img" alt="Preview logo watermark">
                                        </div>
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wmi-logo-pos">POSISI LOGO</label>
                                        <select id="wmi-logo-pos" class="studio-select">
                                            <option value="bottom-right" selected>Pojok Kanan Bawah</option>
                                            <option value="bottom-left">Pojok Kiri Bawah</option>
                                            <option value="top-right">Pojok Kanan Atas</option>
                                            <option value="top-left">Pojok Kiri Atas</option>
                                            <option value="center">Tengah</option>
                                            <option value="tile">Pola Ubin Berulang</option>
                                        </select>
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wmi-logo-scale">UKURAN LOGO</label>
                                            <span class="ctrl-readout" id="wmi-logo-scale-val">22%</span>
                                        </div>
                                        <input type="range" id="wmi-logo-scale" min="6" max="60" value="22" class="studio-slider">

                                        <div class="ctrl-row" style="margin-top: 12px;">
                                            <label class="ctrl-label" for="wmi-logo-opacity">OPASITAS LOGO</label>
                                            <span class="ctrl-readout" id="wmi-logo-opacity-val">70%</span>
                                        </div>
                                        <input type="range" id="wmi-logo-opacity" min="10" max="100" value="70" class="studio-slider">
                                    </div>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label">FORMAT HASIL</label>
                                <div class="seg-grid">
                                    <label class="seg-opt">
                                        <input type="radio" name="wmi_format" value="jpg" checked>
                                        <span>.JPG</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="wmi_format" value="png">
                                        <span>.PNG</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="wmi_format" value="webp">
                                        <span>.WEBP</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group" id="field-wmi-quality">
                                <div class="ctrl-row">
                                    <label class="ctrl-label" for="wmi-quality">KUALITAS (JPG / WEBP)</label>
                                    <span class="ctrl-readout" id="wmi-quality-val">92%</span>
                                </div>
                                <input type="range" id="wmi-quality" min="60" max="100" value="92" class="studio-slider">
                            </div>

                            <p class="console-footnote">Diproses langsung di browser (privasi terjaga) &middot; 1 gambar &rarr; unduh langsung &middot; &gt;1 gambar &rarr; arsip <code>.zip</code></p>
                        @elseif ($engine === 'pdf-to-image')
                            <div class="ctrl-group">
                                <label class="ctrl-label">FORMAT GAMBAR</label>
                                <div class="seg-grid">
                                    <label class="seg-opt">
                                        <input type="radio" name="img_format" value="png" checked>
                                        <span>.PNG</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="img_format" value="jpg">
                                        <span>.JPG</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="img_format" value="webp">
                                        <span>.WEBP</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label">RESOLUSI RENDER (DPI)</label>
                                <div class="seg-grid">
                                    <label class="seg-opt">
                                        <input type="radio" name="render_scale" value="1">
                                        <span>72 DPI</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="render_scale" value="2" checked>
                                        <span>144 DPI</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="render_scale" value="3">
                                        <span>216 HD</span>
                                    </label>
                                </div>
                                <p class="ctrl-hint">144 DPI cocok untuk presentasi/web; 216 HD sangat tajam untuk cetak.</p>
                            </div>

                            <div class="ctrl-group" id="field-p2i-quality">
                                <div class="ctrl-row">
                                    <label class="ctrl-label" for="p2i-quality">KUALITAS (JPG / WEBP)</label>
                                    <span class="ctrl-readout" id="p2i-quality-value">92%</span>
                                </div>
                                <input type="range" id="p2i-quality" name="img_quality" min="60" max="100" value="92" class="studio-slider" disabled>
                                <p class="ctrl-hint" id="p2i-quality-hint">Format PNG bersifat lossless (kualitas penuh otomatis).</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="p2i-ranges">HALAMAN TERPILIH</label>
                                <input type="text" id="p2i-ranges" name="ranges" placeholder="Semua halaman (atau klik thumbnail)" class="studio-input">
                                <p class="ctrl-hint">Klik kartu halaman di sebelah kiri, atau ketik manual seperti <code>1-3, 5</code>.</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="p2i-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="p2i-output-name" name="output_name" maxlength="80" placeholder="halaman-pdf" class="studio-input">
                            </div>

                            <p class="console-footnote">1 halaman &rarr; langsung gambar &middot; &gt;1 halaman &rarr; arsip <code>.zip</code></p>
                        @elseif ($engine === 'pdf-to-text')
                            <div class="ctrl-group">
                                <label class="ctrl-label">FORMAT FILE UNDUHAN</label>
                                <div class="seg-grid seg-grid-2">
                                    <label class="seg-opt">
                                        <input type="radio" name="txt_format" value="txt" checked>
                                        <span>.TXT (Plain)</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="txt_format" value="md">
                                        <span>.MD (Markdown)</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="p2t-ranges">HALAMAN TERPILIH (OPSIONAL)</label>
                                <input type="text" id="p2t-ranges" name="ranges" placeholder="Semua halaman (atau klik thumbnail)" class="studio-input">
                                <p class="ctrl-hint">Teks di layar otomatis diperbarui mengikuti halaman yang kamu pilih.</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label">OPSI PEMFORMATAN</label>
                                <label class="studio-check">
                                    <input type="checkbox" id="p2t-page-headers" name="page_headers" value="1" checked>
                                    <span>Sertakan penanda nomor halaman</span>
                                </label>
                                <label class="studio-check">
                                    <input type="checkbox" id="p2t-clean-spaces" name="clean_spaces" value="1" checked>
                                    <span>Rapikan spasi &amp; baris kosong berlebih</span>
                                </label>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="p2t-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="p2t-output-name" name="output_name" maxlength="80" placeholder="extracted-text" class="studio-input">
                            </div>

                            <p class="console-footnote">Kamu juga bisa langsung klik <strong>Salin Teks</strong> di atas pratinjau tanpa perlu mengunduh file.</p>
                        @elseif ($engine === 'compress-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label">MODE KOMPRESI</label>
                                <div class="mode-stack">
                                    <label class="mode-option">
                                        <input type="radio" name="compress_preset" value="balanced" checked>
                                        <span>
                                            <strong>Seimbang (Direkomendasikan)</strong>
                                            <small>115 DPI · Kualitas 74% &mdash; hemat 60&ndash;85% &amp; tetap enak dibaca.</small>
                                        </span>
                                    </label>
                                    <label class="mode-option">
                                        <input type="radio" name="compress_preset" value="strong">
                                        <span>
                                            <strong>Kompresi Kuat</strong>
                                            <small>85 DPI · Kualitas 55% &mdash; ukuran paling kecil untuk scan gemuk.</small>
                                        </span>
                                    </label>
                                    <label class="mode-option">
                                        <input type="radio" name="compress_preset" value="target">
                                        <span>
                                            <strong>Target Ukuran Otomatis (KB / MB)</strong>
                                            <small>Otomatis cari kualitas tertinggi yang muat di bawah batas ukuran.</small>
                                        </span>
                                    </label>
                                    <label class="mode-option">
                                        <input type="radio" name="compress_preset" value="lossless">
                                        <span>
                                            <strong>Ringan (Lossless · Teks Tetap Vektor)</strong>
                                            <small>Hanya membersihkan metadata &amp; mengompres struktur Object Stream.</small>
                                        </span>
                                    </label>
                                    <label class="mode-option">
                                        <input type="radio" name="compress_preset" value="custom">
                                        <span>
                                            <strong>Kustom (Atur DPI &amp; Kualitas Sendiri)</strong>
                                            <small>Kontrol penuh resolusi render &amp; rasio kompresi JPEG.</small>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group ctrl-focus" id="field-compress-target" hidden>
                                <label class="ctrl-label" for="compress-target-kb">TARGET MAKSIMAL (KB)</label>
                                <div class="preset-chips">
                                    <button type="button" class="sheet-btn" data-target-kb="200">&le; 200 KB</button>
                                    <button type="button" class="sheet-btn" data-target-kb="500">&le; 500 KB</button>
                                    <button type="button" class="sheet-btn" data-target-kb="1024">&le; 1 MB</button>
                                    <button type="button" class="sheet-btn" data-target-kb="2048">&le; 2 MB</button>
                                </div>
                                <input type="number" id="compress-target-kb" name="target_kb" min="30" max="51200" value="500" placeholder="Mis. 500 (dalam KB)" class="studio-input">
                                <p class="ctrl-hint">1 MB = 1024 KB. Mesin akan menyesuaikan kualitas &amp; DPI otomatis agar hasil &le; target.</p>
                            </div>

                            <div class="ctrl-group" id="field-compress-custom" hidden>
                                <div class="ctrl-row">
                                    <label class="ctrl-label" for="compress-dpi">RESOLUSI RENDER (DPI)</label>
                                    <span class="ctrl-readout" id="compress-dpi-value">115 DPI</span>
                                </div>
                                <input type="range" id="compress-dpi" name="compress_dpi" min="72" max="180" step="4" value="115" class="studio-slider">

                                <div class="ctrl-row" style="margin-top: 14px;">
                                    <label class="ctrl-label" for="compress-quality">KUALITAS GAMBAR</label>
                                    <span class="ctrl-readout" id="compress-quality-value">74%</span>
                                </div>
                                <input type="range" id="compress-quality" name="compress_quality" min="25" max="95" value="74" class="studio-slider">
                            </div>

                            <div class="ctrl-group" id="field-compress-grayscale">
                                <label class="studio-check">
                                    <input type="checkbox" id="compress-grayscale" name="grayscale" value="1">
                                    <span>Mode Grayscale (Hitam-Putih &mdash; ekstra hemat 25&ndash;40% untuk dokumen teks/scan)</span>
                                </label>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="compress-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="compress-output-name" name="output_name" maxlength="80" placeholder="compressed-pdf" class="studio-input">
                            </div>
                        @elseif ($engine === 'organize-pdf')
                            <div class="org-stats" id="org-stats">
                                <div class="org-stat">
                                    <span>AKTIF</span>
                                    <strong id="org-stat-active">0</strong>
                                </div>
                                <div class="org-stat">
                                    <span>DIPUTAR</span>
                                    <strong id="org-stat-rotated">0</strong>
                                </div>
                                <div class="org-stat">
                                    <span>DIHAPUS</span>
                                    <strong id="org-stat-removed">0</strong>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="org-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="org-output-name" name="output_name" maxlength="80" placeholder="organized-pdf" class="studio-input">
                            </div>

                            <div class="console-spec-box">
                                <span class="bar-label">PANDUAN CEPAT</span>
                                <ul>
                                    <li><strong>Seret kartu halaman</strong> untuk mengubah urutan sesuka hati.</li>
                                    <li>Klik <strong>&olarr; / &orarr;</strong> pada tiap kartu untuk memutar satu halaman saja.</li>
                                    <li>Klik <strong>+</strong> untuk menduplikat atau <strong>&times;</strong> untuk menghapus halaman.</li>
                                </ul>
                            </div>
                        @elseif ($engine === 'image-to-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label" for="pdf-page-size">UKURAN KERTAS</label>
                                <select id="pdf-page-size" name="page_size" class="studio-select">
                                    <option value="a4" @selected(($defaults['page_size'] ?? 'a4') === 'a4')>A4 &mdash; 210 &times; 297 mm</option>
                                    <option value="f4" @selected(($defaults['page_size'] ?? 'a4') === 'f4')>F4 / Folio &mdash; 215 &times; 330 mm</option>
                                    <option value="letter" @selected(($defaults['page_size'] ?? 'a4') === 'letter')>Letter &mdash; 216 &times; 279 mm</option>
                                    <option value="legal" @selected(($defaults['page_size'] ?? 'a4') === 'legal')>Legal &mdash; 216 &times; 356 mm</option>
                                    <option value="fit" @selected(($defaults['page_size'] ?? 'a4') === 'fit')>Fit &mdash; Ikuti proporsi tiap gambar</option>
                                </select>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="pdf-orientation">ORIENTASI</label>
                                <select id="pdf-orientation" name="orientation" class="studio-select">
                                    <option value="auto" @selected(($defaults['orientation'] ?? 'auto') === 'auto')>Otomatis (ikut rasio gambar)</option>
                                    <option value="p" @selected(($defaults['orientation'] ?? 'auto') === 'p')>Portrait (Tegak)</option>
                                    <option value="l" @selected(($defaults['orientation'] ?? 'auto') === 'l')>Landscape (Mendatar)</option>
                                </select>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="pdf-margin">MARGIN HALAMAN</label>
                                <select id="pdf-margin" name="margin" class="studio-select">
                                    <option value="none" @selected(($defaults['margin'] ?? 'small') === 'none')>0 mm &mdash; Penuh tanpa tepi</option>
                                    <option value="small" @selected(($defaults['margin'] ?? 'small') === 'small')>8 mm &mdash; Tipis presisi</option>
                                    <option value="normal" @selected(($defaults['margin'] ?? 'small') === 'normal')>15 mm &mdash; Standar cetak</option>
                                </select>
                            </div>

                            <div class="ctrl-group">
                                <div class="ctrl-row">
                                    <label class="ctrl-label" for="pdf-quality">KUALITAS GAMBAR</label>
                                    <span class="ctrl-readout" id="pdf-quality-value">{{ $defaults['quality'] ?? 88 }}%</span>
                                </div>
                                <input type="range" id="pdf-quality" name="quality" min="60" max="100" value="{{ $defaults['quality'] ?? 88 }}" class="studio-slider">
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="pdf-output-name">NAMA FILE HASIL</label>
                                <input type="text" id="pdf-output-name" name="output_name" maxlength="80" placeholder="{{ $defaults['output_name'] ?? 'images-to-pdf' }}" class="studio-input">
                            </div>
                        @elseif ($engine === 'merge-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label" for="merge-output-name">NAMA FILE HASIL</label>
                                <input type="text" id="merge-output-name" name="output_name" maxlength="80" placeholder="{{ $defaults['output_name'] ?? 'merged-pdf' }}" class="studio-input">
                            </div>

                            <div class="console-spec-box">
                                <span class="bar-label">CATATAN TEKNIS</span>
                                <ul>
                                    <li>Minimal 2 dokumen PDF untuk digabungkan.</li>
                                    <li>Mendukung penuh <strong>PDF 1.0 &ndash; 2.0</strong> termasuk kompresi Object Stream &amp; XRef Stream (PDF 1.5+).</li>
                                    <li>Dimensi &amp; orientasi tiap halaman asli tetap utuh; file tidak boleh terkunci password.</li>
                                </ul>
                            </div>
                        @elseif ($engine === 'split-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label">MODE PEMISAHAN</label>
                                <div class="mode-stack">
                                    <label class="mode-option">
                                        <input type="radio" name="mode" value="extract" checked>
                                        <span>
                                            <strong>Ekstrak halaman pilihan</strong>
                                            <small>Klik thumbnail di kiri atau ketik rentang jadi 1 PDF baru.</small>
                                        </span>
                                    </label>
                                    <label class="mode-option">
                                        <input type="radio" name="mode" value="burst">
                                        <span>
                                            <strong>Pecah semua halaman ke ZIP</strong>
                                            <small>Tiap halaman disimpan sebagai file PDF terpisah.</small>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group" id="field-split-ranges">
                                <label class="ctrl-label" for="split-ranges">RENTANG HALAMAN</label>
                                <input
                                    type="text"
                                    id="split-ranges"
                                    name="ranges"
                                    value="{{ $defaults['ranges'] ?? '1' }}"
                                    placeholder="Klik thumbnail atau ketik: 1-3, 5"
                                    class="studio-input"
                                >
                                <p class="ctrl-hint">Tersinkron otomatis saat kamu klik kartu halaman di sebelah kiri.</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="split-output-name">NAMA FILE HASIL</label>
                                <input type="text" id="split-output-name" name="output_name" maxlength="80" placeholder="hasil-split" class="studio-input">
                            </div>
                        @elseif ($engine === 'rotate-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label">SUDUT ROTASI (SEARAH JARUM JAM)</label>
                                <div class="seg-grid">
                                    <label class="seg-opt">
                                        <input type="radio" name="angle" value="90" checked>
                                        <span>90&deg; CW</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="angle" value="180">
                                        <span>180&deg;</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="angle" value="270">
                                        <span>270&deg; CCW</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="rotate-ranges">HALAMAN TERTENTU (OPSIONAL)</label>
                                <input
                                    type="text"
                                    id="rotate-ranges"
                                    name="ranges"
                                    placeholder="Kosong = semua (atau klik thumbnail di kiri)"
                                    class="studio-input"
                                >
                                <p class="ctrl-hint">Thumbnail di kiri langsung menampilkan preview orientasi rotasi secara real-time.</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="rotate-output-name">NAMA FILE HASIL</label>
                                <input type="text" id="rotate-output-name" name="output_name" maxlength="80" placeholder="hasil-rotate" class="studio-input">
                            </div>
                        @elseif ($engine === 'watermark-pdf')
                            {{-- SECTION A: WATERMARK TEKS --}}
                            <div class="wm-section">
                                <label class="studio-check wm-toggle-head">
                                    <input type="checkbox" id="wm-enable-text" name="wm_enable_text" value="1" checked>
                                    <span><strong>Aktifkan Watermark Teks</strong></span>
                                </label>

                                <div id="wm-text-controls">
                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wm-text">TEKS WATERMARK</label>
                                        <input type="text" id="wm-text" name="wm_text" maxlength="80" value="{{ $defaults['text'] ?? 'CONFIDENTIAL' }}" placeholder="Mis. UNTUK VERIFIKASI LAMARAN" class="studio-input">
                                        <div class="preset-chips" style="margin-top: 8px; margin-bottom: 0;">
                                            <button type="button" class="sheet-btn" data-wm-preset="CONFIDENTIAL">CONFIDENTIAL</button>
                                            <button type="button" class="sheet-btn" data-wm-preset="DRAFT">DRAFT</button>
                                            <button type="button" class="sheet-btn" data-wm-preset="SALINAN RESMI">SALINAN RESMI</button>
                                            <button type="button" class="sheet-btn" data-wm-preset="COPY">COPY</button>
                                        </div>
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label">TATA LETAK</label>
                                        <div class="seg-grid">
                                            <label class="seg-opt">
                                                <input type="radio" name="wm_layout" value="diagonal" checked>
                                                <span>Diagonal</span>
                                            </label>
                                            <label class="seg-opt">
                                                <input type="radio" name="wm_layout" value="tile">
                                                <span>Pola Ubin</span>
                                            </label>
                                            <label class="seg-opt">
                                                <input type="radio" name="wm_layout" value="center">
                                                <span>Tengah</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wm-size">UKURAN FONT</label>
                                            <span class="ctrl-readout" id="wm-size-value">44 pt</span>
                                        </div>
                                        <input type="range" id="wm-size" name="wm_size" min="14" max="88" value="44" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="ctrl-row">
                                            <label class="ctrl-label" for="wm-opacity">TRANSPARANSI (OPACITY)</label>
                                            <span class="ctrl-readout" id="wm-opacity-value">24%</span>
                                        </div>
                                        <input type="range" id="wm-opacity" name="wm_opacity" min="6" max="85" value="24" class="studio-slider">
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wm-color">WARNA TEKS</label>
                                        <div class="swatch-row">
                                            <input type="color" id="wm-color" name="wm_color" value="#E53935">
                                            <span class="swatch-hex" id="wm-color-code">#E53935</span>
                                            <button type="button" class="color-dot" data-wm-color="#E53935" style="background:#E53935" title="Merah"></button>
                                            <button type="button" class="color-dot" data-wm-color="#64748B" style="background:#64748B" title="Abu-abu"></button>
                                            <button type="button" class="color-dot" data-wm-color="#111113" style="background:#111113" title="Hitam"></button>
                                            <button type="button" class="color-dot" data-wm-color="#2563EB" style="background:#2563EB" title="Biru"></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- SECTION B: NOMOR HALAMAN OTOMATIS --}}
                            <div class="wm-section">
                                <label class="studio-check wm-toggle-head">
                                    <input type="checkbox" id="wm-enable-numbers" name="wm_enable_numbers" value="1">
                                    <span><strong>Aktifkan Nomor Halaman Otomatis</strong></span>
                                </label>

                                <div id="wm-numbers-controls" hidden>
                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wm-num-pos">POSISI NOMOR</label>
                                        <select id="wm-num-pos" name="wm_num_pos" class="studio-select">
                                            <option value="bottom-right" selected>Kanan Bawah</option>
                                            <option value="bottom-center">Tengah Bawah</option>
                                            <option value="bottom-left">Kiri Bawah</option>
                                            <option value="top-right">Kanan Atas</option>
                                            <option value="top-center">Tengah Atas</option>
                                            <option value="top-left">Kiri Atas</option>
                                        </select>
                                    </div>

                                    <div class="ctrl-group">
                                        <label class="ctrl-label" for="wm-num-format">FORMAT PENOMORAN</label>
                                        <select id="wm-num-format" name="wm_num_format" class="studio-select">
                                            <option value="n_of_total" selected>1 / 10</option>
                                            <option value="page_n_of_total">Halaman 1 dari 10</option>
                                            <option value="n">1</option>
                                            <option value="dash_n">- 1 -</option>
                                        </select>
                                    </div>

                                    <div class="ctrl-group">
                                        <div class="dim-grid">
                                            <div>
                                                <label class="ctrl-label" for="wm-num-start">MULAI ANGKA</label>
                                                <input type="number" id="wm-num-start" name="wm_num_start" min="1" max="9999" value="1" class="studio-input">
                                            </div>
                                            <div>
                                                <label class="ctrl-label" for="wm-num-size">UKURAN (PT)</label>
                                                <input type="number" id="wm-num-size" name="wm_num_size" min="7" max="24" value="10" class="studio-input">
                                            </div>
                                        </div>
                                        <label class="studio-check">
                                            <input type="checkbox" id="wm-skip-first" name="wm_skip_first" value="1">
                                            <span>Lewati halaman 1 (Sampul / Cover)</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="wm-ranges">HALAMAN TERTENTU (OPSIONAL)</label>
                                <input type="text" id="wm-ranges" name="ranges" placeholder="Kosong = semua (atau klik thumbnail)" class="studio-input">
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="wm-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="wm-output-name" name="output_name" maxlength="80" placeholder="watermarked-pdf" class="studio-input">
                            </div>
                        @elseif ($engine === 'sign-pdf')
                            <div class="ctrl-group">
                                <label class="ctrl-label">SUMBER TANDA TANGAN</label>
                                <div class="seg-grid seg-grid-2">
                                    <label class="seg-opt">
                                        <input type="radio" name="sign_source" value="draw" checked>
                                        <span>Gambar Langsung</span>
                                    </label>
                                    <label class="seg-opt">
                                        <input type="radio" name="sign_source" value="upload">
                                        <span>Unggah Gambar</span>
                                    </label>
                                </div>
                            </div>

                            {{-- DRAW SIGNATURE PAD --}}
                            <div id="sign-draw-panel">
                                <div class="ctrl-group">
                                    <div class="ctrl-row">
                                        <label class="ctrl-label">KANVAS TANDA TANGAN</label>
                                        <div class="sign-pad-tools">
                                            <button type="button" class="sheet-btn" id="sign-pad-undo">Undo</button>
                                            <button type="button" class="sheet-btn" id="sign-pad-clear">Hapus</button>
                                        </div>
                                    </div>
                                    <div class="sign-pad-wrap">
                                        <canvas id="sign-pad" class="sign-pad-canvas" width="520" height="220"></canvas>
                                        <span class="sign-pad-guide" id="sign-pad-guide">Tanda tangan di sini...</span>
                                    </div>
                                </div>

                                <div class="ctrl-group">
                                    <div class="ctrl-row">
                                        <label class="ctrl-label">WARNA TINTA &amp; TEBAL</label>
                                        <span class="ctrl-readout" id="sign-width-val">3.0 px</span>
                                    </div>
                                    <div class="swatch-row" style="margin-bottom: 10px;">
                                        <button type="button" class="color-dot is-active" data-ink-color="#111113" style="background:#111113" title="Tinta Hitam"></button>
                                        <button type="button" class="color-dot" data-ink-color="#1D4ED8" style="background:#1D4ED8" title="Tinta Biru Pena"></button>
                                        <button type="button" class="color-dot" data-ink-color="#DC2626" style="background:#DC2626" title="Tinta Merah"></button>
                                        <input type="range" id="sign-pen-width" min="1.5" max="6" step="0.5" value="3" class="studio-slider" style="flex:1;">
                                    </div>
                                </div>
                            </div>

                            {{-- UPLOAD SIGNATURE IMAGE --}}
                            <div id="sign-upload-panel" hidden>
                                <div class="ctrl-group">
                                    <label class="ctrl-label">UNGGAH GAMBAR TTD (PNG / JPG)</label>
                                    <input type="file" id="sign-img-input" accept=".png,.jpg,.jpeg,.webp,image/*" hidden>
                                    <button type="button" class="btn-editorial" id="sign-img-pick-btn" style="width:100%;">Pilih File Gambar Tanda Tangan</button>
                                    <div class="sign-upload-preview" id="sign-upload-preview" hidden>
                                        <img id="sign-upload-img" alt="Preview tanda tangan">
                                    </div>
                                    <label class="studio-check">
                                        <input type="checkbox" id="sign-remove-white" checked>
                                        <span>Hapus latar kertas putih otomatis (transparan)</span>
                                    </label>
                                </div>
                            </div>

                            <div class="ctrl-group">
                                <button type="button" class="btn-editorial" id="sign-place-btn" style="width:100%;">
                                    + Tempel ke Halaman Ini
                                </button>
                                <p class="ctrl-hint">Kamu bisa menempel tanda tangan di lebih dari satu halaman (mis. paraf &amp; TTD akhir).</p>
                            </div>

                            <div class="ctrl-group">
                                <label class="ctrl-label" for="sign-output-name">NAMA FILE HASIL (OPSIONAL)</label>
                                <input type="text" id="sign-output-name" name="output_name" maxlength="80" placeholder="signed-pdf" class="studio-input">
                            </div>
                        @endif

                        <button type="submit" class="btn-execute" id="ws-submit-btn" disabled>
                            <span class="exec-spinner" aria-hidden="true"></span>
                            <span class="btn-label">{{ $tool['action_label'] }}</span>
                            <span class="exec-arrow" aria-hidden="true">&rarr;</span>
                        </button>

                        <div class="result-panel" id="ws-status" hidden></div>
                    </div>
                </div>

                <div class="result-panel result-panel-float" id="ws-empty-status" hidden></div>
            </form>
        </div>
    </section>

    {{-- EDITORIAL PROCESS INDEX --}}
    <section class="process-band">
        <div class="frame">
            <div class="process-grid">
                <div class="process-intro">
                    <span class="chapter-num">[ PROSEDUR ]</span>
                    <h2>Alur kerja tiga langkah.</h2>
                </div>
                <div class="process-steps">
                    @foreach ($tool['steps'] as $idx => $step)
                        <div class="proc-item">
                            <span class="proc-num">0{{ $idx + 1 }}</span>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- RELATED TOOLS STRIP --}}
    <section class="related-band">
        <div class="frame">
            <div class="related-bar">
                <h2>Instrumen Lainnya</h2>
                <a href="{{ route('home') }}" class="related-all">Lihat seluruh indeks &rarr;</a>
            </div>
            <div class="matrix-grid matrix-4" data-spotlight-grid>
                @foreach ($relatedTools as $idx => $rel)
                    <a href="{{ route('tools.show', $rel['slug']) }}" class="matrix-cell">
                        <div class="cell-head">
                            <span class="cell-num">0{{ $idx + 1 }}</span>
                            <span class="cell-arrow" aria-hidden="true">&#8599;</span>
                        </div>
                        <div class="cell-art">
                            @include('partials.tool-icon', ['name' => $rel['icon']])
                        </div>
                        <div class="cell-body">
                            <h3 class="cell-title">{{ $rel['name'] }}</h3>
                            <p class="cell-desc">{{ $rel['short_desc'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if ($needsPdfLib)
        <script src="{{ asset('vendor/pdf-lib.min.js') }}"></script>
    @endif
    @if ($needsJsZip)
        <script src="{{ asset('vendor/jszip.min.js') }}"></script>
    @endif
@endpush
