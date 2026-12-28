<?php
// login.php
require_once __DIR__ . '/auth.php';

// Jika sudah login, langsung alihkan ke index.php
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_input = strtolower(trim($_POST['email_user'] ?? ''));
    $password       = trim($_POST['password'] ?? '');

    // Otomatis tambahkan @bps.go.id jika pengguna belum mengetikkannya
    if (!empty($username_input)) {
        if (!str_contains($username_input, '@')) {
            $email = $username_input . '@bps.go.id';
        } else {
            $email = $username_input;
        }
    } else {
        $email = '';
    }

    if (empty($email) || empty($password)) {
        $pesan_error = 'Nama pengguna dan kata sandi wajib diisi!';
    } elseif ($password !== SHARED_PASSWORD) {
        $pesan_error = 'Kata sandi salah!';
    } else {
        // Cari email di Supabase
        $query = supabase_request('/rest/v1/users?select=*&email=eq.' . urlencode($email) . '&limit=1');
        $user  = $query['data'][0] ?? null;

        if ($user) {
            // Set session login dengan role ternormalisasi
            $_SESSION['user'] = [
                'id'     => $user['id'],
                'nama'   => $user['nama'],
                'email'  => $user['email'],
                'role'   => normalize_role($user['role'] ?? 'pegawai'),
                'divisi' => $user['divisi'] ?? null
            ];
            header('Location: index.php');
            exit;
        } else {
            $pesan_error = 'Akun (' . htmlspecialchars($email) . ') tidak terdaftar dalam sistem. Hubungi Admin!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk Portal - Tabon Gawean</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }

    /* Animasi Gelembung Abstrak Alami */
    @keyframes morphBubble1 {
      0%, 100% {
        transform: translate(0px, 0px) rotate(0deg) scale(1);
        border-radius: 55% 45% 35% 65% / 60% 35% 65% 40%;
      }
      50% {
        transform: translate(30px, -30px) rotate(15deg) scale(1.06);
        border-radius: 35% 65% 65% 35% / 50% 60% 40% 50%;
      }
    }

    @keyframes morphBubble2 {
      0%, 100% {
        transform: translate(0px, 0px) rotate(0deg) scale(0.96);
        border-radius: 40% 60% 55% 45% / 45% 55% 45% 55%;
      }
      50% {
        transform: translate(-28px, 30px) rotate(-18deg) scale(1.08);
        border-radius: 60% 40% 35% 65% / 65% 35% 65% 35%;
      }
    }

    @keyframes morphBubble3 {
      0%, 100% {
        transform: translate(0px, 0px) rotate(0deg) scale(1);
        border-radius: 50% 50% 40% 60% / 60% 40% 60% 40%;
      }
      50% {
        transform: translate(25px, 25px) rotate(18deg) scale(1.08);
        border-radius: 65% 35% 60% 40% / 40% 65% 35% 60%;
      }
    }

    @keyframes morphBubbleLeftCenter {
      0%, 100% {
        transform: translate(0px, 0px) rotate(0deg) scale(1);
        border-radius: 60% 40% 50% 50% / 55% 45% 55% 45%;
      }
      50% {
        transform: translate(20px, -25px) rotate(12deg) scale(1.05);
        border-radius: 45% 55% 60% 40% / 50% 60% 40% 50%;
      }
    }

    /* Animasi Mengambang Halus Maskot */
    @keyframes floatMascot {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-7px); }
    }

    .bubble-flow-1 { animation: morphBubble1 8.5s ease-in-out infinite; }
    .bubble-flow-2 { animation: morphBubble2 9.5s ease-in-out infinite; }
    .bubble-flow-3 { animation: morphBubble3 7.5s ease-in-out infinite; }
    .bubble-flow-left { animation: morphBubbleLeftCenter 10s ease-in-out infinite; }
    .anim-mascot-box { animation: floatMascot 4s ease-in-out infinite; }

    /* Gaya tombol aktif saat input difokuskan */
    .btn-active-focus {
      background-color: #2563eb !important;
      color: #ffffff !important;
      box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.35) !important;
      border-color: rgba(96, 165, 250, 0.4) !important;
    }

    /* Canvas Efek Jejak Kilau Blink-Blink */
    #sparkleCanvas {
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      pointer-events: none;
      z-index: 5;
    }
  </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-3 sm:p-6 relative overflow-x-hidden antialiased">

  <!-- ================= CANVAS EFEK KILAU / BLINK JALUR KURSOR ================= -->
  <canvas id="sparkleCanvas"></canvas>

  <!-- ================= LATAR BELAKANG GELEMBUNG ================= -->
  <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
    <div class="bubble-flow-1 absolute top-4 left-8 w-44 sm:w-48 h-44 sm:h-48 bg-gradient-to-tr from-blue-500/35 via-cyan-400/35 to-sky-200/25 border border-cyan-400/40 backdrop-blur-sm shadow-lg shadow-blue-300/20"></div>
    <div class="bubble-flow-left absolute top-1/2 -translate-y-1/2 -left-8 sm:left-4 lg:left-10 w-56 sm:w-64 lg:w-72 h-56 sm:h-64 lg:h-72 bg-gradient-to-tr from-sky-400/35 via-blue-400/30 to-cyan-300/25 border border-cyan-400/45 backdrop-blur-sm shadow-xl shadow-blue-300/25"></div>
    <div class="bubble-flow-2 absolute bottom-12 left-8 sm:left-14 w-16 sm:w-20 h-16 sm:h-20 bg-gradient-to-tr from-cyan-400/45 to-blue-500/35 border border-cyan-300/50 shadow-md"></div>
    <div class="bubble-flow-2 absolute bottom-6 right-8 w-52 sm:w-60 h-52 sm:h-60 bg-gradient-to-bl from-indigo-500/40 via-blue-600/35 to-sky-400/25 border border-blue-400/50 backdrop-blur-sm shadow-xl shadow-indigo-400/20"></div>
    <div class="bubble-flow-3 absolute top-12 right-1/4 w-32 sm:w-36 h-32 sm:h-36 bg-gradient-to-br from-cyan-400/40 via-sky-400/30 to-blue-200/20 border border-sky-400/45 backdrop-blur-sm shadow-md"></div>
    <div class="bubble-flow-1 absolute top-1/3 right-8 w-16 sm:w-20 h-16 sm:h-20 bg-gradient-to-bl from-blue-500/40 to-indigo-500/35 border border-blue-300/40 shadow-sm"></div>
  </div>

  <!-- ================= KOTAKAN UTAMA LOGIN (TERKUNCI 2 KOLOM) ================= -->
  <div id="loginCard" class="w-full max-w-3xl bg-white/95 backdrop-blur-md rounded-3xl shadow-2xl shadow-slate-300/60 overflow-hidden grid grid-cols-2 border border-slate-200/90 my-auto relative z-10 min-w-[580px]">
    
    <!-- SISI KIRI: Sambutan & Maskot Animasi Bersih -->
    <div class="bg-white p-5 sm:p-7 flex flex-col justify-between relative border-r border-slate-100">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200/70 text-blue-700 text-[10px] font-bold uppercase tracking-wider mb-2.5">
          <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
          <span>Layanan Terpadu • MANDALA KRIDA</span>
        </div>

        <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 tracking-tight leading-tight mb-1.5">
          Selamat Datang di <br>
          <span class="text-blue-600">Tabon Gawean</span>
        </h1>

        <p class="text-[11px] sm:text-xs text-slate-500 leading-relaxed">
          Silakan masuk untuk mengakses seluruh tautan kerja, arsip administrasi, dan laporan kinerja Anda kapan pun dan di mana pun.
        </p>
      </div>

      <!-- ANIMASI MASKOT -->
      <div class="my-auto py-2 flex items-center justify-center">
        <div class="w-full max-w-[270px] sm:max-w-[310px] h-52 sm:h-60 relative flex items-center justify-center anim-mascot-box">
          <video 
            id="vidMaskot"
            autoplay 
            loop 
            muted 
            playsinline 
            class="w-full h-full object-contain pointer-events-none"
            style="mix-blend-mode: multiply; background-color: transparent;"
          >
            <source src="assets/maskot.webm" type="video/webm">
            <source src="assets/maskot.mp4" type="video/mp4">
          </video>
        </div>
      </div>

      <!-- BAGIAN BAWAH: Teks Terintegrasi Satu Pintu -->
      <div class="pt-3 border-t border-slate-100 flex items-center gap-2.5 text-left">
        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
          <i data-lucide="layers" class="w-4 h-4"></i>
        </div>
        <div>
          <p class="text-[11px] font-bold text-slate-800 leading-tight">Terintegrasi Satu Pintu</p>
          <p class="text-[10px] text-slate-400">Arsip & aplikasi operasional terpadu</p>
        </div>
      </div>
    </div>

    <!-- SISI KANAN: Form Login Biru Navy (Presisi di Tengah Vertikal) -->
    <div class="bg-[#0f3b75] p-5 sm:p-7 flex flex-col justify-between text-white relative">
      <div class="absolute inset-0 bg-gradient-to-br from-blue-900/40 via-transparent to-blue-950/60 pointer-events-none"></div>

      <!-- 1. HEADER: Logo di Atas -->
      <div class="relative z-10 flex justify-center pt-1">
        <img 
          src="assets/logo.png?v=4" 
          alt="Tabon Gawean" 
          class="h-8 sm:h-9 w-auto object-contain brightness-0 invert drop-shadow"
        >
      </div>

      <!-- 2. KONTEN FORM: Diberi my-auto agar turun ke tengah & presisi -->
      <div class="relative z-10 my-auto py-2 flex flex-col gap-3">
        <!-- Judul Rata Kiri -->
        <div class="text-left">
          <h2 class="text-sm sm:text-base lg:text-lg font-bold tracking-tight text-white">
            Masuk ke Akun Anda
          </h2>
          <div class="h-0.5 w-8 bg-blue-400 rounded-full mt-1"></div>
        </div>

        <?php if (!empty($pesan_error)): ?>
          <div class="p-2 rounded-xl bg-rose-500/20 border border-rose-400/30 text-rose-100 text-[11px] flex items-center gap-2 backdrop-blur-md">
            <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0 text-rose-300"></i>
            <span><?= htmlspecialchars($pesan_error); ?></span>
          </div>
        <?php endif; ?>

        <!-- Form Input -->
        <form method="POST" action="login.php" class="space-y-2.5">
          <!-- Input Email -->
          <div>
            <label class="block text-[10px] font-semibold text-blue-100 mb-1 uppercase tracking-wider">
              Email Pengguna
            </label>
            <div class="flex items-center rounded-xl bg-white overflow-hidden shadow-inner border border-transparent focus-within:ring-2 focus-within:ring-blue-400/60 transition">
              <input 
                type="text" 
                name="email_user" 
                id="inputEmail"
                required 
                placeholder="nama.pengguna"
                value="<?= htmlspecialchars(str_replace('@bps.go.id', '', $_POST['email_user'] ?? '')); ?>"
                class="w-full min-w-0 px-3 py-2 text-slate-800 text-xs placeholder-slate-400 outline-none font-medium bg-transparent input-trigger"
              >
              <span class="bg-slate-100 text-slate-500 font-bold text-[10px] sm:text-[11px] px-2 sm:px-2.5 py-2 border-l border-slate-200 select-none shrink-0">
                @bps.go.id
              </span>
            </div>
          </div>

          <!-- Input Kata Sandi -->
          <div>
            <label class="block text-[10px] font-semibold text-blue-100 mb-1 uppercase tracking-wider">
              Kata Sandi
            </label>
            <div class="relative">
              <input 
                type="password" 
                name="password" 
                id="inputPassword"
                required 
                placeholder="••••••••"
                class="w-full px-3 py-2 rounded-xl bg-white text-slate-800 text-xs placeholder-slate-400 outline-none focus:ring-2 focus:ring-blue-400/60 transition font-medium pr-9 input-trigger"
              >
              <button 
                type="button" 
                onclick="toggleLihatPassword()" 
                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition cursor-pointer"
              >
                <i data-lucide="eye" id="iconEye" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </div>

          <!-- Tombol Masuk Portal -->
          <div class="pt-0.5">
            <button 
              type="submit" 
              id="btnMasukPortal"
              class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white text-[#0f3b75] hover:bg-blue-600 hover:text-white border border-transparent hover:border-blue-400/40 font-extrabold text-xs shadow-md hover:shadow-lg hover:shadow-blue-500/25 transition-all duration-200 flex items-center justify-center gap-2 active:scale-95 cursor-pointer"
            >
              <span>Masuk Portal</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </form>

        <!-- Informasi Kata Sandi Internal -->
        <div class="pt-2 border-t border-white/15">
          <div class="flex items-start gap-2 text-blue-100/90 text-[11px] leading-relaxed bg-white/10 p-2.5 rounded-xl border border-white/10">
            <i data-lucide="info" class="w-3.5 h-3.5 text-blue-300 shrink-0 mt-0.5"></i>
            <span>
              <strong>Perhatian:</strong> Gunakan kata sandi internal yang sudah dibagikan untuk mengakses sistem.
            </span>
          </div>
        </div>
      </div>

      <!-- 3. FOOTER: Keamanan Portal di Bawah -->
      <div class="relative z-10 pb-1 text-center text-[9px] text-blue-200/60">
        Keamanan Portal &bull; Akses Terbatas Pegawai BPS
      </div>
    </div>

  </div>

  <script>
    lucide.createIcons();

    function toggleLihatPassword() {
      const input = document.getElementById('inputPassword');
      const icon = document.getElementById('iconEye');
      if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
      } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
      }
      lucide.createIcons();
    }

    // Ubah warna tombol saat input email atau kata sandi sedang aktif / diklik
    const inputTriggers = document.querySelectorAll('.input-trigger');
    const btnMasuk = document.getElementById('btnMasukPortal');

    inputTriggers.forEach(input => {
      input.addEventListener('focus', () => {
        btnMasuk.classList.add('btn-active-focus');
      });
      input.addEventListener('blur', () => {
        setTimeout(() => {
          if (!document.activeElement.classList.contains('input-trigger')) {
            btnMasuk.classList.remove('btn-active-focus');
          }
        }, 100);
      });
    });

    // Pastikan video autoplay
    window.addEventListener('DOMContentLoaded', () => {
      const vid = document.getElementById('vidMaskot');
      if (vid) {
        vid.muted = true;
        vid.play().catch(e => console.log("Autoplay video:", e));
      }
    });

    // ================= SCRIPT EFEK BLINK / KILAU JEJAK KURSOR DI LUAR KOTAK =================
    const canvas = document.getElementById('sparkleCanvas');
    const ctx = canvas.getContext('2d');
    const card = document.getElementById('loginCard');

    let width = (canvas.width = window.innerWidth);
    let height = (canvas.height = window.innerHeight);

    window.addEventListener('resize', () => {
      width = canvas.width = window.innerWidth;
      height = canvas.height = window.innerHeight;
    });

    const particles = [];
    const trailPoints = [];
    const colors = [
      'rgba(56, 189, 248, ',   // Sky blue
      'rgba(96, 165, 250, ',   // Blue
      'rgba(129, 140, 248, ',  // Indigo
      'rgba(34, 211, 238, '    // Cyan
    ];

    // Fungsi cek apakah kursor di dalam kotak login
    function isInsideCard(x, y) {
      if (!card) return false;
      const rect = card.getBoundingClientRect();
      return x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom;
    }

    // Partikel bintang kerlap-kerlip
    class Sparkle {
      constructor(x, y) {
        this.x = x + (Math.random() - 0.5) * 16;
        this.y = y + (Math.random() - 0.5) * 16;
        this.size = Math.random() * 3.5 + 1.5;
        this.color = colors[Math.floor(Math.random() * colors.length)];
        this.life = 1;
        this.decay = Math.random() * 0.035 + 0.02;
        this.vx = (Math.random() - 0.5) * 1.5;
        this.vy = (Math.random() - 0.5) * 1.5;
        this.rotation = Math.random() * Math.PI;
      }

      update() {
        this.x += this.vx;
        this.y += this.vy;
        this.life -= this.decay;
        this.rotation += 0.08;
      }

      draw() {
        if (this.life <= 0) return;
        ctx.save();
        ctx.translate(this.x, this.y);
        ctx.rotate(this.rotation);

        // Bintang bersinar 4 sisi (kilau / blink)
        ctx.fillStyle = this.color + this.life + ')';
        ctx.shadowBlur = 8;
        ctx.shadowColor = this.color + '0.8)';
        
        ctx.beginPath();
        const r = this.size * this.life;
        ctx.moveTo(0, -r * 2);
        ctx.quadraticCurveTo(0, 0, r * 2, 0);
        ctx.quadraticCurveTo(0, 0, 0, r * 2);
        ctx.quadraticCurveTo(0, 0, -r * 2, 0);
        ctx.quadraticCurveTo(0, 0, 0, -r * 2);
        ctx.closePath();
        ctx.fill();

        ctx.restore();
      }
    }

    // Rekam pergerakan mouse hanya di luar kotak login
    window.addEventListener('mousemove', (e) => {
      if (isInsideCard(e.clientX, e.clientY)) return;

      trailPoints.push({ x: e.clientX, y: e.clientY, life: 1 });

      // Tambahkan beberapa partikel kilau saat digerakkan
      for (let i = 0; i < 2; i++) {
        particles.push(new Sparkle(e.clientX, e.clientY));
      }
    });

    // Render loop animasi
    function animate() {
      ctx.clearRect(0, 0, width, height);

      // Gambar garis jejak kursor halus berkilau
      if (trailPoints.length > 1) {
        for (let i = 0; i < trailPoints.length - 1; i++) {
          const p1 = trailPoints[i];
          const p2 = trailPoints[i + 1];

          ctx.save();
          ctx.beginPath();
          ctx.moveTo(p1.x, p1.y);
          ctx.lineTo(p2.x, p2.y);
          ctx.strokeStyle = 'rgba(56, 189, 248, ' + (p1.life * 0.45) + ')';
          ctx.lineWidth = p1.life * 3;
          ctx.shadowBlur = 10;
          ctx.shadowColor = 'rgba(56, 189, 248, 0.7)';
          ctx.lineCap = 'round';
          ctx.stroke();
          ctx.restore();
        }
      }

      // Update & kurangi umur titik garis jejak
      for (let i = trailPoints.length - 1; i >= 0; i--) {
        trailPoints[i].life -= 0.045;
        if (trailPoints[i].life <= 0) {
          trailPoints.splice(i, 1);
        }
      }

      // Update & render partikel kilau bintang
      for (let i = particles.length - 1; i >= 0; i--) {
        particles[i].update();
        particles[i].draw();
        if (particles[i].life <= 0) {
          particles.splice(i, 1);
        }
      }

      requestAnimationFrame(animate);
    }

    animate();
  </script>
</body>
</html>