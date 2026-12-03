<?php
require_once '../koneksi.php';
require_once '../session_helper.php';
requireAdmin();

function protectCsvFormula(string $value): string {
    if (preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
        return "'" . $value;
    }

    return $value;
}

$statement = $pdo->query(
    "SELECT nama, kelas, status_memilih
     FROM voters
     ORDER BY id ASC"
);

$output = fopen('php://output', 'wb');
if ($output === false) {
    error_log('Unable to open CSV output stream for voter export.');
    http_response_code(500);
    exit('Ekspor daftar pemilih gagal dibuat.');
}

$filename = 'daftar-pemilih-' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

if (fwrite($output, "\xEF\xBB\xBFsep=;\r\n") === false) {
    error_log('Unable to write CSV preamble for voter export.');
    fclose($output);
    http_response_code(500);
    exit('Ekspor daftar pemilih gagal dibuat.');
}

$headers = ['No', 'Nama Pemilih', 'Kelas', 'Status Memilih'];
if (fputcsv($output, $headers, ';', '"', '', "\r\n") === false) {
    error_log('Unable to write CSV header for voter export.');
    fclose($output);
    http_response_code(500);
    exit('Ekspor daftar pemilih gagal dibuat.');
}

$number = 1;
while ($voter = $statement->fetch(PDO::FETCH_ASSOC)) {
    $row = [
        $number++,
        protectCsvFormula((string)$voter['nama']),
        protectCsvFormula((string)$voter['kelas']),
        (int)$voter['status_memilih'] === 1 ? 'Sudah Memilih' : 'Belum Memilih',
    ];

    if (fputcsv($output, $row, ';', '"', '', "\r\n") === false) {
        error_log('Unable to write voter row to CSV export.');
        fclose($output);
        http_response_code(500);
        exit('Ekspor daftar pemilih gagal dibuat.');
    }
}

fclose($output);
