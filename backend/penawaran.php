<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['status' => 'ok'], 200);
}

$method = $_SERVER['REQUEST_METHOD'];

if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    jsonResponse([
        'status' => 'error',
        'message' => 'Metode HTTP tidak diizinkan.'
    ], 405);
}

/**
 * Validasi input JSON untuk POST dan PUT sekaligus mengecek jam_tutup restoran.
 * Mengembalikan array data bersih yang siap di-bind ke query SQL.
 */
function validasiDanSiapkanPenawaran(mysqli $koneksi, $input): array
{
    if (!is_array($input)) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Format JSON tidak valid.'
        ], 400);
    }

    $wajib_teks_angka = [
        'id_restoran',
        'nama_menu',
        'kategori',
        'harga_asli',
        'harga_diskon',
        'stok',
        'jam_ambil_mulai',
        'jam_ambil_selesai'
    ];

    foreach ($wajib_teks_angka as $field) {
        if (
            !array_key_exists($field, $input) ||
            is_bool($input[$field]) ||
            is_array($input[$field]) ||
            trim((string) $input[$field]) === ''
        ) {
            jsonResponse([
                'status' => 'error',
                'message' => "Field '$field' wajib diisi."
            ], 422);
        }
    }

    if (!array_key_exists('halal', $input) || $input['halal'] === '' || $input['halal'] === null) {
        jsonResponse([
            'status' => 'error',
            'message' => "Field 'halal' wajib diisi."
        ], 422);
    }

    $halal_bool = filter_var($input['halal'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($halal_bool === null) {
        jsonResponse([
            'status' => 'error',
            'message' => "Field 'halal' harus bernilai boolean (true/false)."
        ], 422);
    }
    $halal = $halal_bool ? 1 : 0;

    $id_restoran = filter_var($input['id_restoran'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $harga_asli = filter_var($input['harga_asli'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $harga_diskon = filter_var($input['harga_diskon'], FILTER_VALIDATE_INT);
    $stok = filter_var($input['stok'], FILTER_VALIDATE_INT);

    if ($id_restoran === false || $harga_asli === false || $harga_diskon === false || $stok === false) {
        jsonResponse([
            'status' => 'error',
            'message' => 'id_restoran dan harga_asli harus bilangan bulat positif; harga_diskon dan stok harus bilangan bulat.'
        ], 422);
    }

    $nama_menu = trim((string) $input['nama_menu']);
    if (mb_strlen($nama_menu) > 100) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Nama menu maksimal 100 karakter.'
        ], 422);
    }

    $kategori = trim((string) $input['kategori']);
    $kategori_valid = ['Makanan', 'Minuman', 'Roti'];
    if (!in_array($kategori, $kategori_valid, true)) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Kategori harus salah satu dari: Makanan, Minuman, atau Roti.'
        ], 422);
    }

    if ($harga_diskon <= 0 || $harga_diskon >= $harga_asli) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Harga diskon harus lebih dari 0 dan lebih kecil dari harga asli.'
        ], 422);
    }

    if ($stok < 0) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Stok tidak boleh bernilai negatif.'
        ], 422);
    }

    $jam_mulai_sql = parseWaktuSql(trim((string) $input['jam_ambil_mulai']));
    $jam_selesai_sql = parseWaktuSql(trim((string) $input['jam_ambil_selesai']));

    if ($jam_mulai_sql === false || $jam_selesai_sql === false) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Format jam ambil tidak valid. Gunakan format HH:MM (contoh: 19:30).'
        ], 422);
    }

    if ($jam_selesai_sql <= $jam_mulai_sql) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Jam ambil selesai harus setelah jam ambil mulai.'
        ], 422);
    }

    $stmt_cek = $koneksi->prepare('SELECT jam_tutup FROM restoran WHERE id = ?');
    $stmt_cek->bind_param('i', $id_restoran);
    $stmt_cek->execute();
    $res_cek = $stmt_cek->get_result();

    if ($res_cek->num_rows === 0) {
        $stmt_cek->close();
        jsonResponse([
            'status' => 'error',
            'message' => 'Restoran dengan ID tersebut tidak ditemukan.'
        ], 422);
    }

    $restoran = $res_cek->fetch_assoc();
    $stmt_cek->close();

    if ($jam_selesai_sql > $restoran['jam_tutup']) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Jam ambil selesai tidak boleh melewati jam tutup restoran (' . substr($restoran['jam_tutup'], 0, 5) . ').'
        ], 422);
    }

    return [
        'id_restoran' => $id_restoran,
        'nama_menu' => $nama_menu,
        'kategori' => $kategori,
        'harga_asli' => $harga_asli,
        'harga_diskon' => $harga_diskon,
        'stok' => $stok,
        'jam_ambil_mulai' => $jam_mulai_sql,
        'jam_ambil_selesai' => $jam_selesai_sql,
        'halal' => $halal
    ];
}

try {
    require_once __DIR__ . '/koneksi.php';

    if ($method === 'GET') {
        $sql = "SELECT 
                    p.id,
                    p.id_restoran,
                    p.nama_menu,
                    p.kategori,
                    p.harga_asli,
                    p.harga_diskon,
                    p.stok,
                    TIME_FORMAT(p.jam_ambil_mulai, '%H:%i') AS jam_ambil_mulai,
                    TIME_FORMAT(p.jam_ambil_selesai, '%H:%i') AS jam_ambil_selesai,
                    p.halal,
                    r.nama AS nama_restoran
                FROM penawaran p
                INNER JOIN restoran r ON p.id_restoran = r.id
                ORDER BY p.jam_ambil_selesai ASC";

        $result = $koneksi->query($sql);
        $items = [];

        while ($row = $result->fetch_assoc()) {
            $items[] = [
                'id' => (int) $row['id'],
                'id_restoran' => (int) $row['id_restoran'],
                'nama_menu' => $row['nama_menu'],
                'kategori' => $row['kategori'],
                'harga_asli' => (int) $row['harga_asli'],
                'harga_diskon' => (int) $row['harga_diskon'],
                'stok' => (int) $row['stok'],
                'jam_ambil_mulai' => $row['jam_ambil_mulai'],
                'jam_ambil_selesai' => $row['jam_ambil_selesai'],
                'halal' => (bool) $row['halal'],
                'nama_restoran' => $row['nama_restoran']
            ];
        }

        jsonResponse([
            'status' => 'success',
            'total' => count($items),
            'data' => $items
        ], 200);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $data = validasiDanSiapkanPenawaran($koneksi, $input);

        $stmt_ins = $koneksi->prepare(
            'INSERT INTO penawaran (id_restoran, nama_menu, kategori, harga_asli, harga_diskon, stok, jam_ambil_mulai, jam_ambil_selesai, halal) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt_ins->bind_param(
            'issiiissi',
            $data['id_restoran'],
            $data['nama_menu'],
            $data['kategori'],
            $data['harga_asli'],
            $data['harga_diskon'],
            $data['stok'],
            $data['jam_ambil_mulai'],
            $data['jam_ambil_selesai'],
            $data['halal']
        );
        $stmt_ins->execute();
        $new_id = $stmt_ins->insert_id;
        $stmt_ins->close();

        jsonResponse([
            'status' => 'success',
            'message' => 'Penawaran berhasil ditambahkan.',
            'id' => $new_id
        ], 201);
    }

    if ($method === 'PUT') {
        $id = ambilIdQuery();

        // Cek keberadaan ID penawaran lebih dulu agar ID tidak ada mengembalikan 404
        $stmt_ada = $koneksi->prepare('SELECT id FROM penawaran WHERE id = ?');
        $stmt_ada->bind_param('i', $id);
        $stmt_ada->execute();
        if ($stmt_ada->get_result()->num_rows === 0) {
            $stmt_ada->close();
            jsonResponse([
                'status' => 'error',
                'message' => 'Data penawaran tidak ditemukan.'
            ], 404);
        }
        $stmt_ada->close();

        $input = json_decode(file_get_contents('php://input'), true);
        $data = validasiDanSiapkanPenawaran($koneksi, $input);

        $stmt_upd = $koneksi->prepare(
            'UPDATE penawaran 
             SET id_restoran = ?, nama_menu = ?, kategori = ?, harga_asli = ?, harga_diskon = ?, stok = ?, jam_ambil_mulai = ?, jam_ambil_selesai = ?, halal = ?
             WHERE id = ?'
        );
        $stmt_upd->bind_param(
            'issiiissii',
            $data['id_restoran'],
            $data['nama_menu'],
            $data['kategori'],
            $data['harga_asli'],
            $data['harga_diskon'],
            $data['stok'],
            $data['jam_ambil_mulai'],
            $data['jam_ambil_selesai'],
            $data['halal'],
            $id
        );
        $stmt_upd->execute();
        $stmt_upd->close();

        jsonResponse([
            'status' => 'success',
            'message' => 'Penawaran berhasil diperbarui.',
            'id' => $id
        ], 200);
    }

    if ($method === 'DELETE') {
        $id = ambilIdQuery();

        $stmt_del = $koneksi->prepare('DELETE FROM penawaran WHERE id = ?');
        $stmt_del->bind_param('i', $id);
        $stmt_del->execute();
        $terhapus = $stmt_del->affected_rows;
        $stmt_del->close();

        if ($terhapus === 0) {
            jsonResponse([
                'status' => 'error',
                'message' => 'Data penawaran tidak ditemukan.'
            ], 404);
        }

        jsonResponse([
            'status' => 'success',
            'message' => 'Penawaran berhasil dihapus.',
            'id' => $id
        ], 200);
    }

} catch (Throwable $e) {
    error_log('API penawaran.php Error: ' . $e->getMessage());

    jsonResponse([
        'status' => 'error',
        'message' => 'Terjadi gangguan pada server saat memproses permintaan.'
    ], 500);
}
