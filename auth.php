<?php
// auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

// Tentukan password bersama untuk seluruh akun di sini
define('SHARED_PASSWORD', 'bps12345');

/**
 * Normalisasi nilai role ke tiga peran standar internal:
 * - 'admin'      => Super Admin
 * - 'ketua_tim'  => Division Admin
 * - 'pegawai'    => Employee
 */
function normalize_role($role) {
    $r = strtolower(trim((string)$role));
    if (in_array($r, ['admin', 'super_admin', 'superadmin', 'super admin'], true)) {
        return 'admin';
    }
    if (in_array($r, ['ketua_tim', 'division_admin', 'divisionadmin', 'division admin', 'admin_divisi', 'admin divisi'], true)) {
        return 'ketua_tim';
    }
    return 'pegawai';
}

/**
 * Label tampilan manusiawi untuk tiap role RBAC
 */
function role_label($role) {
    switch (normalize_role($role)) {
        case 'admin':
            return 'Super Admin';
        case 'ketua_tim':
            return 'Admin Divisi';
        default:
            return 'Pegawai';
    }
}

/**
 * Cek apakah pengguna sudah login. Jika belum, lempar ke login.php
 */
function wajib_login() {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Ambil data user yang sedang aktif
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Ambil role ter-normalisasi milik user aktif
 */
function current_role() {
    $user = current_user();
    return normalize_role($user['role'] ?? 'pegawai');
}

function is_super_admin() {
    return current_user() !== null && current_role() === 'admin';
}

function is_division_admin() {
    return current_user() !== null && current_role() === 'ketua_tim';
}

function is_employee() {
    return current_user() !== null && current_role() === 'pegawai';
}

/**
 * Cek hak akses role
 */
function cek_role($roles = []) {
    wajib_login();
    $role_user = current_role();
    $allowed = array_map('normalize_role', (array)$roles);
    if (!in_array($role_user, $allowed, true)) {
        echo "<script>alert('Anda tidak memiliki izin untuk halaman ini!'); window.location.href='index.php';</script>";
        exit;
    }
}

/**
 * Normalisasi teks nama divisi (abaikan awalan 'Tim', spasi berlebih, dan kapitalisasi)
 */
function normalisasi_nama_divisi($nama) {
    $clean = strtolower(trim((string)$nama));
    $clean = preg_replace('/^tim\s+/i', '', $clean);
    $clean = preg_replace('/\s+/', ' ', $clean);
    return trim($clean);
}

/**
 * Buat slug sederhana dari teks
 */
function slug_dari_teks($teks) {
    $slug = strtolower(trim((string)$teks));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

/**
 * Cocokkan divisi akun user dengan nama modul / slug divisi
 */
function cocok_divisi($divisi_user, $nama_divisi_halaman, $slug_halaman = '') {
    $raw_user = trim((string)$divisi_user);
    if ($raw_user === '') {
        return false;
    }

    $bersih_user   = normalisasi_nama_divisi($raw_user);
    $bersih_target = normalisasi_nama_divisi($nama_divisi_halaman);

    if ($bersih_user !== '' && $bersih_user === $bersih_target) {
        return true;
    }

    $slug_user   = slug_dari_teks($raw_user);
    $slug_target = strtolower(trim((string)$slug_halaman));
    if ($slug_target !== '' && ($slug_user === $slug_target || slug_dari_teks($bersih_user) === $slug_target)) {
        return true;
    }

    // Pemetaan alias untuk variasi penamaan divisi bawaan di tabel users vs modul_layanan
    $alias_slug = [
        'keuangan'                => ['keuangan'],
        'kepegawaian'             => ['kepegawaian'],
        'administrasi-persuratan' => ['administrasi & persuratan', 'administrasi dan persuratan', 'administrasi', 'persuratan'],
        'pengadaan'               => ['pengadaan', 'pengadaan & bmn', 'pengadaan dan bmn'],
        'sakip'                   => ['sakip'],
        'rbzi'                    => ['reformasi birokrasi & zi', 'rb / zi', 'rb/zi', 'rbzi', 'zona integritas'],
        'ppid'                    => ['ppid satker', 'ppid'],
        'statistik-sektoral'      => ['statistik sektoral', 'sektoral'],
        'tim-ipds'                => ['tim it & jaringan', 'tim ipds & jaringan', 'it & jaringan', 'ipds & jaringan', 'ipds', 'tim-ipds'],
        'diseminasi-dokumentasi'  => ['diseminasi', 'diseminasi & dokumentasi', 'diseminasi dan dokumentasi', 'diseminasi-dokumentasi']
    ];

    if ($slug_target !== '' && isset($alias_slug[$slug_target])) {
        foreach ($alias_slug[$slug_target] as $alias) {
            if ($bersih_user === normalisasi_nama_divisi($alias) || strtolower($raw_user) === $alias) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Cek apakah user yang login boleh MENGAKSES (melihat) halaman divisi tertentu:
 * - Super Admin: semua divisi
 * - Employee: semua divisi (read-only)
 * - Division Admin: hanya divisi yang ditugaskan ke akunnya
 */
function boleh_akses_divisi($nama_divisi_halaman, $slug_halaman = '') {
    $user = current_user();
    if (!$user) return false;

    $role = current_role();
    if ($role === 'admin' || $role === 'pegawai') {
        return true;
    }

    if ($role === 'ketua_tim') {
        return cocok_divisi($user['divisi'] ?? '', $nama_divisi_halaman, $slug_halaman);
    }

    return false;
}

/**
 * Cek apakah user yang login punya hak akses KELOLA (CRUD) pada divisi tertentu
 * @param string $nama_divisi_halaman Nama divisi halaman yang sedang dibuka
 * @param string $slug_halaman Slug divisi (opsional untuk pencocokan akurat)
 * @return bool True jika boleh kelola, False jika tidak
 */
function boleh_kelola_divisi($nama_divisi_halaman, $slug_halaman = '') {
    $user = current_user();
    if (!$user) return false;

    $role = current_role();

    // 1. Super Admin selalu punya akses penuh ke semua divisi
    if ($role === 'admin') {
        return true;
    }

    // 2. Employee hanya boleh melihat (Read-Only)
    if ($role === 'pegawai') {
        return false;
    }

    // 3. Division Admin: cocokkan divisi user dengan divisi halaman yang dibuka
    if ($role === 'ketua_tim') {
        return cocok_divisi($user['divisi'] ?? '', $nama_divisi_halaman, $slug_halaman);
    }

    return false;
}

/**
 * Cari modul divisi yang terhubung dengan akun Division Admin
 */
function cari_modul_user($daftar_modul, $user = null) {
    $user = $user ?: current_user();
    if (!$user || empty($user['divisi']) || !is_array($daftar_modul)) {
        return null;
    }

    foreach ($daftar_modul as $modul) {
        if (cocok_divisi($user['divisi'], $modul['nama_modul'] ?? '', $modul['slug'] ?? '')) {
            return $modul;
        }
    }

    return null;
}
