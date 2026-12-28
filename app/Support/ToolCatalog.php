<?php

namespace App\Support;

class ToolCatalog
{
    /**
     * Daftar kategori tools.
     *
     * @return array<string, array{id: string, title: string, subtitle: string}>
     */
    public static function categories(): array
    {
        return [
            'image-tools' => [
                'id' => 'image-tools',
                'title' => 'Konversi & Optimasi Gambar',
                'subtitle' => 'Ubah format, kompres kualitas, dan resize satu atau banyak gambar sekaligus.',
            ],
            'to-pdf' => [
                'id' => 'to-pdf',
                'title' => 'Konversi PDF',
                'subtitle' => 'Render halaman PDF menjadi gambar HD atau susun koleksi foto menjadi dokumen PDF.',
            ],
            'manage-pdf' => [
                'id' => 'manage-pdf',
                'title' => 'Kelola & Edit PDF',
                'subtitle' => 'Susun visual per halaman, gabungkan, pisahkan, atau putar dokumen PDF secara instan.',
            ],
        ];
    }

    /**
     * Daftar lengkap seluruh tool beserta konfigurasi preset dan tampilan.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'image-converter' => [
                'slug' => 'image-converter',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'Image Converter',
                'short_desc' => 'Konversi antar JPG, PNG, WebP, AVIF, GIF & BMP. Mendukung batch ZIP.',
                'hero_desc' => 'Ubah format satu atau hingga 20 gambar sekaligus dengan kontrol kualitas, warna latar, dan resize.',
                'badge' => 'Populer',
                'color' => 'blue',
                'icon' => 'image-convert',
                'accept' => '.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih File Gambar',
                'upload_hint' => 'JPG, PNG, WebP, GIF, BMP, AVIF • Maks 20 file (20 MB/file)',
                'action_label' => 'Konversi Gambar',
                'loading_label' => 'Mengonversi gambar...',
                'defaults' => [
                    'format' => 'webp',
                    'quality' => 85,
                    'highlight_resize' => false,
                ],
                'steps' => [
                    ['title' => 'Unggah Gambar', 'desc' => 'Pilih, tarik, atau paste (Ctrl+V) satu maupun beberapa gambar.'],
                    ['title' => 'Pilih Format & Opsi', 'desc' => 'Tentukan format tujuan (WebP, JPG, PNG, AVIF), kualitas, atau resize.'],
                    ['title' => 'Unduh Hasil Instan', 'desc' => 'File langsung terunduh (otomatis ZIP jika lebih dari 1 gambar).'],
                ],
            ],
            'png-to-jpg' => [
                'slug' => 'png-to-jpg',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'PNG ke JPG',
                'short_desc' => 'Ubah PNG transparan menjadi JPG lebih ringan dengan warna latar custom.',
                'hero_desc' => 'Konversi gambar PNG ke format JPG berkualitas tinggi lengkap dengan pengatur warna background.',
                'badge' => null,
                'color' => 'orange',
                'icon' => 'png-jpg',
                'accept' => '.png,.webp,.gif,.jpg,.jpeg,image/*',
                'upload_label' => 'Pilih File PNG',
                'upload_hint' => 'Fokus PNG (juga mendukung format gambar lain) • Maks 20 file',
                'action_label' => 'Konversi ke JPG',
                'loading_label' => 'Mengonversi ke JPG...',
                'defaults' => [
                    'format' => 'jpg',
                    'quality' => 88,
                    'highlight_resize' => false,
                ],
                'steps' => [
                    ['title' => 'Unggah PNG', 'desc' => 'Pilih satu atau banyak file PNG dari perangkatmu.'],
                    ['title' => 'Atur Kualitas & Latar', 'desc' => 'Pilih warna latar untuk menggantikan area transparan (default putih).'],
                    ['title' => 'Unduh JPG', 'desc' => 'Klik konversi dan hasil JPG langsung siap dipakai.'],
                ],
            ],
            'jpg-to-png' => [
                'slug' => 'jpg-to-png',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'JPG ke PNG',
                'short_desc' => 'Ubah foto JPG menjadi format PNG lossless yang tajam untuk desain.',
                'hero_desc' => 'Konversi gambar JPG/JPEG ke PNG lossless tanpa artefak kompresi tambahan.',
                'badge' => null,
                'color' => 'teal',
                'icon' => 'jpg-png',
                'accept' => '.jpg,.jpeg,.webp,.bmp,.png,image/*',
                'upload_label' => 'Pilih File JPG',
                'upload_hint' => 'JPG / JPEG (dan format gambar lain) • Maks 20 file',
                'action_label' => 'Konversi ke PNG',
                'loading_label' => 'Mengonversi ke PNG...',
                'defaults' => [
                    'format' => 'png',
                    'quality' => 80,
                    'highlight_resize' => false,
                ],
                'steps' => [
                    ['title' => 'Unggah JPG', 'desc' => 'Masukkan satu atau beberapa foto JPG ke kotak unggah.'],
                    ['title' => 'Sesuaikan Opsi', 'desc' => 'Atur tingkat kompresi PNG atau ubah ukuran piksel jika diperlukan.'],
                    ['title' => 'Unduh PNG', 'desc' => 'Dapatkan hasil PNG berkualitas tinggi dalam hitungan detik.'],
                ],
            ],
            'image-to-webp' => [
                'slug' => 'image-to-webp',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'Image ke WebP',
                'short_desc' => 'Kompres gambar ke format WebP modern hingga 70% lebih kecil untuk web.',
                'hero_desc' => 'Ubah PNG atau JPG menjadi WebP modern yang super ringan namun tetap tajam dan mendukung transparansi.',
                'badge' => 'Ringan',
                'color' => 'emerald',
                'icon' => 'webp',
                'accept' => '.jpg,.jpeg,.png,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih Gambar untuk WebP',
                'upload_hint' => 'PNG, JPG, GIF, BMP, AVIF • Transparansi tetap terjaga',
                'action_label' => 'Konversi ke WebP',
                'loading_label' => 'Mengonversi ke WebP...',
                'defaults' => [
                    'format' => 'webp',
                    'quality' => 82,
                    'highlight_resize' => false,
                ],
                'steps' => [
                    ['title' => 'Pilih Gambar', 'desc' => 'Tarik gambar PNG atau JPG yang ingin dioptimalkan untuk web.'],
                    ['title' => 'Atur Kualitas WebP', 'desc' => 'Kualitas 80–85% biasanya memberi keseimbangan ukuran & ketajaman terbaik.'],
                    ['title' => 'Unduh WebP', 'desc' => 'Lihat persentase penghematan ukuran file langsung setelah selesai.'],
                ],
            ],
            'compress-resize' => [
                'slug' => 'compress-resize',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'Kompres & Resize',
                'short_desc' => 'Perkecil ukuran file & bandingkan ketajaman Asli vs Hasil secara live ala Squoosh.',
                'hero_desc' => 'Kurangi ukuran gambar dengan preview Before/After real-time, slider kualitas, dan ubah dimensi piksel presisi.',
                'badge' => null,
                'color' => 'purple',
                'icon' => 'resize',
                'accept' => '.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih Gambar untuk Kompres',
                'upload_hint' => 'Semua format gambar • Preview Before/After live + Ctrl+V',
                'action_label' => 'Kompres & Unduh',
                'loading_label' => 'Memproses gambar...',
                'defaults' => [
                    'format' => 'webp',
                    'quality' => 75,
                    'highlight_resize' => true,
                    'studio_mode' => 'compare',
                ],
                'steps' => [
                    ['title' => 'Unggah Gambar', 'desc' => 'Pilih, tarik, atau Ctrl+V gambar untuk membuka meja perbandingan live.'],
                    ['title' => 'Geser Kualitas & Preview', 'desc' => 'Geser pemisah Asli vs Hasil dan atur lebar/kualitas hingga pas di mata.'],
                    ['title' => 'Unduh Hasil Ringan', 'desc' => 'Gambar otomatis diperkecil dengan rasio aspek tetap terjaga.'],
                ],
            ],
            'crop-image' => [
                'slug' => 'crop-image',
                'category' => 'image-tools',
                'engine' => 'image',
                'name' => 'Crop & Putar Gambar',
                'short_desc' => 'Potong rasio bebas, 1:1, 16:9, 4:5, atau pas foto 3×4 & 4×6 plus putar/flip visual.',
                'hero_desc' => 'Crop gambar secara interaktif dengan preset pas foto & media sosial, putar 90°, flip, dan bandingkan hasilnya live.',
                'badge' => 'Baru',
                'color' => 'orange',
                'icon' => 'crop-img',
                'accept' => '.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih Gambar untuk Crop',
                'upload_hint' => 'JPG, PNG, WebP, AVIF • Rasio 1:1, 16:9, 4:5, 3×4, 4×6 Pas Foto',
                'action_label' => 'Crop & Simpan Gambar',
                'loading_label' => 'Memotong & menyimpan...',
                'defaults' => [
                    'format' => 'png',
                    'quality' => 92,
                    'highlight_resize' => false,
                    'studio_mode' => 'crop',
                ],
                'steps' => [
                    ['title' => 'Unggah atau Paste', 'desc' => 'Tarik foto atau tekan Ctrl+V untuk langsung masuk ke kanvas crop visual.'],
                    ['title' => 'Pilih Rasio & Sesuaikan', 'desc' => 'Gunakan preset 1:1, 16:9, 3×4, 4×6 atau tarik sudut frame, lalu putar/flip bila perlu.'],
                    ['title' => 'Cek & Unduh', 'desc' => 'Pindah ke tab Bandingkan untuk cek ukuran file, lalu simpan hasil presisi.'],
                ],
            ],
            'watermark-image' => [
                'slug' => 'watermark-image',
                'category' => 'image-tools',
                'engine' => 'watermark-image',
                'name' => 'Watermark Gambar & KTP',
                'short_desc' => 'Stempel teks miring berulang anti-crop (ala KTP) atau logo PNG pada PNG, JPG, JPEG & WebP.',
                'hero_desc' => 'Lindungi foto KTP, dokumen, atau karya dengan stempel teks miring berulang + tanggal otomatis maupun logo PNG — diproses privat di browser.',
                'badge' => 'Baru',
                'color' => 'red',
                'icon' => 'watermark-img',
                'accept' => '.png,.jpg,.jpeg,.webp,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih Foto / Gambar (PNG / JPG)',
                'upload_hint' => 'PNG, JPG, JPEG, WebP • Diproses privat di browser (aman untuk KTP) + batch ZIP + Ctrl+V',
                'action_label' => 'Terapkan & Unduh Gambar',
                'loading_label' => 'Menerapkan watermark gambar...',
                'defaults' => [
                    'text' => 'HANYA UNTUK VERIFIKASI',
                    'format' => 'jpg',
                    'quality' => 92,
                ],
                'steps' => [
                    ['title' => 'Unggah atau Paste Foto', 'desc' => 'Pilih 1 hingga 20 foto (PNG, JPG, JPEG, WebP) atau tempel langsung pakai Ctrl+V.'],
                    ['title' => 'Atur Stempel Miring / Logo', 'desc' => 'Ketik teks, aktifkan tanggal otomatis, atur sudut miring & jarak baris (atau tambah logo PNG) sambil lihat preview live.'],
                    ['title' => 'Unduh Hasil / ZIP', 'desc' => '1 foto langsung terunduh; banyak foto sekaligus otomatis dikemas menjadi satu arsip ZIP.'],
                ],
            ],
            'pdf-to-image' => [
                'slug' => 'pdf-to-image',
                'category' => 'to-pdf',
                'engine' => 'pdf-to-image',
                'name' => 'PDF ke Gambar',
                'short_desc' => 'Render halaman PDF menjadi PNG, JPG, atau WebP resolusi HD (hingga 216 DPI).',
                'hero_desc' => 'Pratinjau visual setiap halaman PDF, pilih halaman yang diinginkan, lalu ekspor menjadi PNG, JPG, atau WebP tajam.',
                'badge' => 'Baru',
                'color' => 'red',
                'icon' => 'pdf-img',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Render resolusi tinggi (1× / 2× / 3×)',
                'action_label' => 'Ekspor ke Gambar',
                'loading_label' => 'Merender halaman PDF...',
                'defaults' => [
                    'format' => 'png',
                    'scale' => 2,
                    'quality' => 92,
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Masukkan dokumen PDF; setiap halaman langsung tampil sebagai thumbnail visual.'],
                    ['title' => 'Pilih Halaman & DPI', 'desc' => 'Klik halaman yang ingin diekspor, lalu atur format (PNG/JPG/WebP) dan ketajaman.'],
                    ['title' => 'Unduh Gambar / ZIP', 'desc' => '1 halaman langsung terunduh sebagai gambar; banyak halaman otomatis dikemas ZIP.'],
                ],
            ],
            'pdf-to-text' => [
                'slug' => 'pdf-to-text',
                'category' => 'to-pdf',
                'engine' => 'pdf-to-text',
                'name' => 'PDF ke Teks',
                'short_desc' => 'Ekstrak teks dari dokumen PDF per halaman — langsung salin 1-klik atau unduh .TXT / .MD.',
                'hero_desc' => 'Ambil isi teks dari PDF secara rapi dengan rekonstruksi baris & paragraf, lalu salin ke clipboard atau ekspor ke file .txt / .md.',
                'badge' => 'Baru',
                'color' => 'teal',
                'icon' => 'pdf-txt',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Langsung tampil di layar untuk 1-klik Copy atau unduh .TXT/.MD',
                'action_label' => 'Unduh File Teks',
                'loading_label' => 'Mengekstrak teks PDF...',
                'defaults' => [
                    'format' => 'txt',
                    'output_name' => 'extracted-text',
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Teks otomatis diekstrak dan ditampilkan langsung di layar beserta jumlah kata & karakter.'],
                    ['title' => 'Pilih Halaman & Format', 'desc' => 'Klik thumbnail untuk memilih halaman tertentu, atur pemisah halaman, dan pilih format .TXT atau .MD.'],
                    ['title' => 'Salin atau Unduh', 'desc' => 'Klik Salin Teks untuk langsung paste, atau tekan Unduh untuk menyimpan sebagai dokumen teks.'],
                ],
            ],
            'images-to-pdf' => [
                'slug' => 'images-to-pdf',
                'category' => 'to-pdf',
                'engine' => 'image-to-pdf',
                'name' => 'Images ke PDF',
                'short_desc' => 'Gabungkan banyak gambar (PNG, JPG, WebP, AVIF) menjadi 1 dokumen PDF.',
                'hero_desc' => 'Susun urutan gambar sesukamu, pilih ukuran kertas A4/F4/Fit, dan ekspor menjadi satu file PDF rapi.',
                'badge' => 'Populer',
                'color' => 'red',
                'icon' => 'img-pdf',
                'accept' => '.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*',
                'upload_label' => 'Pilih File Gambar',
                'upload_hint' => 'JPG, PNG, WebP, GIF, BMP, AVIF • Hingga 30 halaman',
                'action_label' => 'Buat File PDF',
                'loading_label' => 'Menyusun PDF...',
                'defaults' => [
                    'page_size' => 'a4',
                    'orientation' => 'auto',
                    'margin' => 'small',
                    'quality' => 88,
                    'output_name' => 'images-to-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah & Urutkan', 'desc' => 'Tambahkan gambar lalu geser atau klik ↑↓ untuk mengatur urutan halaman.'],
                    ['title' => 'Atur Layout PDF', 'desc' => 'Pilih ukuran kertas (A4, F4, Letter, Fit), orientasi, dan margin.'],
                    ['title' => 'Unduh PDF', 'desc' => 'Semua gambar digabung jadi satu dokumen PDF siap cetak.'],
                ],
            ],
            'jpg-to-pdf' => [
                'slug' => 'jpg-to-pdf',
                'category' => 'to-pdf',
                'engine' => 'image-to-pdf',
                'name' => 'JPG ke PDF',
                'short_desc' => 'Ubah foto atau dokumen scan JPG menjadi file PDF dalam hitungan detik.',
                'hero_desc' => 'Konversi foto kamera maupun hasil scan JPG menjadi dokumen PDF dengan orientasi otomatis.',
                'badge' => null,
                'color' => 'rose',
                'icon' => 'jpg-pdf',
                'accept' => '.jpg,.jpeg,image/jpeg',
                'upload_label' => 'Pilih File JPG',
                'upload_hint' => 'JPG / JPEG • Auto-rotasi EXIF aktif agar foto HP tidak miring',
                'action_label' => 'Ubah JPG ke PDF',
                'loading_label' => 'Membuat PDF dari JPG...',
                'defaults' => [
                    'page_size' => 'a4',
                    'orientation' => 'auto',
                    'margin' => 'small',
                    'quality' => 88,
                    'output_name' => 'jpg-to-pdf',
                ],
                'steps' => [
                    ['title' => 'Pilih Foto JPG', 'desc' => 'Unggah satu atau banyak foto JPG sekaligus.'],
                    ['title' => 'Susun Halaman', 'desc' => 'Urutkan foto dan pilih ukuran kertas A4, F4, atau pas gambar (Fit).'],
                    ['title' => 'Simpan PDF', 'desc' => 'Klik tombol buat dan file PDF otomatis terunduh.'],
                ],
            ],
            'png-to-pdf' => [
                'slug' => 'png-to-pdf',
                'category' => 'to-pdf',
                'engine' => 'image-to-pdf',
                'name' => 'PNG ke PDF',
                'short_desc' => 'Konversi tangkapan layar & desain PNG menjadi dokumen PDF bersih.',
                'hero_desc' => 'Gabungkan gambar PNG atau screenshot menjadi dokumen PDF dengan latar belakang putih bersih.',
                'badge' => null,
                'color' => 'pink',
                'icon' => 'png-pdf',
                'accept' => '.png,image/png',
                'upload_label' => 'Pilih File PNG',
                'upload_hint' => 'PNG • Area transparan otomatis rapi di atas latar putih',
                'action_label' => 'Ubah PNG ke PDF',
                'loading_label' => 'Membuat PDF dari PNG...',
                'defaults' => [
                    'page_size' => 'fit',
                    'orientation' => 'auto',
                    'margin' => 'none',
                    'quality' => 92,
                    'output_name' => 'png-to-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah PNG', 'desc' => 'Masukkan screenshot atau desain PNG yang ingin dijadikan PDF.'],
                    ['title' => 'Pilih Ukuran', 'desc' => 'Default mode Fit menjaga proporsi screenshot tanpa terpotong.'],
                    ['title' => 'Unduh PDF', 'desc' => 'Dapatkan dokumen PDF jernih dalam sekejap.'],
                ],
            ],
            'compress-pdf' => [
                'slug' => 'compress-pdf',
                'category' => 'manage-pdf',
                'engine' => 'compress-pdf',
                'name' => 'Compress PDF',
                'short_desc' => 'Perkecil ukuran PDF secara drastis atau tembak target ukuran (mis. ≤ 500 KB / 1 MB).',
                'hero_desc' => 'Kompres file PDF gemuk menjadi ringan dengan preset cepat, mode Grayscale, atau pencarian otomatis sesuai target ukuran KB/MB.',
                'badge' => 'Populer',
                'color' => 'red',
                'icon' => 'compress-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Mendukung target ukuran otomatis (200 KB / 500 KB / 1 MB)',
                'action_label' => 'Kompres PDF',
                'loading_label' => 'Mengompres PDF...',
                'defaults' => [
                    'preset' => 'balanced',
                    'quality' => 74,
                    'dpi' => 115,
                    'output_name' => 'compressed-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Pilih file PDF berukuran besar untuk melihat ukuran awal & preview halamannya.'],
                    ['title' => 'Pilih Level / Target', 'desc' => 'Pakai preset cepat, aktifkan Grayscale, atau masukkan target ukuran maksimal (mis. 500 KB).'],
                    ['title' => 'Unduh PDF Ringan', 'desc' => 'Bandingkan ukuran sebelum vs sesudah di meter visual dan unduh hasilnya instan.'],
                ],
            ],
            'organize-pdf' => [
                'slug' => 'organize-pdf',
                'category' => 'manage-pdf',
                'engine' => 'organize-pdf',
                'name' => 'Atur Halaman PDF',
                'short_desc' => 'Susun ulang urutan, putar per halaman, duplikat, atau hapus halaman PDF secara visual.',
                'hero_desc' => 'Kelola setiap halaman PDF lewat grid thumbnail visual: drag-and-drop urutan, putar masing-masing halaman, duplikat, atau hapus yang tidak perlu.',
                'badge' => 'Baru',
                'color' => 'crimson',
                'icon' => 'organize-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Preview thumbnail visual per halaman',
                'action_label' => 'Simpan PDF Baru',
                'loading_label' => 'Menyusun ulang PDF...',
                'defaults' => [
                    'output_name' => 'organized-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah Dokumen', 'desc' => 'Masukkan file PDF untuk melihat seluruh halamannya dalam grid thumbnail.'],
                    ['title' => 'Edit Visual', 'desc' => 'Seret halaman untuk pindah urutan, klik putar ↺/↻, duplikat, atau hapus halaman.'],
                    ['title' => 'Simpan Hasil', 'desc' => 'Ekspor dokumen PDF baru dengan struktur persis seperti preview visualmu.'],
                ],
            ],
            'merge-pdf' => [
                'slug' => 'merge-pdf',
                'category' => 'manage-pdf',
                'engine' => 'merge-pdf',
                'name' => 'Merge PDF',
                'short_desc' => 'Satukan beberapa dokumen PDF menjadi satu file utuh sesuai urutan.',
                'hero_desc' => 'Gabungkan 2 hingga 20 file PDF menjadi satu dokumen dengan ukuran dan orientasi tiap halaman tetap utuh.',
                'badge' => 'Populer',
                'color' => 'crimson',
                'icon' => 'merge-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih File PDF',
                'upload_hint' => 'Minimal 2 file PDF • Mendukung penuh PDF 1.0 – 2.0',
                'action_label' => 'Gabungkan PDF',
                'loading_label' => 'Menggabungkan PDF...',
                'defaults' => [
                    'output_name' => 'merged-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Pilih minimal 2 file PDF yang ingin digabungkan.'],
                    ['title' => 'Atur Urutan', 'desc' => 'Seret kartu file atau gunakan panah ↑↓ untuk mengubah urutan.'],
                    ['title' => 'Unduh Hasil', 'desc' => 'Klik Gabungkan PDF dan file hasil langsung terunduh.'],
                ],
            ],
            'split-pdf' => [
                'slug' => 'split-pdf',
                'category' => 'manage-pdf',
                'engine' => 'split-pdf',
                'name' => 'Split & Ekstrak PDF',
                'short_desc' => 'Klik langsung thumbnail halaman atau ketik rentang (1-3, 5) untuk ekstrak / pecah ke ZIP.',
                'hero_desc' => 'Lihat preview halaman PDF, klik halaman yang ingin diambil atau pecah semua halaman menjadi file terpisah di dalam ZIP.',
                'badge' => null,
                'color' => 'indigo',
                'icon' => 'split-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih 1 File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Klik thumbnail atau ketik rentang halaman',
                'action_label' => 'Proses Split PDF',
                'loading_label' => 'Memisahkan halaman PDF...',
                'defaults' => [
                    'mode' => 'extract',
                    'ranges' => '1',
                    'output_name' => 'split-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah 1 PDF', 'desc' => 'Seluruh halaman PDF langsung ditampilkan sebagai preview visual.'],
                    ['title' => 'Klik Halaman', 'desc' => 'Klik kartu halaman yang diinginkan (otomatis mengisi rentang) atau pilih pecah ke ZIP.'],
                    ['title' => 'Unduh Hasil', 'desc' => 'Unduh PDF hasil ekstrak atau arsip ZIP berisi semua halaman.'],
                ],
            ],
            'rotate-pdf' => [
                'slug' => 'rotate-pdf',
                'category' => 'manage-pdf',
                'engine' => 'rotate-pdf',
                'name' => 'Rotate PDF',
                'short_desc' => 'Putar halaman PDF miring 90°, 180°, atau 270° dengan preview orientasi langsung.',
                'hero_desc' => 'Perbaiki orientasi halaman PDF hasil scan yang terbalik atau miring — lihat preview rotasi secara langsung sebelum diunduh.',
                'badge' => null,
                'color' => 'sky',
                'icon' => 'rotate-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih 1 File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Preview orientasi halaman secara langsung',
                'action_label' => 'Putar Halaman PDF',
                'loading_label' => 'Memutar halaman PDF...',
                'defaults' => [
                    'angle' => 90,
                    'ranges' => '',
                    'output_name' => 'rotated-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Halaman PDF langsung muncul di meja preview.'],
                    ['title' => 'Pilih Sudut & Halaman', 'desc' => 'Pilih sudut putar 90°/180°/270° dan klik halaman tertentu (atau semua) sambil melihat preview live.'],
                    ['title' => 'Unduh PDF Baru', 'desc' => 'Orientasi halaman tersimpan permanen pada file PDF baru.'],
                ],
            ],
            'watermark-pdf' => [
                'slug' => 'watermark-pdf',
                'category' => 'manage-pdf',
                'engine' => 'watermark-pdf',
                'name' => 'Watermark & Nomor Halaman',
                'short_desc' => 'Tempel teks watermark (diagonal / ubin anti-crop) & penomoran halaman otomatis pada PDF.',
                'hero_desc' => 'Tambahkan cap watermark transparan dan/atau nomor halaman vektor otomatis dengan preview langsung di setiap halaman PDF.',
                'badge' => 'Baru',
                'color' => 'red',
                'icon' => 'watermark-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih 1 File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Teks vektor tajam + opsi lewati halaman sampul',
                'action_label' => 'Terapkan ke PDF',
                'loading_label' => 'Menerapkan watermark & nomor...',
                'defaults' => [
                    'text' => 'CONFIDENTIAL',
                    'layout' => 'diagonal',
                    'font_size' => 44,
                    'opacity' => 24,
                    'color' => '#E53935',
                    'output_name' => 'watermarked-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah PDF', 'desc' => 'Masukkan dokumen PDF untuk menampilkan pratinjau halaman secara langsung.'],
                    ['title' => 'Atur Watermark / Nomor', 'desc' => 'Ketik teks watermark (diagonal atau pola ubin), atur warna/opasitas, dan aktifkan nomor halaman bila perlu.'],
                    ['title' => 'Unduh PDF Vektor', 'desc' => 'Hasil disimpan sebagai teks vektor tajam tanpa memperbesar ukuran file.'],
                ],
            ],
            'sign-pdf' => [
                'slug' => 'sign-pdf',
                'category' => 'manage-pdf',
                'engine' => 'sign-pdf',
                'name' => 'Tanda Tangan PDF',
                'short_desc' => 'Gambar tanda tangan langsung atau unggah PNG (hapus latar putih otomatis), lalu seret ke halaman PDF.',
                'hero_desc' => 'Buat tanda tangan digital atau unggah foto tanda tangan, tempatkan & ubah ukurannya secara visual di halaman PDF mana saja.',
                'badge' => 'Baru',
                'color' => 'crimson',
                'icon' => 'sign-pdf',
                'accept' => '.pdf,application/pdf',
                'upload_label' => 'Pilih 1 File PDF',
                'upload_hint' => 'PDF 1.0 – 2.0 • Gambar langsung pakai mouse/touchpad atau unggah gambar TTD',
                'action_label' => 'Simpan PDF Bertanda Tangan',
                'loading_label' => 'Menyematkan tanda tangan...',
                'defaults' => [
                    'output_name' => 'signed-pdf',
                ],
                'steps' => [
                    ['title' => 'Unggah Dokumen PDF', 'desc' => 'Halaman PDF langsung ditampilkan dalam ukuran penuh siap ditandatangani.'],
                    ['title' => 'Buat & Tempel TTD', 'desc' => 'Gambar tanda tangan di kanvas atau unggah gambar TTD, lalu seret & atur ukurannya di atas halaman.'],
                    ['title' => 'Unduh PDF Final', 'desc' => 'Tanda tangan tersimpan rapi dan permanen di posisi persis seperti pratinjaumu.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /**
     * @return array<int, array{id: string, title: string, subtitle: string, tools: array<int, array<string, mixed>>}>
     */
    public static function grouped(): array
    {
        $tools = self::all();
        $result = [];

        foreach (self::categories() as $catId => $category) {
            $category['tools'] = array_values(array_filter(
                $tools,
                fn (array $tool): bool => $tool['category'] === $catId
            ));
            $result[] = $category;
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function related(string $currentSlug, int $limit = 4): array
    {
        $all = self::all();
        $current = $all[$currentSlug] ?? null;
        unset($all[$currentSlug]);

        $sorted = array_values($all);
        usort($sorted, function (array $a, array $b) use ($current): int {
            $aSameEngine = $current && $a['engine'] === $current['engine'] ? 1 : 0;
            $bSameEngine = $current && $b['engine'] === $current['engine'] ? 1 : 0;

            return $aSameEngine <=> $bSameEngine;
        });

        return array_slice($sorted, 0, $limit);
    }
}
