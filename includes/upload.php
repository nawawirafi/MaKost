<?php
declare(strict_types=1);

/**
 * Validasi & Kompresi Ringan Unggahan Foto Kost (Keamanan Upload MaKost)
 * - Validasi MIME asli dengan finfo
 * - Pembatasan ukuran file (default 3 MB) & jumlah file
 * - Kompresi ringan & resize otomatis (maks lebar 1280px) menggunakan GD
 */

function handleKostPhotoUploads(array $files, int $kostId): array
{
    $cfg = appConfig()['upload'];
    $targetDir = $cfg['dir'];
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $uploadedPaths = [];
    $errors = [];

    if (empty($files['name']) || !is_array($files['name'])) {
        return ['paths' => [], 'errors' => []];
    }

    $count = count($files['name']);
    $processed = 0;

    for ($i = 0; $i < $count; $i++) {
        $errCode = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($processed >= $cfg['max_files']) {
            $errors[] = 'Maksimal ' . $cfg['max_files'] . ' foto per unggahan.';
            break;
        }

        if ($errCode !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah salah satu foto (kode error ' . $errCode . ').';
            continue;
        }

        $tmpPath = (string) $files['tmp_name'][$i];
        $size = (int) $files['size'][$i];
        $origName = (string) $files['name'][$i];

        if ($size <= 0 || $size > $cfg['max_size_bytes']) {
            $errors[] = 'Foto "' . $origName . '" melebihi batas ukuran 3 MB.';
            continue;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!array_key_exists($mime, $cfg['allowed_mimes'])) {
            $errors[] = 'Foto "' . $origName . '" bukan format gambar yang didukung (hanya JPG, PNG, WebP).';
            continue;
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            $errors[] = 'File "' . $origName . '" bukan gambar yang valid.';
            continue;
        }

        $ext = $cfg['allowed_mimes'][$mime];
        $safeFilename = sprintf('kost-%d-%s.%s', $kostId, bin2hex(random_bytes(8)), $ext);
        $destPath = $targetDir . DIRECTORY_SEPARATOR . $safeFilename;

        $saved = compressAndSaveImage($tmpPath, $destPath, $mime, (int) $cfg['max_width'], (int) $cfg['jpeg_quality']);
        if (!$saved) {
            // Fallback aman jika ekstensi GD belum aktif di server lokal
            if (!move_uploaded_file($tmpPath, $destPath)) {
                $errors[] = 'Gagal menyimpan foto "' . $origName . '".';
                continue;
            }
        }

        $uploadedPaths[] = $cfg['web_path'] . '/' . $safeFilename;
        $processed++;
    }

    return ['paths' => $uploadedPaths, 'errors' => $errors];
}

function compressAndSaveImage(string $srcPath, string $destPath, string $mime, int $maxWidth, int $quality): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($srcPath),
        'image/png'  => @imagecreatefrompng($srcPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
        default      => false,
    };

    if (!$src) {
        return false;
    }

    $width = imagesx($src);
    $height = imagesy($src);

    if ($width > $maxWidth && $width > 0) {
        $newWidth = $maxWidth;
        $newHeight = (int) round(($height / $width) * $newWidth);
        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent);
        }

        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($src);
        $src = $canvas;
    }

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($src, $destPath, $quality),
        'image/png'  => imagepng($src, $destPath, 7),
        'image/webp' => function_exists('imagewebp') ? imagewebp($src, $destPath, $quality) : false,
        default      => false,
    };

    imagedestroy($src);
    return (bool) $ok;
}
