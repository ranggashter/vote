<?php
/**
 * koneksi.php
 * Koneksi database menggunakan PDO.
 * Di-include oleh semua halaman yang butuh akses database.
 */

// ===== Konfigurasi =====
$DB_HOST = 'localhost';
$DB_NAME = 'evoting_db';
$DB_USER = 'root';
$DB_PASS = '';   // default XAMPP: kosong

// ===== DSN =====
$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

// ===== Opsi PDO =====
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lempar exception saat error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // hasil fetch = array asosiatif
    PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statement asli (lebih aman)
];

// ===== Buat koneksi =====
try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Jangan tampilkan detail error ke user di produksi.
    // Untuk praktik, tampilkan agar mudah debug:
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}