<?php

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/**
 * Validasi dan normalisasi format waktu HH:MM atau HH:MM:SS ke HH:MM:SS.
 */
function parseWaktuSql(string $waktu)
{
    $format = strlen($waktu) === 5 ? 'H:i' : 'H:i:s';
    $dt = DateTime::createFromFormat($format, $waktu);
    if ($dt === false || $dt->format($format) !== $waktu) {
        return false;
    }
    return $dt->format('H:i:s');
}

/**
 * Ambil dan validasi parameter ?id= dari URL untuk PUT dan DELETE.
 */
function ambilIdQuery(): int
{
    if (!isset($_GET['id']) || $_GET['id'] === '') {
        jsonResponse([
            'status' => 'error',
            'message' => 'Parameter query ?id= wajib disertakan.'
        ], 400);
    }

    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        jsonResponse([
            'status' => 'error',
            'message' => 'Parameter ?id= harus berupa bilangan bulat positif.'
        ], 400);
    }

    return $id;
}
