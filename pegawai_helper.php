<?php
// pegawai_helper.php
// Pengelola data Direktori Pegawai per divisi (hanya direktori, TIDAK membuat akun login).
// Otomatis menggunakan tabel Supabase `direktori_pegawai` jika tersedia, atau penyimpanan JSON lokal sebagai fallback.

require_once __DIR__ . '/koneksi.php';

/**
 * Cek apakah tabel `direktori_pegawai` tersedia di Supabase.
 */
function pegawai_pakai_supabase() {
    static $tersedia = null;
    if ($tersedia !== null) {
        return $tersedia;
    }

    $res = supabase_request('/rest/v1/direktori_pegawai?select=id&limit=1');
    $tersedia = ($res['status'] >= 200 && $res['status'] < 300);
    return $tersedia;
}

/**
 * Lokasi file JSON fallback untuk Direktori Pegawai.
 */
function pegawai_local_path() {
    $data_dir = __DIR__ . '/data';
    if (!is_dir($data_dir)) {
        @mkdir($data_dir, 0775, true);
    }

    if (is_dir($data_dir) && is_writable($data_dir)) {
        return $data_dir . '/direktori_pegawai.json';
    }

    return rtrim(sys_get_temp_dir(), '/\\') . '/tabon_gawean_direktori_pegawai.json';
}

function pegawai_local_load() {
    $path = pegawai_local_path();
    if (!file_exists($path)) {
        return [];
    }

    $raw = @file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function pegawai_local_save(array $rows) {
    $path = pegawai_local_path();
    $json = json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return @file_put_contents($path, $json, LOCK_EX) !== false;
}

/**
 * Ambil daftar pegawai aktif pada divisi tertentu.
 */
function pegawai_list_by_divisi($slug_divisi) {
    $slug_divisi = trim((string)$slug_divisi);
    if ($slug_divisi === '') {
        return [];
    }

    if (pegawai_pakai_supabase()) {
        $res = supabase_request('/rest/v1/direktori_pegawai?select=*&slug_divisi=eq.' . urlencode($slug_divisi) . '&is_deleted=eq.0&order=id.asc');
        return (!empty($res['data']) && is_array($res['data'])) ? $res['data'] : [];
    }

    $all = pegawai_local_load();
    $filtered = [];
    foreach ($all as $row) {
        if (is_array($row) && ($row['slug_divisi'] ?? '') === $slug_divisi && intval($row['is_deleted'] ?? 0) === 0) {
            $filtered[] = $row;
        }
    }

    usort($filtered, function ($a, $b) {
        return intval($a['id'] ?? 0) <=> intval($b['id'] ?? 0);
    });

    return $filtered;
}

/**
 * Hitung jumlah pegawai aktif per slug divisi (untuk ringkasan Super Admin).
 */
function pegawai_count_by_divisi() {
    $counts = [];

    if (pegawai_pakai_supabase()) {
        $res = supabase_request('/rest/v1/direktori_pegawai?select=slug_divisi&is_deleted=eq.0');
        if (!empty($res['data']) && is_array($res['data'])) {
            foreach ($res['data'] as $row) {
                $slug = $row['slug_divisi'] ?? '';
                if ($slug !== '') {
                    $counts[$slug] = ($counts[$slug] ?? 0) + 1;
                }
            }
        }
        return $counts;
    }

    $all = pegawai_local_load();
    foreach ($all as $row) {
        if (is_array($row) && intval($row['is_deleted'] ?? 0) === 0) {
            $slug = $row['slug_divisi'] ?? '';
            if ($slug !== '') {
                $counts[$slug] = ($counts[$slug] ?? 0) + 1;
            }
        }
    }
    return $counts;
}

/**
 * Tambah data pegawai ke direktori divisi (tidak membuat akun login).
 */
function pegawai_create($slug_divisi, array $input) {
    $slug_divisi  = trim((string)$slug_divisi);
    $nama_pegawai = trim((string)($input['nama_pegawai'] ?? ''));
    $nip          = trim((string)($input['nip'] ?? ''));
    $jabatan      = trim((string)($input['jabatan'] ?? ''));
    $email        = trim((string)($input['email'] ?? ''));
    $no_hp        = trim((string)($input['no_hp'] ?? ''));
    $status       = trim((string)($input['status'] ?? 'Aktif')) ?: 'Aktif';

    if ($slug_divisi === '' || $nama_pegawai === '') {
        return ['ok' => false, 'message' => 'Nama pegawai wajib diisi!'];
    }

    $payload = [
        'slug_divisi'  => $slug_divisi,
        'nama_pegawai' => $nama_pegawai,
        'nip'          => $nip,
        'jabatan'      => $jabatan,
        'email'        => $email,
        'no_hp'        => $no_hp,
        'status'       => $status,
        'is_deleted'   => 0
    ];

    if (pegawai_pakai_supabase()) {
        $res = supabase_request('/rest/v1/direktori_pegawai', 'POST', $payload);
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return ['ok' => true, 'message' => 'Data pegawai berhasil ditambahkan ke direktori divisi!'];
        }
        return ['ok' => false, 'message' => 'Gagal menyimpan pegawai: ' . ($res['error'] ?: 'API Error ' . $res['status'])];
    }

    $all = pegawai_local_load();
    $max_id = 0;
    foreach ($all as $row) {
        $max_id = max($max_id, intval($row['id'] ?? 0));
    }

    $payload['id'] = $max_id + 1;
    $payload['created_at'] = date('c');
    $all[] = $payload;

    if (pegawai_local_save($all)) {
        return ['ok' => true, 'message' => 'Data pegawai berhasil ditambahkan ke direktori divisi!'];
    }

    return ['ok' => false, 'message' => 'Gagal menyimpan data pegawai ke penyimpanan lokal.'];
}

/**
 * Perbarui data pegawai di direktori divisi (dibatasi pada slug_divisi terkait).
 */
function pegawai_update($id, $slug_divisi, array $input) {
    $id           = intval($id);
    $slug_divisi  = trim((string)$slug_divisi);
    $nama_pegawai = trim((string)($input['nama_pegawai'] ?? ''));
    $nip          = trim((string)($input['nip'] ?? ''));
    $jabatan      = trim((string)($input['jabatan'] ?? ''));
    $email        = trim((string)($input['email'] ?? ''));
    $no_hp        = trim((string)($input['no_hp'] ?? ''));
    $status       = trim((string)($input['status'] ?? 'Aktif')) ?: 'Aktif';

    if ($id <= 0 || $slug_divisi === '' || $nama_pegawai === '') {
        return ['ok' => false, 'message' => 'Data pegawai tidak valid atau nama pegawai kosong!'];
    }

    $payload = [
        'nama_pegawai' => $nama_pegawai,
        'nip'          => $nip,
        'jabatan'      => $jabatan,
        'email'        => $email,
        'no_hp'        => $no_hp,
        'status'       => $status
    ];

    if (pegawai_pakai_supabase()) {
        $res = supabase_request('/rest/v1/direktori_pegawai?id=eq.' . $id . '&slug_divisi=eq.' . urlencode($slug_divisi), 'PATCH', $payload);
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return ['ok' => true, 'message' => 'Data pegawai berhasil diperbarui!'];
        }
        return ['ok' => false, 'message' => 'Gagal memperbarui data pegawai.'];
    }

    $all = pegawai_local_load();
    $found = false;
    foreach ($all as &$row) {
        if (intval($row['id'] ?? 0) === $id && ($row['slug_divisi'] ?? '') === $slug_divisi && intval($row['is_deleted'] ?? 0) === 0) {
            $row['nama_pegawai'] = $nama_pegawai;
            $row['nip']          = $nip;
            $row['jabatan']      = $jabatan;
            $row['email']        = $email;
            $row['no_hp']        = $no_hp;
            $row['status']       = $status;
            $row['updated_at']   = date('c');
            $found = true;
            break;
        }
    }
    unset($row);

    if (!$found) {
        return ['ok' => false, 'message' => 'Data pegawai tidak ditemukan pada divisi ini.'];
    }

    if (pegawai_local_save($all)) {
        return ['ok' => true, 'message' => 'Data pegawai berhasil diperbarui!'];
    }

    return ['ok' => false, 'message' => 'Gagal memperbarui data pegawai.'];
}

/**
 * Hapus data pegawai dari direktori divisi (dibatasi pada slug_divisi terkait).
 */
function pegawai_delete($id, $slug_divisi) {
    $id          = intval($id);
    $slug_divisi = trim((string)$slug_divisi);

    if ($id <= 0 || $slug_divisi === '') {
        return ['ok' => false, 'message' => 'ID pegawai tidak valid!'];
    }

    if (pegawai_pakai_supabase()) {
        $res = supabase_request('/rest/v1/direktori_pegawai?id=eq.' . $id . '&slug_divisi=eq.' . urlencode($slug_divisi), 'DELETE');
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return ['ok' => true, 'message' => 'Data pegawai berhasil dihapus dari direktori.'];
        }
        return ['ok' => false, 'message' => 'Gagal menghapus data pegawai.'];
    }

    $all = pegawai_local_load();
    $new_rows = [];
    $found = false;
    foreach ($all as $row) {
        if (intval($row['id'] ?? 0) === $id && ($row['slug_divisi'] ?? '') === $slug_divisi) {
            $found = true;
            continue;
        }
        $new_rows[] = $row;
    }

    if (!$found) {
        return ['ok' => false, 'message' => 'Data pegawai tidak ditemukan pada divisi ini.'];
    }

    if (pegawai_local_save($new_rows)) {
        return ['ok' => true, 'message' => 'Data pegawai berhasil dihapus dari direktori.'];
    }

    return ['ok' => false, 'message' => 'Gagal menghapus data pegawai.'];
}
