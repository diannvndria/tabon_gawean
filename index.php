<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/pegawai_helper.php';
wajib_login();

// Ambil data profil user yang sedang login
$user_login = current_user();
$role_user  = current_role(); // 'admin' (Super Admin), 'ketua_tim' (Division Admin), 'pegawai' (Employee)
$role_text  = role_label($role_user);

$pesan_sukses = '';
$pesan_error  = '';

// --- 1. PROSES FORM SUPER ADMIN (TAMBAH / EDIT / HAPUS DIVISI & PENGGUNA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role_user !== 'admin') {
        $pesan_error = "Akses ditolak! Hanya Super Admin yang dapat melakukan perubahan pada menu ini.";
    } else {
        // A. TAMBAH TIM / DIVISI BARU
        if (isset($_POST['tambah_divisi'])) {
            $nama_modul  = trim($_POST['nama_modul'] ?? '');
            $deskripsi   = trim($_POST['deskripsi'] ?? '');
            $file_target = trim($_POST['file_target'] ?? '');
            $ikon        = trim($_POST['ikon'] ?? 'folder') ?: 'folder';

            if (!empty($nama_modul)) {
                $slug_dasar = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nama_modul), '-'));
                $slug = $slug_dasar ?: 'divisi-' . time();

                $cek = supabase_request('/rest/v1/modul_layanan?select=id&slug=eq.' . urlencode($slug));
                if (!empty($cek['data'])) {
                    $slug = $slug . '-' . time();
                }

                if (empty($file_target)) {
                    $file_target = 'divisi.php?slug=' . urlencode($slug);
                }

                $payload = [
                    'nama_modul'  => $nama_modul,
                    'deskripsi'   => $deskripsi,
                    'slug'        => $slug,
                    'file_target' => $file_target,
                    'ikon'        => $ikon,
                    'urutan'      => 99,
                    'is_deleted'  => 0
                ];

                $res = supabase_request('/rest/v1/modul_layanan', 'POST', $payload);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Divisi / tim baru berhasil ditambahkan!";
                } else {
                    $pesan_error = "Gagal menyimpan: " . ($res['error'] ?: 'API Error ' . $res['status']);
                }
            } else {
                $pesan_error = "Nama divisi tidak boleh kosong!";
            }
        }

        // B. EDIT TIM / DIVISI
        if (isset($_POST['edit_divisi'])) {
            $id         = intval($_POST['id'] ?? 0);
            $nama_modul = trim($_POST['nama_modul'] ?? '');
            $deskripsi  = trim($_POST['deskripsi'] ?? '');

            if ($id > 0 && !empty($nama_modul)) {
                $res = supabase_request('/rest/v1/modul_layanan?id=eq.' . $id, 'PATCH', [
                    'nama_modul' => $nama_modul,
                    'deskripsi'  => $deskripsi
                ]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Perubahan data divisi berhasil disimpan!";
                } else {
                    $pesan_error = "Gagal memperbarui: " . ($res['error'] ?: 'API Error');
                }
            }
        }

        // C. HAPUS SEMENTARA (SOFT DELETE) DIVISI
        if (isset($_POST['hapus_divisi'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/modul_layanan?id=eq.' . $id, 'PATCH', ['is_deleted' => 1]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Divisi dipindahkan ke menu Pemulihan.";
                }
            }
        }

        // D. PULIHKAN (RESTORE) DIVISI
        if (isset($_POST['restore_divisi'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/modul_layanan?id=eq.' . $id, 'PATCH', ['is_deleted' => 0]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Divisi berhasil dipulihkan kembali!";
                }
            }
        }

        // E. HAPUS PERMANEN DIVISI
        if (isset($_POST['hapus_permanen_divisi'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/modul_layanan?id=eq.' . $id, 'DELETE');
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Divisi berhasil dihapus secara permanen.";
                }
            }
        }

        // F. TAMBAH USER BARU
        if (isset($_POST['tambah_user'])) {
            $nama_u   = trim($_POST['nama_user'] ?? '');
            $email_u  = strtolower(trim($_POST['email_user'] ?? ''));
            $role_u   = normalize_role($_POST['role_user'] ?? 'pegawai');
            $divisi_u = ($role_u === 'ketua_tim') ? trim($_POST['divisi_user'] ?? '') : null;

            if (empty($nama_u) || empty($email_u)) {
                $pesan_error = "Nama dan email pengguna wajib diisi!";
            } elseif ($role_u === 'ketua_tim' && empty($divisi_u)) {
                $pesan_error = "Admin Divisi wajib memiliki divisi binaan!";
            } else {
                $cek_user = supabase_request('/rest/v1/users?select=id&email=eq.' . urlencode($email_u));
                if (!empty($cek_user['data'])) {
                    $pesan_error = "Email sudah terdaftar!";
                } else {
                    $payload_user = [
                        'nama'   => $nama_u,
                        'email'  => $email_u,
                        'role'   => $role_u,
                        'divisi' => $divisi_u
                    ];
                    $res = supabase_request('/rest/v1/users', 'POST', $payload_user);
                    if ($res['status'] >= 200 && $res['status'] < 300) {
                        $pesan_sukses = "Pengguna baru berhasil ditambahkan!";
                    } else {
                        $pesan_error = "Gagal menambah user: " . ($res['error'] ?: 'Status HTTP ' . $res['status']);
                    }
                }
            }
        }

        // G. EDIT USER
        if (isset($_POST['edit_user'])) {
            $id_u     = intval($_POST['id_user'] ?? 0);
            $nama_u   = trim($_POST['nama_user'] ?? '');
            $email_u  = strtolower(trim($_POST['email_user'] ?? ''));
            $role_u   = normalize_role($_POST['role_user'] ?? 'pegawai');
            $divisi_u = ($role_u === 'ketua_tim') ? trim($_POST['divisi_user'] ?? '') : null;

            if ($id_u <= 0 || empty($nama_u) || empty($email_u)) {
                $pesan_error = "Data pengguna tidak valid!";
            } elseif ($id_u == ($user_login['id'] ?? 0) && $role_u !== 'admin') {
                $pesan_error = "Anda tidak dapat menurunkan role akun Super Admin Anda sendiri!";
            } elseif ($role_u === 'ketua_tim' && empty($divisi_u)) {
                $pesan_error = "Admin Divisi wajib memiliki divisi binaan!";
            } else {
                $res = supabase_request('/rest/v1/users?id=eq.' . $id_u, 'PATCH', [
                    'nama'   => $nama_u,
                    'email'  => $email_u,
                    'role'   => $role_u,
                    'divisi' => $divisi_u
                ]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Data pengguna berhasil diperbarui!";
                } else {
                    $pesan_error = "Gagal memperbarui pengguna.";
                }
            }
        }

        // H. HAPUS USER
        if (isset($_POST['hapus_user'])) {
            $id_u = intval($_POST['id_user'] ?? 0);
            if ($id_u > 0) {
                if ($id_u == ($user_login['id'] ?? 0)) {
                    $pesan_error = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
                } else {
                    $res = supabase_request('/rest/v1/users?id=eq.' . $id_u, 'DELETE');
                    if ($res['status'] >= 200 && $res['status'] < 300) {
                        $pesan_sukses = "Pengguna berhasil dihapus!";
                    } else {
                        $pesan_error = "Gagal menghapus pengguna.";
                    }
                }
            }
        }
    }
}

// --- 2. AMBIL DATA DARI SUPABASE ---
// Ambil semua modul tim yang AKTIF
$res_modul = supabase_request('/rest/v1/modul_layanan?select=*&is_deleted=eq.0&order=urutan.asc');
$daftar_modul = [];
if (!empty($res_modul['data']) && is_array($res_modul['data'])) {
    foreach ($res_modul['data'] as $m) {
        if (is_array($m)) {
            $daftar_modul[] = $m;
        }
    }
}

// Otomatis hubungkan Division Admin dengan divisi binaannya
$modul_divisi_admin = null;
$daftar_modul_tampil = $daftar_modul;
if ($role_user === 'ketua_tim') {
    $modul_divisi_admin = cari_modul_user($daftar_modul, $user_login);
    $daftar_modul_tampil = $modul_divisi_admin ? [$modul_divisi_admin] : [];
}

// Ambil modul tim yang TERHAPUS (khusus Super Admin)
$daftar_sampah = [];
if ($role_user === 'admin') {
    $res_sampah = supabase_request('/rest/v1/modul_layanan?select=*&is_deleted=eq.1&order=id.desc');
    if (!empty($res_sampah['data']) && is_array($res_sampah['data'])) {
        foreach ($res_sampah['data'] as $sp) {
            if (is_array($sp)) {
                $daftar_sampah[] = $sp;
            }
        }
    }
}
$jumlah_sampah = count($daftar_sampah);

// Ambil data semua pengguna & jumlah pegawai per divisi (khusus Super Admin)
$daftar_users = [];
$pegawai_counts = [];
if ($role_user === 'admin') {
    $res_u = supabase_request('/rest/v1/users?select=*&order=id.asc');
    $daftar_users = (!empty($res_u['data']) && is_array($res_u['data'])) ? $res_u['data'] : [];
    $pegawai_counts = pegawai_count_by_divisi();
}

// Pemetaan tabel-tabel tim untuk pencarian global & statistik jumlah tautan
$daftar_divisi = [
    'layanan_keuangan'      => ['divisi' => 'Keuangan', 'slug_key' => 'keuangan', 'slug' => 'divisi.php?slug=keuangan'],
    'layanan_kepegawaian'   => ['divisi' => 'Kepegawaian', 'slug_key' => 'kepegawaian', 'slug' => 'divisi.php?slug=kepegawaian'],
    'layanan_administrasi'  => ['divisi' => 'Administrasi & Persuratan', 'slug_key' => 'administrasi-persuratan', 'slug' => 'divisi.php?slug=administrasi-persuratan'],
    'layanan_pengadaan'     => ['divisi' => 'Pengadaan & BMN', 'slug_key' => 'pengadaan', 'slug' => 'divisi.php?slug=pengadaan'],
    'layanan_sakip'         => ['divisi' => 'SAKIP', 'slug_key' => 'sakip', 'slug' => 'divisi.php?slug=sakip'],
    'layanan_rb_zi'         => ['divisi' => 'RB / ZI', 'slug_key' => 'rbzi', 'slug' => 'divisi.php?slug=rbzi'],
    'layanan_ppid'          => ['divisi' => 'PPID Satker', 'slug_key' => 'ppid', 'slug' => 'divisi.php?slug=ppid'],
    'layanan_sektoral'      => ['divisi' => 'Statistik Sektoral', 'slug_key' => 'statistik-sektoral', 'slug' => 'divisi.php?slug=statistik-sektoral'],
    'layanan_ipds'          => ['divisi' => 'Tim IPDS & Jaringan', 'slug_key' => 'tim-ipds', 'slug' => 'divisi.php?slug=tim-ipds'],
    'layanan_diseminasi'    => ['divisi' => 'Diseminasi & Dokumentasi', 'slug_key' => 'diseminasi-dokumentasi', 'slug' => 'divisi.php?slug=diseminasi-dokumentasi'],
    'layanan_dinamis'       => ['divisi' => 'Tim Mandiri', 'slug_key' => '', 'slug' => 'divisi.php']
];

$semua_layanan = [];
$jumlah_link_per_slug = [];
foreach ($daftar_divisi as $tabel => $info) {
    // Jika Division Admin, hanya ambil layanan dari divisi miliknya
    if ($role_user === 'ketua_tim') {
        if (!$modul_divisi_admin) {
            continue;
        }
        $slug_admin = $modul_divisi_admin['slug'] ?? '';
        if ($tabel !== 'layanan_dinamis' && $info['slug_key'] !== $slug_admin) {
            continue;
        }
    }

    $endpoint_cari = '/rest/v1/' . $tabel . '?select=*&is_deleted=eq.0&order=urutan.asc';
    if ($role_user === 'ketua_tim' && $tabel === 'layanan_dinamis' && $modul_divisi_admin) {
        $endpoint_cari = '/rest/v1/' . $tabel . '?select=*&slug_modul=eq.' . urlencode($modul_divisi_admin['slug']) . '&is_deleted=eq.0&order=urutan.asc';
    }

    $res = supabase_request($endpoint_cari);
    if (!empty($res['data']) && is_array($res['data'])) {
        foreach ($res['data'] as $row) {
            if (is_array($row)) {
                $target_link = $info['slug'];
                $row_slug = $info['slug_key'];
                if ($tabel === 'layanan_dinamis' && !empty($row['slug_modul'])) {
                    $row_slug = $row['slug_modul'];
                    $target_link = 'divisi.php?slug=' . urlencode($row_slug);
                }
                if ($row_slug !== '') {
                    $jumlah_link_per_slug[$row_slug] = ($jumlah_link_per_slug[$row_slug] ?? 0) + 1;
                }
                $row['divisi_induk'] = $info['divisi'];
                $row['file_induk']   = $target_link;
                $row['tabel_asal']   = $tabel;
                $semua_layanan[]     = $row;
            }
        }
    }
}

// Ambil data kutipan / banner
$res_kutipan = supabase_request('/rest/v1/kutipan?select=*&limit=1');
$kutipan = !empty($res_kutipan['data'][0]) && is_array($res_kutipan['data'][0]) ? $res_kutipan['data'][0] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tabon Gawean - BPS Kota Yogyakarta</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between">

  <!-- Header Navigasi -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
      
      <!-- Sisi Kiri: Logo -->
      <a href="index.php" class="flex items-center hover:opacity-90 transition">
        <img src="assets/logo.png?v=4" alt="Tabon Gawean" class="h-10 sm:h-12 w-auto object-contain drop-shadow-sm">
      </a>

      <!-- Sisi Kanan: Identitas User & Logout -->
      <div class="flex items-center gap-3">
        <div class="text-right hidden sm:block">
          <p class="text-xs font-bold text-slate-800 leading-tight"><?= htmlspecialchars($user_login['nama'] ?? 'Pengguna'); ?></p>
          <span class="text-[10px] uppercase font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
            <?= htmlspecialchars($role_text); ?>
            <?php if ($role_user === 'ketua_tim' && !empty($user_login['divisi'])): ?>
              • <?= htmlspecialchars($user_login['divisi']); ?>
            <?php endif; ?>
          </span>
        </div>

        <a 
          href="logout.php" 
          title="Keluar dari akun" 
          onclick="return confirm('Apakah Anda yakin ingin keluar?');"
          class="w-10 h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center transition border border-rose-200/60 shadow-sm"
        >
          <i data-lucide="log-out" class="w-4 h-4"></i>
        </a>
      </div>

    </div>
  </header>

  <!-- Konten Utama -->
  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full flex-1">
    
    <!-- Alert Notifikasi -->
    <?php if (!empty($pesan_sukses)): ?>
      <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2">
          <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
          <span><?= htmlspecialchars($pesan_sukses); ?></span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
      </div>
    <?php elseif (!empty($pesan_error)): ?>
      <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2">
          <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
          <span><?= htmlspecialchars($pesan_error); ?></span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
      </div>
    <?php endif; ?>

    <!-- Hero Banner MANDALA KRIDA (Dinamis dari Supabase) -->
    <div class="relative rounded-3xl text-white p-8 sm:p-10 mb-8 shadow-xl overflow-hidden bg-slate-900">
      <img 
        src="assets/kantor-bps.jpg" 
        alt="Kantor BPS Kota Yogyakarta" 
        class="absolute inset-0 w-full h-full object-cover object-center transform scale-105 filter brightness-95"
      >
      <div class="absolute inset-0 bg-gradient-to-r from-blue-950/95 via-blue-900/90 to-blue-800/80 backdrop-blur-[1.5px]"></div>
      <div class="absolute -right-10 -bottom-10 w-72 h-72 bg-blue-500/15 rounded-full blur-3xl pointer-events-none"></div>

      <div class="max-w-3xl relative z-10">
        <span class="inline-block px-3 py-1 rounded-lg bg-blue-500/20 text-blue-200 text-xs font-bold uppercase tracking-wider mb-4 border border-blue-400/30 backdrop-blur-md">
          MANDALA KRIDA
        </span>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight drop-shadow-sm">
          MANajemen Dokumen Administrasi LAporan KineRja Arsip
        </h2>
        
        <div class="mt-4 pt-4 border-t border-white/20">
          <p class="text-sm sm:text-base text-blue-100 font-light drop-shadow-sm leading-relaxed">
            <?= htmlspecialchars($kutipan['isi_kutipan'] ?? 'Sistem pengelolaan arsip dan dokumen administrasi terpadu satu pintu, mendukung tata kelola yang tertib, transparan, dan mudah diakses kapan saja dan di mana saja.'); ?>
          </p>
          <p class="text-xs font-semibold text-blue-200 mt-2">
            — <?= htmlspecialchars($kutipan['penulis'] ?? 'BPS Kota Yogyakarta'); ?>
          </p>
        </div>
      </div>
    </div>

    <?php if ($role_user === 'admin'): ?>
      <!-- PANEL SUPER ADMIN & MENU MANAJEMEN DIVISI -->
      <section class="bg-white rounded-3xl border border-slate-200 p-6 mb-8 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100">
          <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
              <i data-lucide="shield-check" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="flex items-center gap-2">
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900">Dashboard Super Admin</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-50 text-rose-700 border border-rose-200">
                  Akses Penuh
                </span>
              </div>
              <p class="text-xs text-slate-500 mt-0.5">
                Pilih divisi untuk mengelola tautan & direktori pegawai, kelola akun pengguna, atau atur sistem.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button 
              type="button" 
              onclick="bukaModalManajemenDivisi()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition"
            >
              <i data-lucide="layers" class="w-4 h-4"></i>
              <span>Manajemen Divisi</span>
            </button>

            <button 
              type="button" 
              onclick="bukaModalKelolaUser()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition"
            >
              <i data-lucide="users" class="w-4 h-4"></i>
              <span>Kelola Pengguna (<?= count($daftar_users); ?>)</span>
            </button>

            <a 
              href="admin.php"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition"
            >
              <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
              <span>Pengaturan Sistem</span>
            </a>
          </div>
        </div>

        <!-- Bar Pilihan Cepat Manajemen Divisi -->
        <div class="pt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
            <label for="selectDivisiCepat" class="text-xs font-bold text-slate-600 uppercase tracking-wider shrink-0">
              Pilih Divisi:
            </label>
            <select 
              id="selectDivisiCepat" 
              class="w-full sm:max-w-sm px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"
            >
              <option value="">-- Pilih Divisi untuk Dikelola --</option>
              <?php foreach ($daftar_modul as $dm): ?>
                <?php
                  $slug_dm = $dm['slug'] ?? '';
                  $cnt_link = $jumlah_link_per_slug[$slug_dm] ?? 0;
                  $cnt_peg  = $pegawai_counts[$slug_dm] ?? 0;
                ?>
                <option value="<?= htmlspecialchars($slug_dm); ?>">
                  <?= htmlspecialchars($dm['nama_modul']); ?> (<?= $cnt_link; ?> Link • <?= $cnt_peg; ?> Pegawai)
                </option>
              <?php endforeach; ?>
            </select>
            <button 
              type="button" 
              onclick="bukaDivisiTerpilih()"
              class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition shrink-0"
            >
              <span>Kelola Divisi</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <button 
              type="button" 
              onclick="bukaModalDivisi()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition"
            >
              <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-blue-600"></i>
              <span>Tambah Divisi</span>
            </button>

            <button 
              type="button" 
              onclick="bukaModalSampahDivisi()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition"
            >
              <i data-lucide="archive-restore" class="w-3.5 h-3.5 text-amber-600"></i>
              <span>Pemulihan</span>
              <?php if ($jumlah_sampah > 0): ?>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white leading-none">
                  <?= $jumlah_sampah; ?>
                </span>
              <?php endif; ?>
            </button>
          </div>
        </div>
      </section>
    <?php elseif ($role_user === 'ketua_tim'): ?>
      <!-- PANEL DIVISION ADMIN (OTOMATIS TERHUBUNG KE DIVISI AKUN) -->
      <section class="bg-white rounded-3xl border border-blue-200/80 p-6 mb-8 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
            <i data-lucide="briefcase" class="w-5 h-5"></i>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h3 class="text-base font-extrabold text-slate-900">Panel Admin Divisi</h3>
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-50 text-amber-700 border border-amber-200">
                Akses Divisi Terbatas
              </span>
            </div>
            <?php if ($modul_divisi_admin): ?>
              <p class="text-xs text-slate-500 mt-0.5">
                Akun Anda terhubung ke divisi <strong><?= htmlspecialchars($modul_divisi_admin['nama_modul']); ?></strong>. Anda dapat mengelola tautan dan direktori pegawai pada divisi ini.
              </p>
            <?php else: ?>
              <p class="text-xs text-rose-600 mt-0.5 font-medium">
                Akun Admin Divisi Anda belum dipasangkan dengan divisi yang aktif (<?= htmlspecialchars($user_login['divisi'] ?: 'Belum diatur'); ?>). Hubungi Super Admin.
              </p>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($modul_divisi_admin): ?>
          <a 
            href="divisi.php?slug=<?= urlencode($modul_divisi_admin['slug']); ?>"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition shrink-0"
          >
            <span>Kelola Divisi Saya</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <!-- INFO PEGAWAI (BACA SAJA) -->
      <div class="mb-8 px-5 py-3.5 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs text-slate-600">
          <i data-lucide="eye" class="w-4 h-4 text-blue-600 shrink-0"></i>
          <span>Anda masuk sebagai <strong>Pegawai</strong> (Mode Baca Saja — Anda dapat melihat tautan dan direktori pegawai di seluruh divisi).</span>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-600 shrink-0">Baca Saja</span>
      </div>
    <?php endif; ?>

    <!-- Filter & Pencarian -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
      <div>
        <h3 id="labelJudul" class="text-xl font-bold text-slate-900 flex items-center gap-2">
          <i data-lucide="layout-grid" class="w-5 h-5 text-blue-600"></i>
          <span><?= ($role_user === 'ketua_tim') ? 'Divisi Tugas Anda' : 'Daftar Layanan Kerja Tim'; ?></span>
        </h3>
        <p id="labelDeskripsi" class="text-xs sm:text-sm text-slate-500 mt-1">
          <?= ($role_user === 'ketua_tim') ? 'Kelola tautan layanan dan direktori pegawai pada divisi yang ditugaskan' : 'Akses modul tugas, aplikasi internal, dan berkas kerja aktif per tim'; ?>
        </p>
      </div>

      <div class="relative w-full sm:w-80">
        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
          <i data-lucide="search" class="w-4 h-4"></i>
        </div>
        <input 
          type="text" 
          id="inputSearch" 
          placeholder="Cari layanan, formulir, atau berkas..." 
          class="w-full pl-10 pr-4 py-2.5 bg-white rounded-2xl border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition shadow-sm"
        >
      </div>
    </div>

    <!-- 1. GRID DAFTAR MODUL TIM -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="containerModul">
      <?php if (empty($daftar_modul_tampil)): ?>
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center">
          <p class="text-sm font-bold text-slate-700">Tidak ada divisi yang dapat ditampilkan.</p>
          <p class="text-xs text-slate-400 mt-1">Hubungi Super Admin untuk penugasan divisi.</p>
        </div>
      <?php endif; ?>

      <?php foreach ($daftar_modul_tampil as $m): ?>
        <?php 
          // SEMUA TIM DIARAHKAN KE SATU TEMPLATE TERPUSAT divisi.php AGAR OTOMATIS AMAN & TERKONTROL
          $target_file = 'divisi.php?slug=' . urlencode($m['slug']);
        ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between hover:border-blue-500 hover:shadow-lg transition-all duration-200 relative group">
          <div>
            <!-- Header Kartu: Ikon & Aksi -->
            <div class="flex items-center justify-between mb-5">
              <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition duration-200 shadow-sm">
                <i data-lucide="<?= htmlspecialchars($m['ikon'] ?: 'folder'); ?>" class="w-6 h-6"></i>
              </div>

              <div class="flex items-center gap-1.5">
                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 uppercase tracking-wider">
                  Tim
                </span>

                <?php if ($role_user === 'admin'): ?>
                  <!-- Tombol Edit Tim (Khusus Super Admin) -->
                  <button 
                    type="button" 
                    onclick='bukaModalEditDivisi(<?= json_encode($m); ?>)'
                    title="Edit Divisi"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition"
                  >
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                  </button>

                  <!-- Tombol Hapus Tim (Khusus Super Admin) -->
                  <form method="POST" action="index.php" onsubmit="return confirm('Pindahkan divisi <?= htmlspecialchars($m['nama_modul']); ?> ke Pemulihan?');" class="inline">
                    <input type="hidden" name="id" value="<?= $m['id']; ?>">
                    <button 
                      type="submit" 
                      name="hapus_divisi" 
                      title="Hapus Divisi"
                      class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition"
                    >
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

            <h4 class="font-bold text-slate-900 text-lg group-hover:text-blue-600 transition leading-snug">
              <?= htmlspecialchars($m['nama_modul']); ?>
            </h4>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed line-clamp-3">
              <?= htmlspecialchars($m['deskripsi']); ?>
            </p>
          </div>

          <div class="mt-6 pt-4 border-t border-slate-100">
            <a href="<?= htmlspecialchars($target_file); ?>" class="w-full inline-flex items-center justify-between text-xs font-semibold text-blue-600 hover:text-blue-700 transition">
              <span>Buka Menu Layanan & Pegawai</span>
              <div class="w-6 h-6 rounded-full bg-blue-50 flex items-center justify-center group-hover:translate-x-1 transition duration-200">
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </div>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. GRID HASIL PENCARIAN REALTIME -->
    <div class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="containerHasilPencarian">
      <?php foreach ($semua_layanan as $layanan): ?>
        <?php
          $raw_url = trim($layanan['url_link'] ?? '');
          $link_tujuan = (!empty($raw_url) && !preg_match("~^(?:f|ht)tps?://~i", $raw_url)) ? "https://" . $raw_url : $raw_url;
        ?>
        <div class="kartu-layanan bg-white rounded-2xl border border-slate-200/80 p-6 flex flex-col justify-between hover:border-blue-400 hover:shadow-md transition"
             data-title="<?= strtolower(htmlspecialchars($layanan['nama_layanan'])); ?>"
             data-desc="<?= strtolower(htmlspecialchars($layanan['deskripsi'] ?? '')); ?>"
             data-divisi="<?= strtolower(htmlspecialchars($layanan['divisi_induk'])); ?>"
             data-kategori="<?= strtolower(htmlspecialchars($layanan['kategori'] ?? '')); ?>">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700">
                <?= htmlspecialchars($layanan['divisi_induk']); ?>
              </span>
              <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                <?= htmlspecialchars($layanan['kategori'] ?: 'Layanan'); ?>
              </span>
            </div>
            
            <h4 class="font-bold text-slate-900 text-base leading-snug">
              <?= htmlspecialchars($layanan['nama_layanan']); ?>
            </h4>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
              <?= htmlspecialchars($layanan['deskripsi']); ?>
            </p>
          </div>

          <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="<?= htmlspecialchars($link_tujuan); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:text-blue-700 transition">
              <span>Buka Tautan</span>
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            </a>

            <div class="flex items-center gap-2">
              <a href="detail.php?tabel=<?= urlencode($layanan['tabel_asal']); ?>&id=<?= $layanan['id']; ?>" class="text-[11px] text-slate-400 hover:text-slate-600">
                Detail
              </a>
              <span class="text-slate-200">•</span>
              <a href="<?= htmlspecialchars($layanan['file_induk']); ?>" class="text-[11px] text-blue-500 hover:underline">
                Ke Modul &rarr;
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pesan Pencarian Tidak Ditemukan -->
    <div id="noResults" class="hidden text-center py-16">
      <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
        <i data-lucide="search-x" class="w-8 h-8"></i>
      </div>
      <h4 class="text-base font-bold text-slate-800">Layanan tidak ditemukan</h4>
      <p class="text-xs text-slate-500 mt-1">Periksa kembali kata kunci atau ejaan yang Anda masukkan.</p>
    </div>

  </main>

  <?php if ($role_user === 'admin'): ?>
    <!-- FLOATING ACTION BUTTON SUPER ADMIN (Pojok Kiri Bawah) -->
    <div class="fixed bottom-6 left-6 z-50">
      <div 
        id="menuDropdownAdmin" 
        class="hidden absolute bottom-16 left-0 mb-2 w-60 bg-white rounded-2xl border border-slate-200 shadow-2xl py-2 transition-all duration-200"
      >
        <div class="px-3.5 py-1.5 border-b border-slate-100 mb-1">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Super Admin Menu</span>
        </div>

        <button 
          type="button" 
          onclick="bukaModalManajemenDivisi(); tutupDropdownAdmin();"
          class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-600 flex items-center gap-2.5 transition"
        >
          <i data-lucide="layers" class="w-4 h-4 text-blue-500"></i>
          <span>Manajemen Divisi</span>
        </button>

        <button 
          type="button" 
          onclick="bukaModalDivisi(); tutupDropdownAdmin();"
          class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-600 flex items-center gap-2.5 transition"
        >
          <i data-lucide="plus-circle" class="w-4 h-4 text-blue-500"></i>
          <span>Tambah Divisi Baru</span>
        </button>

        <button 
          type="button" 
          onclick="bukaModalKelolaUser(); tutupDropdownAdmin();"
          class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-600 flex items-center gap-2.5 transition"
        >
          <i data-lucide="user-plus" class="w-4 h-4 text-indigo-500"></i>
          <span>Kelola Pengguna & Akses</span>
        </button>

        <a 
          href="admin.php" 
          class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-600 flex items-center gap-2.5 transition"
        >
          <i data-lucide="layout-template" class="w-4 h-4 text-slate-500"></i>
          <span>Pengaturan Sistem</span>
        </a>

        <button 
          type="button" 
          onclick="bukaModalSampahDivisi(); tutupDropdownAdmin();"
          class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-600 flex items-center justify-between transition border-t border-slate-100 mt-1 pt-2"
        >
          <div class="flex items-center gap-2.5">
            <i data-lucide="archive-restore" class="w-4 h-4 text-amber-500"></i>
            <span>Pemulihan Divisi</span>
          </div>
          <?php if ($jumlah_sampah > 0): ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white leading-none">
              <?= $jumlah_sampah; ?>
            </span>
          <?php endif; ?>
        </button>
      </div>

      <button 
        type="button" 
        id="btnDropdownAdmin"
        onclick="toggleDropdownAdmin(event)"
        title="Menu Pengaturan Super Admin"
        class="w-12 h-12 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center border border-slate-200/80 shadow-lg hover:shadow-xl hover:scale-105 active:scale-95 transition-all duration-200 relative group"
      >
        <i data-lucide="settings" class="w-5 h-5 group-hover:rotate-45 transition-transform duration-300"></i>
        <?php if ($jumlah_sampah > 0): ?>
          <span class="absolute -top-1 -right-1 w-3 h-3 bg-rose-500 rounded-full border-2 border-white animate-ping"></span>
          <span class="absolute -top-1 -right-1 w-3 h-3 bg-rose-500 rounded-full border-2 border-white"></span>
        <?php endif; ?>
      </button>
    </div>

    <!-- MODAL 0: MANAJEMEN DIVISI (DIVISION MANAGEMENT) -->
    <div id="modalManajemenDivisi" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-4xl w-full p-6 sm:p-8 flex flex-col max-h-[88vh]">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="layers" class="w-5 h-5"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-base sm:text-lg">Manajemen Divisi</h3>
              <p class="text-xs text-slate-400">Pilih dan kelola seluruh divisi, tautan layanan, serta direktori pegawai</p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" onclick="tutupModalManajemenDivisi(); bukaModalDivisi();" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              <span>Divisi Baru</span>
            </button>
            <button type="button" onclick="tutupModalManajemenDivisi()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
              <i data-lucide="x" class="w-5 h-5"></i>
            </button>
          </div>
        </div>

        <div class="overflow-y-auto pr-1 flex-1">
          <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-100 border-b border-slate-200 font-bold uppercase text-[10px] text-slate-500 tracking-wider">
                <tr>
                  <th class="p-3.5">Divisi / Tim</th>
                  <th class="p-3.5">Link</th>
                  <th class="p-3.5">Pegawai</th>
                  <th class="p-3.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                <?php foreach ($daftar_modul as $dm): ?>
                  <?php
                    $slug_dm = $dm['slug'] ?? '';
                    $cnt_link = $jumlah_link_per_slug[$slug_dm] ?? 0;
                    $cnt_peg  = $pegawai_counts[$slug_dm] ?? 0;
                  ?>
                  <tr class="hover:bg-slate-50/80 transition">
                    <td class="p-3.5">
                      <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                          <i data-lucide="<?= htmlspecialchars($dm['ikon'] ?: 'folder'); ?>" class="w-4 h-4"></i>
                        </div>
                        <div>
                          <p class="font-bold text-slate-900"><?= htmlspecialchars($dm['nama_modul']); ?></p>
                          <p class="text-[11px] text-slate-400 line-clamp-1"><?= htmlspecialchars($dm['deskripsi'] ?: $slug_dm); ?></p>
                        </div>
                      </div>
                    </td>
                    <td class="p-3.5 font-semibold text-slate-700"><?= $cnt_link; ?></td>
                    <td class="p-3.5 font-semibold text-slate-700"><?= $cnt_peg; ?></td>
                    <td class="p-3.5 text-right">
                      <div class="inline-flex items-center gap-1.5">
                        <a 
                          href="divisi.php?slug=<?= urlencode($slug_dm); ?>"
                          class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 transition"
                        >
                          <span>Kelola</span>
                          <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                        <button 
                          type="button" 
                          onclick='tutupModalManajemenDivisi(); bukaModalEditDivisi(<?= json_encode($dm); ?>);'
                          title="Edit Divisi"
                          class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 inline-flex items-center justify-center transition"
                        >
                          <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="pt-4 border-t border-slate-100 mt-4 flex justify-end">
          <button type="button" onclick="tutupModalManajemenDivisi()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL 1: TAMBAH TIM BARU -->
    <div id="modalTambahDivisi" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="plus-circle" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Tambah Divisi / Tim Baru</h3>
          </div>
          <button type="button" onclick="tutupModalDivisi()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="index.php" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Divisi / Tim *</label>
            <input type="text" name="nama_modul" required placeholder="Contoh: Tata Usaha" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Singkat</label>
            <textarea name="deskripsi" rows="3" placeholder="Jelaskan tugas dan fungsi divisi ini..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"></textarea>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalDivisi()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="tambah_divisi" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Simpan Divisi</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 2: EDIT TIM -->
    <div id="modalEditDivisi" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="pencil" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Edit Divisi</h3>
          </div>
          <button type="button" onclick="tutupModalEditDivisi()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="index.php" class="space-y-4">
          <input type="hidden" name="id" id="edit_divisi_id">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Divisi / Tim *</label>
            <input type="text" name="nama_modul" id="edit_divisi_nama" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Singkat</label>
            <textarea name="deskripsi" id="edit_divisi_deskripsi" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"></textarea>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalEditDivisi()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="edit_divisi" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
              <i data-lucide="check" class="w-4 h-4"></i>
              <span>Simpan Perubahan</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 3: PEMULIHAN TIM -->
    <div id="modalSampahDivisi" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-2xl w-full p-6 sm:p-8 flex flex-col max-h-[85vh]">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
              <i data-lucide="archive-restore" class="w-5 h-5"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-base sm:text-lg">Pemulihan Divisi</h3>
              <p class="text-xs text-slate-400">Daftar modul divisi yang terhapus dari beranda utama</p>
            </div>
          </div>
          <button type="button" onclick="tutupModalSampahDivisi()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <div class="overflow-y-auto pr-1 flex-1 space-y-3">
          <?php if ($jumlah_sampah === 0): ?>
            <div class="text-center py-10">
              <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                <i data-lucide="check" class="w-6 h-6"></i>
              </div>
              <p class="text-xs font-semibold text-slate-500">Tidak ada divisi yang terhapus.</p>
            </div>
          <?php else: ?>
            <?php foreach ($daftar_sampah as $sd): ?>
              <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 uppercase">
                    Divisi
                  </span>
                  <h4 class="font-bold text-slate-800 text-sm mt-1"><?= htmlspecialchars($sd['nama_modul']); ?></h4>
                  <p class="text-xs text-slate-500 line-clamp-1 mt-0.5"><?= htmlspecialchars($sd['deskripsi']); ?></p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <form method="POST" action="index.php" class="inline">
                    <input type="hidden" name="id" value="<?= $sd['id']; ?>">
                    <button 
                      type="submit" 
                      name="restore_divisi" 
                      title="Pulihkan Divisi Ini"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 transition"
                    >
                      <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                      <span>Pulihkan</span>
                    </button>
                  </form>

                  <form method="POST" action="index.php" onsubmit="return confirm('Peringatan: Divisi ini akan dihapus secara permanen. Lanjutkan?');" class="inline">
                    <input type="hidden" name="id" value="<?= $sd['id']; ?>">
                    <button 
                      type="submit" 
                      name="hapus_permanen_divisi" 
                      title="Hapus Selamanya"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 transition"
                    >
                      <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                      <span>Permanen</span>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="pt-4 border-t border-slate-100 mt-4 flex justify-end">
          <button type="button" onclick="tutupModalSampahDivisi()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL 4: KELOLA PENGGUNA & AKSES -->
    <div id="modalKelolaUser" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-3xl w-full p-6 sm:p-8 flex flex-col max-h-[90vh]">
        
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <i data-lucide="users" class="w-5 h-5"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-base sm:text-lg">Kelola Pengguna & Hak Akses</h3>
              <p class="text-xs text-slate-400">Kelola akun Super Admin, Admin Divisi, dan Pegawai</p>
            </div>
          </div>
          <button type="button" onclick="tutupModalKelolaUser()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <div class="overflow-y-auto pr-1 flex-1 space-y-6">
          
          <!-- Formulir Tambah Pengguna -->
          <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200">
            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <i data-lucide="user-plus" class="w-4 h-4 text-blue-600"></i>
              <span>Tambah Akun Pengguna Baru</span>
            </h4>

            <form method="POST" action="index.php" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="nama_user" required placeholder="Contoh: Budi Santoso" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white">
              </div>

              <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Email Akun *</label>
                <input type="email" name="email_user" required placeholder="nama@bps.go.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white">
              </div>

              <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Role / Peran *</label>
                <select name="role_user" id="selectRoleUser" onchange="toggleDivisiInput()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white font-medium">
                  <option value="pegawai">Pegawai (Mode Baca Saja)</option>
                  <option value="ketua_tim">Admin Divisi (Kelola Divisi Tertentu)</option>
                  <option value="admin">Super Admin (Akses Penuh)</option>
                </select>
              </div>

              <div id="containerDivisiUser" class="hidden">
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Divisi yang Dikelola *</label>
                <select name="divisi_user" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white font-medium">
                  <option value="">-- Pilih Divisi --</option>
                  <?php foreach ($daftar_modul as $dm): ?>
                    <option value="<?= htmlspecialchars($dm['nama_modul']); ?>">
                      <?= htmlspecialchars($dm['nama_modul']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="sm:col-span-2 pt-2 flex items-center justify-between border-t border-slate-200/60 mt-1">
                <p class="text-[11px] text-slate-400 italic">*Kata sandi default login: <code>bps12345</code>.</p>
                <button type="submit" name="tambah_user" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition flex items-center gap-1.5 shrink-0">
                  <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                  <span>Simpan Pengguna</span>
                </button>
              </div>
            </form>
          </div>

          <!-- Tabel Pengguna Terdaftar -->
          <div>
            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
              <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
              <span>Daftar Akun Pengguna Terdaftar (<?= count($daftar_users); ?>)</span>
            </h4>

            <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
              <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100 border-b border-slate-200 font-bold uppercase text-[10px] text-slate-500 tracking-wider">
                  <tr>
                    <th class="p-3">Nama & Email</th>
                    <th class="p-3">Peran / Role</th>
                    <th class="p-3">Divisi Binaan</th>
                    <th class="p-3 text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  <?php if (empty($daftar_users)): ?>
                    <tr>
                      <td colspan="4" class="p-4 text-center text-slate-400">Belum ada akun di tabel users.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($daftar_users as $u): ?>
                      <?php
                        $norm_u_role = normalize_role($u['role'] ?? 'pegawai');
                        $role_badge = [
                          'admin'     => 'bg-rose-50 text-rose-700 border-rose-200',
                          'ketua_tim' => 'bg-amber-50 text-amber-700 border-amber-200',
                          'pegawai'   => 'bg-blue-50 text-blue-700 border-blue-200'
                        ];
                        $cls = $role_badge[$norm_u_role] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                      ?>
                      <tr class="hover:bg-slate-50/70 transition">
                        <td class="p-3">
                          <p class="font-bold text-slate-900"><?= htmlspecialchars($u['nama'] ?? 'Tanpa Nama'); ?></p>
                          <p class="text-[11px] text-slate-400"><?= htmlspecialchars($u['email'] ?? ''); ?></p>
                        </td>
                        <td class="p-3">
                          <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border <?= $cls; ?>">
                            <?= htmlspecialchars(role_label($norm_u_role)); ?>
                          </span>
                        </td>
                        <td class="p-3 text-slate-600 font-medium">
                          <?= htmlspecialchars(($norm_u_role === 'ketua_tim' && !empty($u['divisi'])) ? $u['divisi'] : '-'); ?>
                        </td>
                        <td class="p-3 text-end">
                          <div class="inline-flex items-center gap-1">
                            <button 
                              type="button" 
                              onclick='bukaModalEditUser(<?= json_encode($u); ?>)'
                              title="Edit Pengguna"
                              class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 inline-flex items-center justify-center transition"
                            >
                              <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>

                            <?php if (($u['id'] ?? 0) != ($user_login['id'] ?? 0)): ?>
                              <form method="POST" action="index.php" onsubmit="return confirm('Hapus akses akun <?= htmlspecialchars($u['nama']); ?>?');" class="inline">
                                <input type="hidden" name="id_user" value="<?= $u['id']; ?>">
                                <button 
                                  type="submit" 
                                  name="hapus_user" 
                                  title="Hapus Akses Pengguna"
                                  class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center transition"
                                >
                                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                              </form>
                            <?php endif; ?>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <div class="pt-4 border-t border-slate-100 mt-4 flex justify-end">
          <button type="button" onclick="tutupModalKelolaUser()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL 5: EDIT PENGGUNA -->
    <div id="modalEditUser" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <i data-lucide="user-cog" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Edit Akun Pengguna</h3>
          </div>
          <button type="button" onclick="tutupModalEditUser()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="index.php" class="space-y-4">
          <input type="hidden" name="id_user" id="edit_user_id">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Lengkap *</label>
            <input type="text" name="nama_user" id="edit_user_nama" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Akun *</label>
            <input type="email" name="email_user" id="edit_user_email" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Role / Peran *</label>
            <select name="role_user" id="edit_user_role" onchange="toggleEditDivisiInput()" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white font-medium">
              <option value="pegawai">Pegawai (Mode Baca Saja)</option>
              <option value="ketua_tim">Admin Divisi (Kelola Divisi Tertentu)</option>
              <option value="admin">Super Admin (Akses Penuh)</option>
            </select>
          </div>

          <div id="containerEditDivisiUser" class="hidden">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Divisi yang Dikelola *</label>
            <select name="divisi_user" id="edit_user_divisi" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition bg-white font-medium">
              <option value="">-- Pilih Divisi --</option>
              <?php foreach ($daftar_modul as $dm): ?>
                <option value="<?= htmlspecialchars($dm['nama_modul']); ?>">
                  <?= htmlspecialchars($dm['nama_modul']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalEditUser()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="edit_user" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition flex items-center gap-1.5">
              <i data-lucide="check" class="w-4 h-4"></i>
              <span>Simpan Perubahan</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <!-- Footer -->
  <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500 mt-10">
    <p>© 2026 Tabon Gawean — BPS Kota Yogyakarta</p>
  </footer>

  <script>
    lucide.createIcons();

    function bukaDivisiTerpilih() {
      const sel = document.getElementById('selectDivisiCepat');
      if (sel && sel.value) {
        window.location.href = 'divisi.php?slug=' + encodeURIComponent(sel.value);
      } else {
        alert('Silakan pilih divisi terlebih dahulu.');
      }
    }

    // Kontrol Dropdown Pengaturan Super Admin Mengambang
    function toggleDropdownAdmin(e) {
      e.stopPropagation();
      const menu = document.getElementById('menuDropdownAdmin');
      if (menu) menu.classList.toggle('hidden');
    }

    function tutupDropdownAdmin() {
      const menu = document.getElementById('menuDropdownAdmin');
      if (menu) menu.classList.add('hidden');
    }

    window.addEventListener('click', function(e) {
      const menu = document.getElementById('menuDropdownAdmin');
      const btn = document.getElementById('btnDropdownAdmin');
      if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
        menu.classList.add('hidden');
      }
    });

    function bukaModalManajemenDivisi() {
      const el = document.getElementById('modalManajemenDivisi');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalManajemenDivisi() {
      const el = document.getElementById('modalManajemenDivisi');
      if (el) el.classList.add('hidden');
    }

    function bukaModalDivisi() {
      const el = document.getElementById('modalTambahDivisi');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalDivisi() {
      const el = document.getElementById('modalTambahDivisi');
      if (el) el.classList.add('hidden');
    }

    function bukaModalEditDivisi(data) {
      const el = document.getElementById('modalEditDivisi');
      if (!el) return;
      document.getElementById('edit_divisi_id').value = data.id || '';
      document.getElementById('edit_divisi_nama').value = data.nama_modul || '';
      document.getElementById('edit_divisi_deskripsi').value = data.deskripsi || '';
      el.classList.remove('hidden');
    }
    function tutupModalEditDivisi() {
      const el = document.getElementById('modalEditDivisi');
      if (el) el.classList.add('hidden');
    }

    function bukaModalSampahDivisi() {
      const el = document.getElementById('modalSampahDivisi');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalSampahDivisi() {
      const el = document.getElementById('modalSampahDivisi');
      if (el) el.classList.add('hidden');
    }

    function bukaModalKelolaUser() {
      const el = document.getElementById('modalKelolaUser');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalKelolaUser() {
      const el = document.getElementById('modalKelolaUser');
      if (el) el.classList.add('hidden');
    }

    function toggleDivisiInput() {
      const role = document.getElementById('selectRoleUser').value;
      const cDivisi = document.getElementById('containerDivisiUser');
      if (role === 'ketua_tim') {
        cDivisi.classList.remove('hidden');
      } else {
        cDivisi.classList.add('hidden');
      }
    }

    function toggleEditDivisiInput() {
      const role = document.getElementById('edit_user_role').value;
      const cDivisi = document.getElementById('containerEditDivisiUser');
      if (role === 'ketua_tim') {
        cDivisi.classList.remove('hidden');
      } else {
        cDivisi.classList.add('hidden');
      }
    }

    function bukaModalEditUser(data) {
      const el = document.getElementById('modalEditUser');
      if (!el) return;
      const r = (data.role || 'pegawai').toLowerCase();
      let norm = 'pegawai';
      if (r === 'admin' || r === 'super_admin' || r === 'superadmin') norm = 'admin';
      else if (r === 'ketua_tim' || r === 'division_admin' || r === 'admin_divisi') norm = 'ketua_tim';

      document.getElementById('edit_user_id').value = data.id || '';
      document.getElementById('edit_user_nama').value = data.nama || '';
      document.getElementById('edit_user_email').value = data.email || '';
      document.getElementById('edit_user_role').value = norm;
      document.getElementById('edit_user_divisi').value = data.divisi || '';
      toggleEditDivisiInput();
      el.classList.remove('hidden');
    }
    function tutupModalEditUser() {
      const el = document.getElementById('modalEditUser');
      if (el) el.classList.add('hidden');
    }

    // Mesin Pencarian Realtime
    const searchInput = document.getElementById('inputSearch');
    const containerModul = document.getElementById('containerModul');
    const containerHasilPencarian = document.getElementById('containerHasilPencarian');
    const itemCards = document.querySelectorAll('.kartu-layanan');
    const noResults = document.getElementById('noResults');
    const labelJudul = document.getElementById('labelJudul');
    const labelDeskripsi = document.getElementById('labelDeskripsi');

    if (searchInput) {
      searchInput.addEventListener('input', function() {
        const keyword = this.value.toLowerCase().trim();

        if (keyword === '') {
          containerModul.classList.remove('hidden');
          containerHasilPencarian.classList.add('hidden');
          noResults.classList.add('hidden');

          labelJudul.innerHTML = '<i data-lucide="layout-grid" class="w-5 h-5 text-blue-600"></i><span><?= ($role_user === 'ketua_tim') ? 'Divisi Tugas Anda' : 'Daftar Layanan Kerja Tim'; ?></span>';
          labelDeskripsi.textContent = '<?= ($role_user === 'ketua_tim') ? 'Kelola tautan layanan dan direktori pegawai pada divisi yang ditugaskan' : 'Akses modul tugas, aplikasi internal, dan berkas kerja aktif per tim'; ?>';
          lucide.createIcons();
        } else {
          containerModul.classList.add('hidden');
          containerHasilPencarian.classList.remove('hidden');

          let matchCount = 0;
          itemCards.forEach(card => {
            const title = card.getAttribute('data-title') || '';
            const desc = card.getAttribute('data-desc') || '';
            const divisi = card.getAttribute('data-divisi') || '';
            const kategori = card.getAttribute('data-kategori') || '';

            if (title.includes(keyword) || desc.includes(keyword) || divisi.includes(keyword) || kategori.includes(keyword)) {
              card.classList.remove('hidden');
              matchCount++;
            } else {
              card.classList.add('hidden');
            }
          });

          labelJudul.innerHTML = `<i data-lucide="search" class="w-5 h-5 text-blue-600"></i><span>Hasil Pencarian: "${this.value}"</span>`;
          labelDeskripsi.textContent = `Ditemukan ${matchCount} layanan yang cocok`;
          lucide.createIcons();

          if (matchCount === 0) {
            noResults.classList.remove('hidden');
          } else {
            noResults.classList.add('hidden');
          }
        }
      });
    }
  </script>
</body>
</html>
