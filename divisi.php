<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/pegawai_helper.php';
wajib_login();

// Ambil data profil user aktif
$user_login  = current_user();
$role_user   = current_role();
$role_text   = role_label($role_user);
$divisi_user = $user_login['divisi'] ?? '';

$pesan_sukses = '';
$pesan_error  = '';

// Tangkap slug modul dari parameter URL
$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// 1. Ambil data informasi modul dari Supabase
$query_modul = supabase_request('/rest/v1/modul_layanan?slug=eq.' . urlencode($slug) . '&limit=1');
$modul = $query_modul['data'][0] ?? null;

if (!$modul) {
    echo "<script>alert('Modul tim tidak ditemukan!'); window.location.href='index.php';</script>";
    exit;
}

$nama_divisi      = $modul['nama_modul'] ?? 'Layanan';
$deskripsi_divisi = $modul['deskripsi'] ?? '';
$ikon_divisi      = !empty($modul['ikon']) ? $modul['ikon'] : 'folder';

// Format nama tim header agar rapi (tidak dobel kata Tim)
$label_tim_header = (stripos($nama_divisi, 'Tim') === 0) ? $nama_divisi : 'Tim ' . $nama_divisi;

// Cek hak akses lihat & hak akses kelola berdasarkan RBAC
$bisa_akses  = boleh_akses_divisi($nama_divisi, $slug);
$bisa_kelola = boleh_kelola_divisi($nama_divisi, $slug);

// Ambil daftar semua modul aktif (untuk Super Admin switcher & redirect Division Admin)
$res_semua_modul = supabase_request('/rest/v1/modul_layanan?select=*&is_deleted=eq.0&order=urutan.asc');
$semua_modul = (!empty($res_semua_modul['data']) && is_array($res_semua_modul['data'])) ? $res_semua_modul['data'] : [];

// Jika Division Admin mencoba mengakses divisi lain, blokir akses secara tegas
if (!$bisa_akses) {
    http_response_code(403);
    $modul_sendiri = cari_modul_user($semua_modul, $user_login);
    $link_divisi_sendiri = $modul_sendiri ? 'divisi.php?slug=' . urlencode($modul_sendiri['slug']) : 'index.php';
    $nama_divisi_sendiri = $modul_sendiri['nama_modul'] ?? ($divisi_user ?: 'Divisi Anda');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Akses Ditolak - Tabon Gawean</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between">
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
      <a href="index.php" class="flex items-center hover:opacity-90 transition">
        <img src="assets/logo.png?v=4" alt="Tabon Gawean" class="h-10 sm:h-12 w-auto object-contain drop-shadow-sm">
      </a>
      <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition border border-slate-200 shadow-sm">
        <i data-lucide="arrow-left" class="w-4 h-4 text-slate-500"></i>
        <span>Kembali ke Beranda</span>
      </a>
    </div>
  </header>

  <main class="max-w-xl mx-auto px-4 py-16 w-full flex-1 flex items-center justify-center">
    <div class="bg-white rounded-3xl border border-rose-200 shadow-sm p-8 text-center w-full">
      <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-5">
        <i data-lucide="shield-alert" class="w-8 h-8"></i>
      </div>
      <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-rose-50 text-rose-700 mb-3">
        Akses Dibatasi (403)
      </span>
      <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Tidak Memiliki Akses ke Divisi Ini</h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-2 leading-relaxed">
        Akun Anda terdaftar sebagai <strong><?= htmlspecialchars($role_text); ?></strong> untuk divisi
        <strong><?= htmlspecialchars($nama_divisi_sendiri); ?></strong> dan tidak dapat mengakses atau mengubah data divisi
        <strong><?= htmlspecialchars($nama_divisi); ?></strong>.
      </p>
      <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
        <?php if ($modul_sendiri): ?>
          <a href="<?= htmlspecialchars($link_divisi_sendiri); ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
            <span>Buka Divisi Saya</span>
          </a>
        <?php endif; ?>
        <a href="index.php" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
          <i data-lucide="home" class="w-4 h-4"></i>
          <span>Ke Beranda</span>
        </a>
      </div>
    </div>
  </main>

  <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500">
    <p>© 2026 Tabon Gawean — BPS Kota Yogyakarta</p>
  </footer>
  <script>lucide.createIcons();</script>
</body>
</html>
<?php
    exit;
}

// Pemetaan tabel database agar seluruh layanan bawaan muncul
$tabel_khusus = [
    'keuangan'                 => 'layanan_keuangan',
    'kepegawaian'              => 'layanan_kepegawaian',
    'administrasi-persuratan'  => 'layanan_administrasi',
    'pengadaan'                => 'layanan_pengadaan',
    'sakip'                    => 'layanan_sakip',
    'rbzi'                     => 'layanan_rb_zi',
    'ppid'                     => 'layanan_ppid',
    'statistik-sektoral'       => 'layanan_sektoral',
    'tim-ipds'                 => 'layanan_ipds',
    'diseminasi-dokumentasi'   => 'layanan_diseminasi'
];

$tabel_target = $tabel_khusus[$slug] ?? 'layanan_dinamis';
$filter_dinamis = ($tabel_target === 'layanan_dinamis') ? '&slug_modul=eq.' . urlencode($slug) : '';

// 2. PROSES CRUD LAYANAN & DIREKTORI PEGAWAI
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$bisa_kelola) {
        $pesan_error = "Akses ditolak! Anda tidak memiliki izin untuk mengubah data pada divisi ini.";
    } else {
        // --- A. CRUD TAUTAN / LAYANAN ---
        if (isset($_POST['tambah_layanan'])) {
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $url_link     = trim($_POST['url_link'] ?? '');
            $deskripsi    = trim($_POST['deskripsi'] ?? '');
            $kategori     = trim($_POST['kategori'] ?? 'Aplikasi');

            if (!empty($nama_layanan) && !empty($url_link)) {
                $payload = [
                    'nama_layanan' => $nama_layanan,
                    'url_link'     => $url_link,
                    'deskripsi'    => $deskripsi,
                    'kategori'     => $kategori,
                    'urutan'       => 99,
                    'is_deleted'   => 0
                ];

                if ($tabel_target === 'layanan_dinamis') {
                    $payload['slug_modul'] = $slug;
                }

                $res = supabase_request('/rest/v1/' . $tabel_target, 'POST', $payload);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Layanan berhasil ditambahkan!";
                } else {
                    $pesan_error = "Gagal menambah layanan: " . ($res['error'] ?: 'API Error ' . $res['status']);
                }
            } else {
                $pesan_error = "Nama layanan dan URL tautan wajib diisi!";
            }
        }

        if (isset($_POST['edit_layanan'])) {
            $id           = intval($_POST['id'] ?? 0);
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $url_link     = trim($_POST['url_link'] ?? '');
            $deskripsi    = trim($_POST['deskripsi'] ?? '');
            $kategori     = trim($_POST['kategori'] ?? 'Aplikasi');

            if ($id > 0 && !empty($nama_layanan) && !empty($url_link)) {
                $res = supabase_request('/rest/v1/' . $tabel_target . '?id=eq.' . $id . $filter_dinamis, 'PATCH', [
                    'nama_layanan' => $nama_layanan,
                    'url_link'     => $url_link,
                    'deskripsi'    => $deskripsi,
                    'kategori'     => $kategori
                ]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Perubahan layanan berhasil disimpan!";
                } else {
                    $pesan_error = "Gagal memperbarui layanan.";
                }
            } else {
                $pesan_error = "Data layanan tidak valid!";
            }
        }

        if (isset($_POST['hapus_layanan'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/' . $tabel_target . '?id=eq.' . $id . $filter_dinamis, 'PATCH', ['is_deleted' => 1]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Layanan dipindahkan ke Pemulihan.";
                }
            }
        }

        if (isset($_POST['restore_layanan'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/' . $tabel_target . '?id=eq.' . $id . $filter_dinamis, 'PATCH', ['is_deleted' => 0]);
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Layanan berhasil dipulihkan kembali!";
                }
            }
        }

        if (isset($_POST['hapus_permanen_layanan'])) {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $res = supabase_request('/rest/v1/' . $tabel_target . '?id=eq.' . $id . $filter_dinamis, 'DELETE');
                if ($res['status'] >= 200 && $res['status'] < 300) {
                    $pesan_sukses = "Layanan berhasil dihapus secara permanen.";
                }
            }
        }

        // --- B. CRUD DIREKTORI PEGAWAI (Hanya direktori divisi, tidak membuat akun login) ---
        if (isset($_POST['tambah_pegawai'])) {
            $hasil = pegawai_create($slug, $_POST);
            if ($hasil['ok']) {
                $pesan_sukses = $hasil['message'];
            } else {
                $pesan_error = $hasil['message'];
            }
        }

        if (isset($_POST['edit_pegawai'])) {
            $hasil = pegawai_update($_POST['id'] ?? 0, $slug, $_POST);
            if ($hasil['ok']) {
                $pesan_sukses = $hasil['message'];
            } else {
                $pesan_error = $hasil['message'];
            }
        }

        if (isset($_POST['hapus_pegawai'])) {
            $hasil = pegawai_delete($_POST['id'] ?? 0, $slug);
            if ($hasil['ok']) {
                $pesan_sukses = $hasil['message'];
            } else {
                $pesan_error = $hasil['message'];
            }
        }
    }
}

// 3. Ambil data layanan AKTIF dari tabel target
$endpoint_aktif = ($tabel_target === 'layanan_dinamis')
    ? '/rest/v1/' . $tabel_target . '?slug_modul=eq.' . urlencode($slug) . '&is_deleted=eq.0&order=urutan.asc'
    : '/rest/v1/' . $tabel_target . '?is_deleted=eq.0&order=urutan.asc';

$query_layanan = supabase_request($endpoint_aktif);
$daftar_layanan = (!empty($query_layanan['data']) && is_array($query_layanan['data'])) ? $query_layanan['data'] : [];

// 4. Ambil data layanan TERHAPUS untuk menu pemulihan (hanya untuk pengelola)
$daftar_sampah = [];
if ($bisa_kelola) {
    $endpoint_sampah = ($tabel_target === 'layanan_dinamis')
        ? '/rest/v1/' . $tabel_target . '?slug_modul=eq.' . urlencode($slug) . '&is_deleted=eq.1&order=id.desc'
        : '/rest/v1/' . $tabel_target . '?is_deleted=eq.1&order=id.desc';

    $query_sampah = supabase_request($endpoint_sampah);
    $daftar_sampah = (!empty($query_sampah['data']) && is_array($query_sampah['data'])) ? $query_sampah['data'] : [];
}
$jumlah_sampah = count($daftar_sampah);

// 5. Ambil data Direktori Pegawai divisi ini
$daftar_pegawai = pegawai_list_by_divisi($slug);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($label_tim_header); ?> - Tabon Gawean</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between">

  <!-- Header Navigasi -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-3">
      
      <!-- Sisi Kiri: Logo Bersih & Nama Tim -->
      <div class="flex items-center gap-4 min-w-0">
        <a href="index.php" class="flex items-center hover:opacity-90 transition shrink-0">
          <img src="assets/logo.png?v=4" alt="Tabon Gawean" class="h-10 sm:h-12 w-auto object-contain drop-shadow-sm">
        </a>
        <span class="h-7 w-px bg-slate-200 hidden sm:block"></span>
        <span class="text-sm sm:text-base font-bold text-slate-800 hidden sm:block truncate">
          <?= htmlspecialchars($label_tim_header); ?>
        </span>
      </div>

      <!-- Sisi Kanan: Identitas User, Switcher (Super Admin), Beranda, & Pemulihan -->
      <div class="flex items-center gap-2.5 shrink-0">
        <div class="text-right hidden md:block mr-1">
          <p class="text-xs font-bold text-slate-800 leading-tight"><?= htmlspecialchars($user_login['nama'] ?? 'Pengguna'); ?></p>
          <span class="text-[10px] uppercase font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md inline-block mt-0.5">
            <?= htmlspecialchars($role_text); ?>
          </span>
        </div>

        <?php if (is_super_admin() && count($semua_modul) > 1): ?>
          <select 
            onchange="if (this.value) window.location.href = 'divisi.php?slug=' + encodeURIComponent(this.value);"
            title="Pindah ke Divisi Lain"
            class="hidden lg:block px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 outline-none cursor-pointer transition max-w-[190px]"
          >
            <?php foreach ($semua_modul as $sm): ?>
              <option value="<?= htmlspecialchars($sm['slug']); ?>" <?= ($sm['slug'] === $slug) ? 'selected' : ''; ?>>
                <?= htmlspecialchars($sm['nama_modul']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>

        <a 
          href="index.php" 
          class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition border border-slate-200 shadow-sm"
        >
          <i data-lucide="arrow-left" class="w-4 h-4 text-slate-500"></i>
          <span class="hidden sm:inline">Kembali ke Beranda</span>
        </a>

        <?php if ($bisa_kelola): ?>
          <button 
            type="button" 
            onclick="bukaModalSampahLayanan()" 
            title="Buka menu pemulihan layanan terhapus"
            class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition border border-slate-200 shadow-sm"
          >
            <i data-lucide="archive-restore" class="w-4 h-4 text-slate-500"></i>
            <span class="hidden sm:inline">Pemulihan</span>
            <?php if ($jumlah_sampah > 0): ?>
              <span class="px-2 py-0.5 rounded-full text-xs font-extrabold bg-rose-500 text-white leading-none">
                <?= $jumlah_sampah; ?>
              </span>
            <?php endif; ?>
          </button>
        <?php endif; ?>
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

    <!-- Banner Info Modul Tim -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 mb-8 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <div class="flex items-start gap-5">
        <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 shadow-sm">
          <i data-lucide="<?= htmlspecialchars($ikon_divisi); ?>" class="w-7 h-7"></i>
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="inline-block px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider">
              Modul Operasional Tim
            </span>
            <?php if ($bisa_kelola): ?>
              <span class="inline-block px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-bold uppercase tracking-wider">
                <?= is_super_admin() ? 'Super Admin' : 'Admin Divisi'; ?>
              </span>
            <?php else: ?>
              <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[11px] font-bold uppercase tracking-wider">
                Baca Saja
              </span>
            <?php endif; ?>
          </div>
          <h2 class="text-2xl font-extrabold text-slate-900 leading-tight">
            Layanan <?= htmlspecialchars($nama_divisi); ?>
          </h2>
          <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">
            <?= htmlspecialchars($deskripsi_divisi ?: 'Portal berkas kerja dan modul aplikasi internal tim.'); ?>
          </p>
        </div>
      </div>

      <?php if ($bisa_kelola): ?>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <button 
            type="button" 
            onclick="bukaModalTambahLayanan()" 
            title="Tambah Link Baru"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition"
          >
            <i data-lucide="link-2" class="w-4 h-4"></i>
            <span>Tambah Link</span>
          </button>

          <button 
            type="button" 
            onclick="bukaModalTambahPegawai()" 
            title="Tambah Pegawai ke Direktori"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition"
          >
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Tambah Pegawai</span>
          </button>
        </div>
      <?php endif; ?>
    </div>

    <!-- BAGIAN 1: DAFTAR TAUTAN & LAYANAN -->
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
          <i data-lucide="layout-grid" class="w-5 h-5 text-blue-600"></i>
          <span>Tautan & Layanan Kerja</span>
          <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/70 text-slate-600">
            <?= count($daftar_layanan); ?>
          </span>
        </h3>
      </div>
    </div>

    <!-- Grid Daftar Layanan -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
      <?php if (empty($daftar_layanan) && !$bisa_kelola): ?>
        <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs sm:text-sm text-slate-400">
          Belum ada tautan layanan aktif pada divisi ini.
        </div>
      <?php endif; ?>

      <?php foreach ($daftar_layanan as $l): ?>
        <?php
          $raw_url = trim($l['url_link'] ?? '');
          $link_tujuan = (!empty($raw_url) && !preg_match("~^(?:f|ht)tps?://~i", $raw_url)) ? "https://" . $raw_url : $raw_url;
        ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between hover:border-blue-400 hover:shadow-md transition">
          <div>
            <div class="flex items-center justify-between mb-4">
              <span class="text-[11px] font-medium px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                <?= htmlspecialchars($l['kategori'] ?: 'Aplikasi'); ?>
              </span>

              <?php if ($bisa_kelola): ?>
                <!-- Tombol Edit & Hapus (Hanya muncul jika berhak kelola) -->
                <div class="flex items-center gap-1">
                  <button 
                    type="button" 
                    onclick='bukaModalEditLayanan(<?= json_encode($l); ?>)'
                    title="Edit Layanan"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition"
                  >
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                  </button>

                  <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" onsubmit="return confirm('Pindahkan layanan ini ke Pemulihan?');" class="inline">
                    <input type="hidden" name="id" value="<?= $l['id']; ?>">
                    <button 
                      type="submit" 
                      name="hapus_layanan" 
                      title="Hapus Layanan"
                      class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition"
                    >
                      <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <h4 class="font-bold text-slate-900 text-base leading-snug">
              <?= htmlspecialchars($l['nama_layanan']); ?>
            </h4>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed line-clamp-3">
              <?= htmlspecialchars($l['deskripsi']); ?>
            </p>
          </div>

          <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="<?= htmlspecialchars($link_tujuan); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:text-blue-700 transition">
              <span>Buka Tautan</span>
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            </a>

            <a href="detail.php?tabel=<?= urlencode($tabel_target); ?>&id=<?= $l['id']; ?>" class="text-[11px] text-slate-400 hover:text-slate-600 transition">
              Detail
            </a>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($bisa_kelola): ?>
        <!-- Tombol Tambah Layanan Baru -->
        <button 
          type="button" 
          onclick="bukaModalTambahLayanan()" 
          class="group min-h-[200px] rounded-2xl border-2 border-dashed border-slate-300 hover:border-blue-500 hover:bg-blue-50/50 p-6 flex flex-col items-center justify-center text-center transition"
        >
          <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition shadow-sm mb-3">
            <i data-lucide="plus" class="w-6 h-6"></i>
          </div>
          <span class="font-bold text-slate-700 group-hover:text-blue-600 text-sm transition">
            Tambah Link
          </span>
          <p class="text-xs text-slate-400 mt-1">
            Tambahkan tautan atau berkas kerja <?= htmlspecialchars($label_tim_header); ?>
          </p>
        </button>
      <?php endif; ?>
    </div>

    <!-- BAGIAN 2: DIREKTORI PEGAWAI (EMPLOYEE DIRECTORY) -->
    <section class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="p-6 sm:px-8 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
            <i data-lucide="users" class="w-5 h-5"></i>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h3 class="text-base sm:text-lg font-bold text-slate-900">
                Direktori Pegawai — <?= htmlspecialchars($nama_divisi); ?>
              </h3>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700">
                <?= count($daftar_pegawai); ?> Pegawai
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
              Daftar pegawai pada divisi ini (catatan direktori internal, terpisah dari akun login portal).
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <?php if (!empty($daftar_pegawai)): ?>
            <div class="relative">
              <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
              <input 
                type="text" 
                id="cariPegawaiInput" 
                placeholder="Cari pegawai..." 
                class="pl-8 pr-3 py-2 rounded-xl border border-slate-200 text-xs outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition w-44 sm:w-52"
              >
            </div>
          <?php endif; ?>

          <?php if ($bisa_kelola): ?>
            <button 
              type="button" 
              onclick="bukaModalTambahPegawai()" 
              title="Tambah Pegawai ke Direktori"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition"
            >
              <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
              <span>Tambah Pegawai</span>
            </button>
          <?php endif; ?>
        </div>
      </div>

      <?php if (empty($daftar_pegawai)): ?>
        <div class="p-10 text-center">
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="users" class="w-6 h-6"></i>
          </div>
          <h4 class="text-sm font-bold text-slate-700">Belum ada data pegawai di direktori</h4>
          <p class="text-xs text-slate-400 mt-1">
            <?= $bisa_kelola ? 'Klik tombol "Tambah Pegawai" untuk menambahkan pegawai ke direktori divisi ini.' : 'Data direktori pegawai untuk divisi ini belum tersedia.'; ?>
          </p>
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50 border-b border-slate-200 font-bold uppercase text-[10px] text-slate-500 tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Nama & NIP</th>
                <th class="px-6 py-3.5">Jabatan</th>
                <th class="px-6 py-3.5">Kontak</th>
                <th class="px-6 py-3.5">Status</th>
                <?php if ($bisa_kelola): ?>
                  <th class="px-6 py-3.5 text-right">Aksi</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white" id="tabelPegawaiBody">
              <?php foreach ($daftar_pegawai as $p): ?>
                <?php
                  $nama_p = $p['nama_pegawai'] ?? 'Pegawai';
                  $inisial = strtoupper(substr(trim($nama_p), 0, 1));
                  $status_p = $p['status'] ?? 'Aktif';
                  $status_cls = [
                    'Aktif'         => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Cuti'          => 'bg-amber-50 text-amber-700 border-amber-200',
                    'Tugas Belajar' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'Nonaktif'      => 'bg-slate-100 text-slate-600 border-slate-200'
                  ][$status_p] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                  $search_blob = strtolower(trim(($nama_p) . ' ' . ($p['nip'] ?? '') . ' ' . ($p['jabatan'] ?? '') . ' ' . ($p['email'] ?? '')));
                ?>
                <tr class="baris-pegawai hover:bg-slate-50/70 transition" data-search="<?= htmlspecialchars($search_blob); ?>">
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 font-bold flex items-center justify-center shrink-0">
                        <?= htmlspecialchars($inisial); ?>
                      </div>
                      <div>
                        <p class="font-bold text-slate-900 text-xs sm:text-sm"><?= htmlspecialchars($nama_p); ?></p>
                        <p class="text-[11px] text-slate-400">
                          <?= !empty($p['nip']) ? 'NIP: ' . htmlspecialchars($p['nip']) : 'NIP: -'; ?>
                        </p>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 font-medium text-slate-700">
                    <?= htmlspecialchars(!empty($p['jabatan']) ? $p['jabatan'] : '-'); ?>
                  </td>
                  <td class="px-6 py-4">
                    <p class="text-slate-700"><?= htmlspecialchars(!empty($p['email']) ? $p['email'] : '-'); ?></p>
                    <?php if (!empty($p['no_hp'])): ?>
                      <p class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($p['no_hp']); ?></p>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?= $status_cls; ?>">
                      <?= htmlspecialchars($status_p); ?>
                    </span>
                  </td>
                  <?php if ($bisa_kelola): ?>
                    <td class="px-6 py-4 text-right">
                      <div class="inline-flex items-center gap-1">
                        <button 
                          type="button" 
                          onclick='bukaModalEditPegawai(<?= json_encode($p); ?>)' 
                          title="Edit Pegawai"
                          class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 inline-flex items-center justify-center transition"
                        >
                          <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>

                        <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" onsubmit="return confirm('Hapus <?= htmlspecialchars($nama_p); ?> dari direktori pegawai divisi ini?');" class="inline">
                          <input type="hidden" name="id" value="<?= intval($p['id']); ?>">
                          <button 
                            type="submit" 
                            name="hapus_pegawai" 
                            title="Hapus Pegawai"
                            class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center transition"
                          >
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

  </main>

  <?php if ($bisa_kelola): ?>
    <!-- MODAL 1: TAMBAH LAYANAN -->
    <div id="modalTambahLayanan" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="plus-circle" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Tambah Link</h3>
          </div>
          <button type="button" onclick="tutupModalTambahLayanan()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Layanan / Aplikasi *</label>
            <input type="text" name="nama_layanan" required placeholder="Contoh: Formulir Kinerja" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">URL / Tautan Link *</label>
            <input type="text" name="url_link" required placeholder="https://..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori</label>
            <input type="text" name="kategori" value="Aplikasi" placeholder="Aplikasi / Panduan / Berkas" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Singkat</label>
            <textarea name="deskripsi" rows="3" placeholder="Jelaskan kegunaan tautan ini..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"></textarea>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalTambahLayanan()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="tambah_layanan" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Simpan Link</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 2: EDIT LAYANAN -->
    <div id="modalEditLayanan" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="pencil" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Edit Link</h3>
          </div>
          <button type="button" onclick="tutupModalEditLayanan()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" class="space-y-4">
          <input type="hidden" name="id" id="edit_layanan_id">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Layanan / Aplikasi *</label>
            <input type="text" name="nama_layanan" id="edit_layanan_nama" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">URL / Tautan Link *</label>
            <input type="text" name="url_link" id="edit_layanan_url" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kategori</label>
            <input type="text" name="kategori" id="edit_layanan_kategori" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition">
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Singkat</label>
            <textarea name="deskripsi" id="edit_layanan_deskripsi" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"></textarea>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalEditLayanan()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="edit_layanan" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
              <i data-lucide="check" class="w-4 h-4"></i>
              <span>Simpan Perubahan</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 3: PEMULIHAN LAYANAN -->
    <div id="modalSampahLayanan" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-2xl w-full p-6 sm:p-8 flex flex-col max-h-[85vh]">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
              <i data-lucide="archive-restore" class="w-5 h-5"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-base sm:text-lg">Pemulihan Layanan</h3>
              <p class="text-xs text-slate-400">Daftar tautan/layanan yang dihapus dari modul ini</p>
            </div>
          </div>
          <button type="button" onclick="tutupModalSampahLayanan()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <div class="overflow-y-auto pr-1 flex-1 space-y-3">
          <?php if ($jumlah_sampah === 0): ?>
            <div class="text-center py-10">
              <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                <i data-lucide="check" class="w-6 h-6"></i>
              </div>
              <p class="text-xs font-semibold text-slate-500">Tidak ada layanan yang terhapus.</p>
            </div>
          <?php else: ?>
            <?php foreach ($daftar_sampah as $sl): ?>
              <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <h4 class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($sl['nama_layanan']); ?></h4>
                  <p class="text-xs text-slate-500 line-clamp-1 mt-0.5"><?= htmlspecialchars($sl['deskripsi'] ?: $sl['url_link']); ?></p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" class="inline">
                    <input type="hidden" name="id" value="<?= $sl['id']; ?>">
                    <button 
                      type="submit" 
                      name="restore_layanan" 
                      title="Pulihkan Layanan Ini"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 transition"
                    >
                      <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                      <span>Pulihkan</span>
                    </button>
                  </form>

                  <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" onsubmit="return confirm('Peringatan: Layanan ini akan dihapus secara permanen. Lanjutkan?');" class="inline">
                    <input type="hidden" name="id" value="<?= $sl['id']; ?>">
                    <button 
                      type="submit" 
                      name="hapus_permanen_layanan" 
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
          <button type="button" onclick="tutupModalSampahLayanan()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL 4: TAMBAH PEGAWAI DIREKTORI -->
    <div id="modalTambahPegawai" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <i data-lucide="user-plus" class="w-5 h-5"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-base sm:text-lg">Tambah Pegawai</h3>
              <p class="text-[11px] text-slate-400">Divisi: <?= htmlspecialchars($nama_divisi); ?></p>
            </div>
          </div>
          <button type="button" onclick="tutupModalTambahPegawai()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" class="space-y-4">
          <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-100 text-[11px] text-blue-700">
            Catatan: Menambahkan pegawai di sini hanya mencatat data ke direktori divisi dan <strong>tidak membuat akun login portal</strong>.
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Lengkap Pegawai *</label>
            <input type="text" name="nama_pegawai" required placeholder="Contoh: Siti Rahmawati, S.ST" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">NIP</label>
              <input type="text" name="nip" placeholder="199xxxxxxxxxxxxxxx" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jabatan / Peran Tim</label>
              <input type="text" name="jabatan" placeholder="Contoh: Statistisi Ahli Muda" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Dinas</label>
              <input type="email" name="email" placeholder="nama@bps.go.id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP / WhatsApp</label>
              <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Keaktifan</label>
            <select name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition bg-white">
              <option value="Aktif">Aktif</option>
              <option value="Cuti">Cuti</option>
              <option value="Tugas Belajar">Tugas Belajar</option>
              <option value="Nonaktif">Nonaktif</option>
            </select>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalTambahPegawai()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="tambah_pegawai" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition flex items-center gap-1.5">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span>Simpan Pegawai</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 5: EDIT PEGAWAI DIREKTORI -->
    <div id="modalEditPegawai" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
              <i data-lucide="pencil" class="w-5 h-5"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-base sm:text-lg">Edit Data Pegawai</h3>
          </div>
          <button type="button" onclick="tutupModalEditPegawai()" class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
            <i data-lucide="x" class="w-5 h-5"></i>
          </button>
        </div>

        <form method="POST" action="divisi.php?slug=<?= urlencode($slug); ?>" class="space-y-4">
          <input type="hidden" name="id" id="edit_pegawai_id">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Lengkap Pegawai *</label>
            <input type="text" name="nama_pegawai" id="edit_pegawai_nama" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">NIP</label>
              <input type="text" name="nip" id="edit_pegawai_nip" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jabatan / Peran Tim</label>
              <input type="text" name="jabatan" id="edit_pegawai_jabatan" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Dinas</label>
              <input type="email" name="email" id="edit_pegawai_email" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP / WhatsApp</label>
              <input type="text" name="no_hp" id="edit_pegawai_hp" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Keaktifan</label>
            <select name="status" id="edit_pegawai_status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition bg-white">
              <option value="Aktif">Aktif</option>
              <option value="Cuti">Cuti</option>
              <option value="Tugas Belajar">Tugas Belajar</option>
              <option value="Nonaktif">Nonaktif</option>
            </select>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" onclick="tutupModalEditPegawai()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
              Batal
            </button>
            <button type="submit" name="edit_pegawai" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition flex items-center gap-1.5">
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

    // Filter pencarian direktori pegawai
    const cariPegawaiInput = document.getElementById('cariPegawaiInput');
    if (cariPegawaiInput) {
      cariPegawaiInput.addEventListener('input', function() {
        const kw = this.value.toLowerCase().trim();
        document.querySelectorAll('.baris-pegawai').forEach(row => {
          const blob = row.getAttribute('data-search') || '';
          if (kw === '' || blob.includes(kw)) {
            row.classList.remove('hidden');
          } else {
            row.classList.add('hidden');
          }
        });
      });
    }

    // Kontrol Modal Tambah Layanan
    function bukaModalTambahLayanan() {
      const el = document.getElementById('modalTambahLayanan');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalTambahLayanan() {
      const el = document.getElementById('modalTambahLayanan');
      if (el) el.classList.add('hidden');
    }

    // Kontrol Modal Edit Layanan
    function bukaModalEditLayanan(data) {
      const el = document.getElementById('modalEditLayanan');
      if (!el) return;
      document.getElementById('edit_layanan_id').value = data.id || '';
      document.getElementById('edit_layanan_nama').value = data.nama_layanan || '';
      document.getElementById('edit_layanan_url').value = data.url_link || '';
      document.getElementById('edit_layanan_kategori').value = data.kategori || 'Aplikasi';
      document.getElementById('edit_layanan_deskripsi').value = data.deskripsi || '';
      el.classList.remove('hidden');
    }
    function tutupModalEditLayanan() {
      const el = document.getElementById('modalEditLayanan');
      if (el) el.classList.add('hidden');
    }

    // Kontrol Modal Pemulihan Layanan
    function bukaModalSampahLayanan() {
      const el = document.getElementById('modalSampahLayanan');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalSampahLayanan() {
      const el = document.getElementById('modalSampahLayanan');
      if (el) el.classList.add('hidden');
    }

    // Kontrol Modal Tambah Pegawai
    function bukaModalTambahPegawai() {
      const el = document.getElementById('modalTambahPegawai');
      if (el) el.classList.remove('hidden');
    }
    function tutupModalTambahPegawai() {
      const el = document.getElementById('modalTambahPegawai');
      if (el) el.classList.add('hidden');
    }

    // Kontrol Modal Edit Pegawai
    function bukaModalEditPegawai(data) {
      const el = document.getElementById('modalEditPegawai');
      if (!el) return;
      document.getElementById('edit_pegawai_id').value = data.id || '';
      document.getElementById('edit_pegawai_nama').value = data.nama_pegawai || '';
      document.getElementById('edit_pegawai_nip').value = data.nip || '';
      document.getElementById('edit_pegawai_jabatan').value = data.jabatan || '';
      document.getElementById('edit_pegawai_email').value = data.email || '';
      document.getElementById('edit_pegawai_hp').value = data.no_hp || '';
      document.getElementById('edit_pegawai_status').value = data.status || 'Aktif';
      el.classList.remove('hidden');
    }
    function tutupModalEditPegawai() {
      const el = document.getElementById('modalEditPegawai');
      if (el) el.classList.add('hidden');
    }
  </script>
</body>
</html>
