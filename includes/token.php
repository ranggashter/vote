<?php
function generateToken(PDO $pdo): string {
    for ($i = 0; $i < 20; $i++) {
        $angka = str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);
        $huruf = chr(random_int(65, 90));
        $token = 'EV' . $angka . $huruf;

        $stmt = $pdo->prepare("SELECT 1 FROM voters WHERE token = ? LIMIT 1");
        $stmt->execute([$token]);
        if (!$stmt->fetch()) {
            return $token;
        }
    }

    throw new RuntimeException('Gagal membuat token unik. Coba lagi.');
}
