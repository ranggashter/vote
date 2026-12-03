<?php
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../session_helper.php';
requirePemilih();

$stmt = $pdo->prepare("SELECT id, nama, kelas, token, rfid_uid, status_memilih FROM voters WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['voter_id']]);
$pemilih = $stmt->fetch();

if (!$pemilih) {
    session_destroy();
    header('Location: ' . baseUrl() . 'login.php');
    exit;
}

if ((int)$pemilih['status_memilih'] === 1) {
    header('Location: ' . baseUrl() . 'pemilih/sudah_memilih.php');
    exit;
}

csrfToken();
