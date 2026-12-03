<?php

function loadCandidatePhotos(PDO $pdo, array $candidateIds): array
{
    $candidateIds = array_values(array_unique(array_filter(array_map('intval', $candidateIds), static function ($id) {
        return $id > 0;
    })));

    if (!$candidateIds) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($candidateIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, candidate_id, file_name FROM candidate_photos
         WHERE candidate_id IN ($placeholders)
         ORDER BY id ASC"
    );
    $stmt->execute($candidateIds);

    $photosByCandidate = [];
    foreach ($stmt->fetchAll() as $photo) {
        $photosByCandidate[(int)$photo['candidate_id']][] = $photo;
    }

    return $photosByCandidate;
}

function storeCandidatePhotoUploads(array $files): array
{
    if (!$files) {
        return [];
    }
    if (!isset($files['name']) || !is_array($files['name'])) {
        throw new RuntimeException('Format unggahan foto tidak valid.');
    }

    $uploadDirectory = __DIR__ . '/../uploads/kandidat';
    if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
        throw new RuntimeException('Folder penyimpanan foto tidak tersedia atau tidak dapat ditulis.');
    }

    $savedFiles = [];
    $mimeExtensions = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];
    $fileCount = count($files['name']);

    for ($index = 0; $index < $fileCount; $index++) {
        $uploadError = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($uploadError !== UPLOAD_ERR_OK) {
            $failedFiles = removeCandidatePhotoFiles($savedFiles);
            $message = 'Terjadi kesalahan saat mengunggah salah satu foto.';
            if ($failedFiles) {
                $message .= ' Beberapa file unggahan sementara gagal dibersihkan.';
            }
            throw new RuntimeException($message);
        }

        $temporaryPath = $files['tmp_name'][$index] ?? '';
        $originalName = $files['name'][$index] ?? '';
        $fileSize = (int)($files['size'][$index] ?? 0);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $imageInfo = $temporaryPath !== '' ? @getimagesize($temporaryPath) : false;
        $allowedExtensions = $imageInfo !== false
            ? ($mimeExtensions[$imageInfo['mime'] ?? ''] ?? [])
            : [];

        if (!in_array($extension, $allowedExtensions, true) || $imageInfo === false) {
            $failedFiles = removeCandidatePhotoFiles($savedFiles);
            $message = 'Foto harus berupa gambar JPG, JPEG, PNG, atau WEBP yang valid.';
            if ($failedFiles) {
                $message .= ' Beberapa file unggahan sementara gagal dibersihkan.';
            }
            throw new RuntimeException($message);
        }
        if ($fileSize > 2 * 1024 * 1024) {
            $failedFiles = removeCandidatePhotoFiles($savedFiles);
            $message = 'Ukuran setiap foto maksimal 2 MB.';
            if ($failedFiles) {
                $message .= ' Beberapa file unggahan sementara gagal dibersihkan.';
            }
            throw new RuntimeException($message);
        }

        $fileName = 'kandidat_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $uploadDirectory . '/' . $fileName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            $failedFiles = removeCandidatePhotoFiles($savedFiles);
            $message = 'Gagal menyimpan salah satu foto ke server.';
            if ($failedFiles) {
                $message .= ' Beberapa file unggahan sementara gagal dibersihkan.';
            }
            throw new RuntimeException($message);
        }

        $savedFiles[] = $fileName;
    }

    return $savedFiles;
}

function removeCandidatePhotoFiles(array $fileNames): array
{
    $uploadDirectory = __DIR__ . '/../uploads/kandidat';
    $failedFiles = [];

    foreach (array_unique($fileNames) as $fileName) {
        $fileName = basename((string)$fileName);
        if ($fileName === '') {
            continue;
        }

        $path = $uploadDirectory . '/' . $fileName;
        if (is_file($path) && !unlink($path)) {
            $failedFiles[] = $fileName;
        }
    }

    return $failedFiles;
}
