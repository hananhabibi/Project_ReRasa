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
 * Validasi rating harus angka 0.0 s.d. 5.0 dengan maksimal 1 angka desimal.
 * Mengembalikan string/float ternormalisasi (1 desimal) atau false jika tidak valid.
 */
function parseRatingSatuDesimal($rawRating)
{
    if (is_bool($rawRating) || is_array($rawRating) || $rawRating === null) {
        return false;
    }

    $str = trim((string) $rawRating);
    if ($str === '' || !preg_match('/^(?:[0-4](?:\.[0-9])?|5(?:\.0)?)$/', $str)) {
        return false;
    }

    $val = (float) $str;
    if ($val < 0.0 || $val > 5.0) {
        return false;
    }

    return number_format($val, 1, '.', '');
}

/**
 * Validasi input JSON untuk POST dan PUT restoran.
 */
function validasiDanSiapkanRestoran($input): array
{
    if (!is_array($input)) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Format JSON tidak valid.'
        ], 400);
    }

    $wajib = ['nama', 'alamat', 'jam_tutup', 'rating'];
    foreach ($wajib as $field) {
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

    $nama = trim((string) $input['nama']);
    if (mb_strlen($nama) > 100) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Nama restoran maksimal 100 karakter.'
        ], 422);
    }

    $alamat = trim((string) $input['alamat']);
    if (mb_strlen($alamat) > 500) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Alamat restoran maksimal 500 karakter.'
        ], 422);
    }

    $jam_tutup_sql = parseWaktuSql(trim((string) $input['jam_tutup']));
    if ($jam_tutup_sql === false) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Format jam_tutup tidak valid. Gunakan format HH:MM (contoh: 22:00).'
        ], 422);
    }

    $rating_str = parseRatingSatuDesimal($input['rating']);
    if ($rating_str === false) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Rating harus berupa angka 0.0 sampai 5.0 dengan maksimal 1 angka desimal (contoh: 4.8).'
        ], 422);
    }

    return [
        'nama' => $nama,
        'alamat' => $alamat,
        'jam_tutup' => $jam_tutup_sql,
        'rating' => $rating_str
    ];
}

try {
    require_once __DIR__ . '/koneksi.php';

    if ($method === 'GET') {
        $sql = "SELECT
                    r.id,
                    r.nama,
                    r.alamat,
                    TIME_FORMAT(r.jam_tutup, '%H:%i') AS jam_tutup,
                    r.rating,
                    COUNT(p.id) AS jumlah_penawaran
                FROM restoran r
                LEFT JOIN penawaran p ON p.id_restoran = r.id
                GROUP BY r.id, r.nama, r.alamat, r.jam_tutup, r.rating
                ORDER BY r.id ASC";

        $result = $koneksi->query($sql);
        $items = [];

        while ($row = $result->fetch_assoc()) {
            $items[] = [
                'id' => (int) $row['id'],
                'nama' => $row['nama'],
                'alamat' => $row['alamat'],
                'jam_tutup' => $row['jam_tutup'],
                'rating' => (float) $row['rating'],
                'jumlah_penawaran' => (int) $row['jumlah_penawaran']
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
        $data = validasiDanSiapkanRestoran($input);

        $stmt_ins = $koneksi->prepare(
            'INSERT INTO restoran (nama, alamat, jam_tutup, rating) VALUES (?, ?, ?, ?)'
        );
        $stmt_ins->bind_param(
            'ssss',
            $data['nama'],
            $data['alamat'],
            $data['jam_tutup'],
            $data['rating']
        );
        $stmt_ins->execute();
        $new_id = $stmt_ins->insert_id;
        $stmt_ins->close();

        jsonResponse([
            'status' => 'success',
            'message' => 'Restoran berhasil ditambahkan.',
            'id' => $new_id
        ], 201);
    }

    if ($method === 'PUT') {
        $id = ambilIdQuery();

        // Cek keberadaan restoran lebih dulu agar ID tidak ada mengembalikan 404
        $stmt_ada = $koneksi->prepare('SELECT id FROM restoran WHERE id = ?');
        $stmt_ada->bind_param('i', $id);
        $stmt_ada->execute();
        if ($stmt_ada->get_result()->num_rows === 0) {
            $stmt_ada->close();
            jsonResponse([
                'status' => 'error',
                'message' => 'Data restoran tidak ditemukan.'
            ], 404);
        }
        $stmt_ada->close();

        $input = json_decode(file_get_contents('php://input'), true);
        $data = validasiDanSiapkanRestoran($input);

        // Cegah jam_tutup baru lebih awal dari jam_ambil_selesai penawaran yang sudah ada
        $stmt_max = $koneksi->prepare(
            'SELECT TIME_FORMAT(MAX(jam_ambil_selesai), \'%H:%i\') AS max_selesai, MAX(jam_ambil_selesai) AS max_selesai_sql
             FROM penawaran
             WHERE id_restoran = ?'
        );
        $stmt_max->bind_param('i', $id);
        $stmt_max->execute();
        $row_max = $stmt_max->get_result()->fetch_assoc();
        $stmt_max->close();

        if (!empty($row_max['max_selesai_sql']) && $data['jam_tutup'] < $row_max['max_selesai_sql']) {
            jsonResponse([
                'status' => 'error',
                'message' => 'Jam tutup baru tidak boleh lebih awal dari jam ambil selesai penawaran yang ada (' . $row_max['max_selesai'] . ').'
            ], 422);
        }

        $stmt_upd = $koneksi->prepare(
            'UPDATE restoran
             SET nama = ?, alamat = ?, jam_tutup = ?, rating = ?
             WHERE id = ?'
        );
        $stmt_upd->bind_param(
            'ssssi',
            $data['nama'],
            $data['alamat'],
            $data['jam_tutup'],
            $data['rating'],
            $id
        );
        $stmt_upd->execute();
        $stmt_upd->close();

        jsonResponse([
            'status' => 'success',
            'message' => 'Data restoran berhasil diperbarui.',
            'id' => $id
        ], 200);
    }

    if ($method === 'DELETE') {
        $id = ambilIdQuery();

        try {
            $stmt_del = $koneksi->prepare('DELETE FROM restoran WHERE id = ?');
            $stmt_del->bind_param('i', $id);
            $stmt_del->execute();
            $terhapus = $stmt_del->affected_rows;
            $stmt_del->close();
        } catch (mysqli_sql_exception $e) {
            // 1451 = Cannot delete or update a parent row: a foreign key constraint fails
            if ((int) $e->getCode() === 1451 || $e->getSqlState() === '23000') {
                jsonResponse([
                    'status' => 'error',
                    'message' => 'Restoran tidak dapat dihapus karena masih memiliki penawaran aktif atau terdaftar.'
                ], 409);
            }
            throw $e;
        }

        if ($terhapus === 0) {
            jsonResponse([
                'status' => 'error',
                'message' => 'Data restoran tidak ditemukan.'
            ], 404);
        }

        jsonResponse([
            'status' => 'success',
            'message' => 'Restoran berhasil dihapus.',
            'id' => $id
        ], 200);
    }

} catch (Throwable $e) {
    error_log('API restoran.php Error: ' . $e->getMessage());

    jsonResponse([
        'status' => 'error',
        'message' => 'Terjadi gangguan pada server saat memproses permintaan.'
    ], 500);
}