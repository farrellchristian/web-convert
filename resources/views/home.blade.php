@extends('layouts.app')

@section('title', 'WEBCONVERT — Studio Konversi Gambar & PDF Online Gratis')

@php
    $globalIndex = 0;
    $chapterNumbers = ['01', '02', '03'];
@endphp

@section('content')
    {{-- EDITORIAL ASYMMETRIC HERO --}}
    <section class="hero-band">
        <div class="frame hero-grid">
            <div class="hero-copy reveal">
                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    <span>MEDIA &amp; DOCUMENT WORKBENCH</span>
                </div>
                <h1 class="display-headline">
                    Studio konversi <em class="serif-accent">gambar</em> &amp; <em class="serif-accent">dokumen</em> presisi.
                </h1>
                <p class="hero-lead">
                    Ubah format foto, beri watermark anti-crop, susun halaman PDF, kompres, hingga tanda tangani dokumen secara instan — gratis dan tanpa login.
                </p>
            </div>

            <aside class="hero-spec-panel reveal" style="--delay: 80ms">
                <div class="spec-cell">
                    <span class="spec-k">INSTRUMEN</span>
                    <strong class="spec-v">{{ str_pad((string) $totalTools, 2, '0', STR_PAD_LEFT) }}</strong>
                    <small>Semua aktif &amp; siap pakai</small>
                </div>
                <div class="spec-cell">
                    <span class="spec-k">FORMAT GAMBAR</span>
                    <strong class="spec-v">{{ ($staticMode ?? false) ? '4' : '6' }}</strong>
                    <small>{{ ($staticMode ?? false) ? 'JPG · PNG · WebP · BMP' : 'JPG · PNG · WebP · AVIF · GIF · BMP' }}</small>
                </div>
                <div class="spec-cell spec-cell-wide">
                    <span class="spec-k">PRIVASI &amp; KEAMANAN</span>
                    <strong class="spec-v-sm">Berkas Tidak Disimpan</strong>
                    <small>Pemrosesan instan tanpa daftar akun, bebas iklan, dan tanpa watermark tambahan.</small>
                </div>
            </aside>
        </div>

        {{-- COMMAND BAR: SEARCH + FILTER --}}
        <div class="frame command-bar reveal" style="--delay: 140ms">
            <label class="cmd-search" for="tool-search">
                <span class="cmd-prompt" aria-hidden="true">/</span>
                <input
                    type="search"
                    id="tool-search"
                    class="cmd-input"
                    placeholder="Cari instrumen... (ketik WebP, Merge, Split, Rotate, Resize)"
                    autocomplete="off"
                >
                <kbd class="cmd-kbd" aria-hidden="true">/</kbd>
            </label>

            <div class="filter-tabs" role="tablist" aria-label="Filter kategori">
                <button type="button" class="filter-tab is-active" data-filter="all">
                    Semua <span class="tab-count">{{ $totalTools }}</span>
                </button>
                @foreach ($groups as $gIdx => $group)
                    <button type="button" class="filter-tab" data-filter="{{ $group['id'] }}">
                        {{ $group['title'] }} <span class="tab-count">{{ count($group['tools']) }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ARCHITECTURAL EXPOSED-GRID CATALOG --}}
    <section class="directory-band">
        <div class="frame">
            @foreach ($groups as $gIdx => $group)
                <div class="chapter-block" data-group="{{ $group['id'] }}">
                    <header class="chapter-head reveal">
                        <div class="chapter-meta">
                            <span class="chapter-num">[ {{ $chapterNumbers[$gIdx] ?? '0'.($gIdx + 1) }} ]</span>
                            <h2>{{ $group['title'] }}</h2>
                        </div>
                        <p class="chapter-desc">{{ $group['subtitle'] }}</p>
                    </header>

                    <div class="matrix-grid" data-spotlight-grid>
                        @foreach ($group['tools'] as $tool)
                            @php $globalIndex++; @endphp
                            <a
                                href="{{ route('tools.show', $tool['slug']) }}"
                                class="matrix-cell reveal"
                                style="--delay: {{ min($globalIndex * 35, 350) }}ms"
                                data-tool-card
                                data-category="{{ $group['id'] }}"
                                data-keywords="{{ strtolower($tool['name'].' '.$tool['short_desc'].' '.$tool['slug']) }}"
                            >
                                <div class="cell-head">
                                    <span class="cell-num">{{ str_pad((string) $globalIndex, 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="cell-tags">
                                        @if ($tool['badge'])
                                            <span class="cell-tag">{{ strtoupper($tool['badge']) }}</span>
                                        @endif
                                        <span class="cell-arrow" aria-hidden="true">&#8599;</span>
                                    </div>
                                </div>

                                <div class="cell-art">
                                    @include('partials.tool-icon', ['name' => $tool['icon']])
                                </div>

                                <div class="cell-body">
                                    <h3 class="cell-title">{{ $tool['name'] }}</h3>
                                    <p class="cell-desc">{{ $tool['short_desc'] }}</p>
                                </div>

                                <div class="cell-foot">
                                    <span class="cell-engine">{{ strtoupper(str_replace('-', ' ', $tool['engine'])) }}</span>
                                    <span class="cell-open">Buka Workspace</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="empty-state" id="empty-search" hidden>
                <span class="empty-code">00 MATCH</span>
                <p>Tidak ada instrumen yang cocok dengan kata kuncimu.</p>
                <button type="button" class="btn-editorial" id="reset-search">Reset Pencarian</button>
            </div>
        </div>
    </section>
@endsection
