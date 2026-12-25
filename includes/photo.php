<?php
declare(strict_types=1);

/** ตรวจและเข้ารหัสรูปใหม่เป็น JPEG (ตัดข้อมูลแฝงทิ้ง) คืนชื่อไฟล์ใน uploads/ */
function save_photo(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new UserError('กรุณาแนบรูปของขวัญ');
    }
    if ($file['size'] > 6 * 1024 * 1024) {
        throw new UserError('รูปใหญ่เกิน 6 MB');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new UserError('รองรับเฉพาะรูป JPG, PNG, WEBP');
    }
    if ($info[0] * $info[1] > 16_000_000) {
        throw new UserError('ขนาดรูปใหญ่เกินไป');
    }
    $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
    if (!$src) {
        throw new UserError('อ่านไฟล์รูปไม่ได้');
    }
    $scale = min(1, 900 / max($info[0], $info[1]));
    $w = max(1, (int) round($info[0] * $scale));
    $h = max(1, (int) round($info[1] * $scale));
    $dst = imagecreatetruecolor($w, $h);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!imagejpeg($dst, UPLOAD_DIR . $name, 78)) {
        throw new RuntimeException('cannot write to uploads/');
    }
    return $name;
}

function delete_photo(string $name): void
{
    $path = UPLOAD_DIR . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}
