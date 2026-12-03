<?php
require_once '_guard.php';

// ============================================
// 1. VALIDASI METHOD
// ============================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kandidat.php');
    exit;
}

// ============================================
// 2. VALIDASI CSRF TOKEN
// ============================================
$csrf = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    $_SESSION['flash_error'] = 'Sesi tidak valid. Silakan coba lagi.';
    header('Location: kandidat.php');
    exit;
}

// ============================================
// 3. VALIDASI INPUT
// ============================================
$candidate_id = (int)($_POST['candidate_id'] ?? 0);
$voter_id     = (int)$_SESSION['voter_id'];

if ($candidate_id <= 0) {
    $_SESSION['flash_error'] = 'Kandidat tidak valid.';
    header('Location: kandidat.php');
    exit;
}

// Pastikan kandidat ada
$stmt = $pdo->prepare("SELECT id FROM candidates WHERE id = ? LIMIT 1");
$stmt->execute([$candidate_id]);
if (!$stmt->fetch()) {
    $_SESSION['flash_error'] = 'Kandidat tidak ditemukan.';
    header('Location: kandidat.php');
    exit;
}

// ============================================
// 4. CEK STATUS PEMILIHAN
// ============================================
$stmt = $pdo->query("SELECT status_pemilihan FROM settings LIMIT 1");
$setting = $stmt->fetch();
if (!$setting || $setting['status_pemilihan'] !== 'dibuka') {
    $_SESSION['flash_error'] = 'Pemilihan sedang ditutup. Tidak dapat memberikan suara.';
    header('Location: kandidat.php');
    exit;
}

// ============================================
// 5. PROSES SIMPAN DENGAN TRANSACTION
// ============================================
try {
    $pdo->beginTransaction();

    // 5a. Cek ulang status_memilih DI DALAM transaction (kunci baris)
    $stmt = $pdo->prepare("SELECT status_memilih FROM voters WHERE id = ? FOR UPDATE");
    $stmt->execute([$voter_id]);
    $voter = $stmt->fetch();

    if (!$voter) {
        throw new RuntimeException('Data pemilih tidak ditemukan.');
    }
    if ((int)$voter['status_memilih'] === 1) {
        throw new RuntimeException('Anda sudah menggunakan hak pilih.');
    }

    // 5b. Insert suara — voter_id UNIQUE akan menolak duplikat di level DB
    $stmt = $pdo->prepare("INSERT INTO votes (voter_id, candidate_id, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$voter_id, $candidate_id]);

    // 5c. Update status pemilih
    $stmt = $pdo->prepare("UPDATE voters SET status_memilih = 1 WHERE id = ?");
    $stmt->execute([$voter_id]);

    // 5d. Commit
    $pdo->commit();

    // Sukses → redirect ke halaman terima kasih
    header('Location: terima_kasih.php');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();

    // Deteksi duplicate entry (SQLSTATE 23000) → artinya sudah memilih
    if ($e->getCode() === '23000') {
        $_SESSION['flash_error'] = 'Anda sudah menggunakan hak pilih. Tidak dapat memilih dua kali.';
    } else {
        $_SESSION['flash_error'] = 'Gagal menyimpan suara: ' . $e->getMessage();
    }
    header('Location: kandidat.php');
    exit;

} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_error'] = $e->getMessage();
    header('Location: kandidat.php');
    exit;
}