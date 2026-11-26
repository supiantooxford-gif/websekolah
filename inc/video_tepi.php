<?php
/**
 * KOTAK VIDEO YOUTUBE YANG MENGAPUNG DI KANAN TEKS — halaman "Sejarah" (v1.20.0).
 *
 * Permintaan pemilik (tangkapan layar halaman Sejarah yang diberi kotak merah di kanan teks):
 * *"Pada bagian yang saya tandai warna merah buatkan tempat untuk upload thumbail youtube"*.
 *
 * Keputusan pemilik (JANGAN diubah tanpa bertanya):
 *   1. Thumbnail DIUNGGAH sendiri + tombol putar; videonya diputar pada POPUP (tetap di halaman).
 *   2. Kotak ini HANYA pada halaman Sejarah (`VIDEO_TEPI_SLUG`).
 *   3. Kotaknya MENGAPUNG di KANAN teks sehingga tulisan mengalir mengelilinginya.
 *
 * SATU SUMBER ATURAN = modul ini. Jangan menulis kunci `pengaturan` atau markup kotak sendiri di
 * `halaman.php` / `admin/menu.php`:
 *   - VIDEO_TEPI_SLUG      halaman yang memakai kotak (slug menu)
 *   - video_tepi_aktif()   apakah sebuah slug memakai kotak ini
 *   - video_tepi_setelan() nilai tersimpan (tautan, id YouTube, thumbnail, keterangan)
 *   - video_tepi_simpan()  menyimpan isian dari panel admin (+ unggah thumbnail lewat media proxy)
 *   - video_tepi_kotak()   markup kotak mengapung (string kosong bila videonya belum diisi)
 *   - video_tepi_dialog()  popup pemutar YouTube
 *
 * Penyimpanan memakai tabel `pengaturan` (TANPA perubahan skema): kunci
 * `video_tepi_youtube`, `video_tepi_thumb` (URL media proxy), `video_tepi_judul`.
 * Yang disimpan hanya URL CDN hasil `media_upload()` — berkasnya tidak pernah disimpan di disk.
 */
declare(strict_types=1);

/** Halaman yang memakai kotak video (keputusan pemilik: HANYA halaman Sejarah). */
const VIDEO_TEPI_SLUG = 'sejarah';

/** Keterangan bawaan saat pemilik tidak mengisi "Keterangan Video". */
const VIDEO_TEPI_JUDUL_BAWAAN = 'Video Madrasah';

/** Apakah halaman (slug) memakai kotak video mengapung ini? */
function video_tepi_aktif(string $slug): bool
{
    return trim($slug) === VIDEO_TEPI_SLUG;
}

/**
 * Nilai kotak video yang tersimpan.
 *
 * @return array{tautan:string,yt:string,thumb:string,gambar:string,judul:string,ada:bool,bawaan_yt:bool}
 *   `ada`   = tautan YouTube sudah sah → kotak ditampilkan
 *   `gambar`= thumbnail unggahan, atau thumbnail bawaan YouTube bila belum diunggah
 */
function video_tepi_setelan(): array
{
    $tautan = trim(pengaturan('video_tepi_youtube'));
    $yt = youtube_id($tautan);
    $thumb = trim(pengaturan('video_tepi_thumb'));
    $judul = trim(pengaturan('video_tepi_judul'));
    return [
        'tautan' => $tautan,
        'yt' => $yt,
        'thumb' => $thumb,
        'gambar' => $thumb !== '' ? $thumb : ($yt !== '' ? 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' : ''),
        'judul' => $judul !== '' ? $judul : VIDEO_TEPI_JUDUL_BAWAAN,
        'ada' => $yt !== '',
        'bawaan_yt' => $thumb === '',
    ];
}

/** Apakah kotak video sudah diisi (tautan YouTube sah)? Dipakai halaman publik & panel. */
function video_tepi_ada(): bool
{
    return youtube_id(trim(pengaturan('video_tepi_youtube'))) !== '';
}

/**
 * Simpan isian kotak video dari panel admin (formulir `aksi=video_tepi`).
 *
 * Tautan kosong = kotak video DIHAPUS (thumbnail yang tersimpan tetap dibiarkan, jadi bila tautan
 * diisi lagi gambarnya tidak perlu diunggah ulang). Tautan yang tidak dikenali sebagai YouTube
 * ditolak dan TIDAK ada yang berubah. Unggahan thumbnail memakai `unggah_gambar()` (media proxy);
 * bila gagal, seluruh isian dibatalkan supaya tampilan tidak setengah berubah.
 *
 * @return array{pesan:string,galat:bool}
 */
function video_tepi_simpan(array $post): array
{
    $tautan = trim((string) ($post['video_tepi_youtube'] ?? ''));
    $judul = potong(trim((string) ($post['video_tepi_judul'] ?? '')), 120, '');
    $yt = youtube_id($tautan);
    if ($tautan !== '' && $yt === '') {
        return [
            'pesan' => 'Tautan YouTube tidak dikenali. Tempelkan alamat videonya (mis. https://www.youtube.com/watch?v=… atau https://youtu.be/…).',
            'galat' => true,
        ];
    }

    // ---- thumbnail: centang hapus → kosongkan; ada berkas baru → unggah; tidak ada → tetap ----
    $thumb = trim(pengaturan('video_tepi_thumb'));
    $catatan = [];
    if (!empty($post['video_tepi_thumb_hapus'])) {
        $thumb = '';
        $catatan[] = 'Thumbnail dihapus.';
    } else {
        $up = unggah_gambar('video_tepi_thumb', 'Thumbnail video');
        if (!empty($up['ok'])) {
            $thumb = (string) $up['url'];
            $catatan[] = 'Thumbnail diunggah.';
        } elseif (empty($up['kosong'])) {
            // Unggahan gagal → jangan simpan setengah-setengah.
            return ['pesan' => (string) ($up['pesan'] ?? 'Thumbnail gagal diunggah.'), 'galat' => true];
        }
    }

    pengaturan_set('video_tepi_youtube', $tautan);
    pengaturan_set('video_tepi_thumb', $thumb);
    pengaturan_set('video_tepi_judul', $judul);

    $pesan = $tautan === ''
        ? 'Kotak video dihapus dari halaman ' . VIDEO_TEPI_SLUG . '.'
        : 'Video YouTube disimpan.';
    return ['pesan' => trim($pesan . ' ' . implode(' ', $catatan)), 'galat' => false];
}

/**
 * Markup kotak video yang MENGAPUNG di kanan teks.
 *
 * Tanpa JavaScript tautannya membuka video di YouTube (tab baru) sehingga tidak pernah jalan
 * buntu; `initVideoTepi()` (assets/app.js) menangkap kliknya dan membuka popup pemutar.
 */
function video_tepi_kotak(): string
{
    $s = video_tepi_setelan();
    if (!$s['ada']) {
        return '';
    }
    $judul = $s['judul'];
    return '<div class="video-tepi" id="videoTepi">'
        . '<a class="video-tepi-tautan" href="https://www.youtube.com/watch?v=' . e($s['yt']) . '"'
        . ' target="_blank" rel="noopener noreferrer" data-video-tepi data-yt="' . e($s['yt']) . '"'
        . ' data-judul="' . e($judul) . '" aria-label="Putar video: ' . e($judul) . '">'
        . '<span class="video-tepi-gambar">'
        . '<img src="' . e($s['gambar']) . '" alt="Thumbnail video: ' . e($judul) . '" loading="lazy" decoding="async">'
        . '<span class="video-tepi-main" aria-hidden="true">' . ikon('youtube', 26) . '</span>'
        . '</span>'
        . '<span class="video-tepi-ket">' . e($judul) . '</span>'
        . '</a>'
        . '</div>';
}

/**
 * Popup pemutar video. `src` iframe sengaja KOSONG saat halaman dimuat dan baru diisi ketika
 * thumbnail diklik, lalu dikosongkan lagi saat popup ditutup supaya videonya berhenti.
 */
function video_tepi_dialog(): void
{
    $s = video_tepi_setelan();
    if (!$s['ada']) {
        return;
    }
    ?>
    <dialog id="dialogVideoTepi" class="dialog-pesan dialog-video" aria-labelledby="videoTepiJudul">
        <h3 id="videoTepiJudul"><?= ikon('youtube', 20) ?> <span id="videoTepiNama"><?= e($s['judul']) ?></span></h3>
        <div class="video-isi">
            <iframe id="videoTepiIsi" title="Pemutar video kegiatan" src="" allowfullscreen
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    loading="lazy"></iframe>
        </div>
        <p class="video-ket">Video ditayangkan dari kanal YouTube resmi madrasah.</p>
        <div class="aksi-form">
            <a class="tombol tombol-garis tombol-kecil" href="https://www.youtube.com/watch?v=<?= e($s['yt']) ?>"
               target="_blank" rel="noopener noreferrer">Buka di YouTube</a>
            <button type="button" class="tombol tombol-kecil" data-tutup-dialog>Tutup</button>
        </div>
    </dialog>
    <?php
}
