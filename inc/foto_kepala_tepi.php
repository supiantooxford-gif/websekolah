<?php
/**
 * FOTO KEPALA MENGAPUNG DI KANAN TEKS — halaman "Sambutan Kepala Madrasah" (v1.21.0).
 *
 * Permintaan pemilik (tangkapan layar halaman Sambutan Kepala Madrasah yang diberi kotak merah
 * di kanan teks): *"Yang saya tandai warna merah tambahkan tempat untuk foto kepala madrasah"*.
 *
 * Keputusan (mengikuti pola kotak video di kanan teks halaman Sejarah, v1.20.0):
 *   1. Foto kepala yang dipakai adalah FOTO YANG SUDAH ADA (panel admin → Identitas Sekolah →
 *      "Foto Kepala …", kolom `sekolah.kepala_foto`). TIDAK ada unggahan kedua — satu foto, satu
 *      sumber data, supaya foto di beranda & di halaman Sambutan tidak pernah berbeda.
 *   2. Kotak foto ini HANYA pada halaman Sambutan (`FOTO_KEPALA_TEPI_SLUG`).
 *   3. Kotaknya MENGAPUNG di KANAN teks sehingga tulisan sambutan mengalir mengelilinginya.
 *
 * SATU SUMBER ATURAN = modul ini. Jangan menulis penanda markup/gaya kotak foto ini di
 * `halaman.php` / `admin/menu.php`:
 *   - FOTO_KEPALA_TEPI_SLUG        halaman yang memakai kotak foto (slug menu)
 *   - foto_kepala_tepi_aktif()     apakah sebuah slug memakai kotak ini
 *   - foto_kepala_tepi_ada()       fotonya sudah diunggah (kotak layak dicetak)
 *   - foto_kepala_tepi_kotak()     markup kotak mengapung (string kosong bila foto belum ada)
 *
 * TANPA perubahan skema & tanpa kunci `pengaturan` baru: seluruhnya membaca `sekolah`
 * (`kepala_foto`, `kepala`, `nip_kepala`). Berkas tetap dilayani dari media proxy apa adanya
 * (URL CDN) seperti foto kepala pada kartu Sambutan di beranda.
 */
declare(strict_types=1);

/** Halaman yang memakai kotak foto kepala (keputusan pemilik: HANYA halaman Sambutan). */
const FOTO_KEPALA_TEPI_SLUG = 'sambutan';

/** Apakah halaman (slug) memakai kotak foto kepala mengapung ini? */
function foto_kepala_tepi_aktif(string $slug): bool
{
    return trim($slug) === FOTO_KEPALA_TEPI_SLUG;
}

/** Apakah foto kepala sudah diunggah (kotak hanya dicetak bila fotonya ada)? */
function foto_kepala_tepi_ada(): bool
{
    return trim(foto_kepala()) !== '';
}

/** NIP kepala tanpa penanda kosong ("-", "–", "—") — dipakai keterangan di bawah foto. */
function foto_kepala_tepi_nip(): string
{
    $nip = trim(sek('nip_kepala'));
    return in_array($nip, ['-', '–', '—', '.'], true) ? '' : $nip;
}

/**
 * Markup kotak foto kepala yang MENGAPUNG di kanan teks.
 *
 * Dipanggil SEBELUM isi halaman supaya tulisan mengalir mengelilinginya, lalu ditutup
 * `.foto-kepala-tepi-tutup` setelah isi halaman (agar `.artikel` tetap membungkus kotaknya
 * walau isi sambutannya pendek). Tanpa JavaScript.
 */
function foto_kepala_tepi_kotak(): string
{
    $foto = trim(foto_kepala());
    if ($foto === '') {
        return '';
    }
    $nama = trim(sek('kepala'));
    $nip = foto_kepala_tepi_nip();
    $label = kepala_label();

    $alt = 'Foto ' . $label . ($nama !== '' ? ': ' . $nama : '');
    $keterangan = '<span class="foto-kepala-tepi-peran">' . e($label) . '</span>';
    if ($nama !== '') {
        $keterangan = '<strong class="foto-kepala-tepi-nama">' . e($nama) . '</strong>' . $keterangan;
    }
    if ($nip !== '') {
        $keterangan .= '<span class="foto-kepala-tepi-nip">NIP ' . e($nip) . '</span>';
    }

    return '<figure class="foto-kepala-tepi" id="fotoKepalaTepi">'
        . '<span class="foto-kepala-tepi-bingkai">'
        . '<img src="' . e($foto) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">'
        . '</span>'
        . '<figcaption class="foto-kepala-tepi-ket">' . $keterangan . '</figcaption>'
        . '</figure>';
}
