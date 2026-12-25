<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/photo.php';

require_post();
$name = input('name');
$year = input('year');
if ($name === '' || mb_strlen($name) > 100) {
    throw new UserError('กรุณากรอกชื่อ (ไม่เกิน 100 ตัวอักษร)');
}
if (!in_array($year, config('years'), true)) {
    throw new UserError('กรุณาเลือกชั้นปี');
}
$photo = save_photo($_FILES['photo'] ?? []);
$token = bin2hex(random_bytes(16));
try {
    // ได้เลขสุ่มทันที เข้ารอบสุ่มของขวัญได้เลย
    locked(fn () => q('INSERT INTO registrations (token, name, year_level, photo, lucky_number) VALUES (?, ?, ?, ?, ?)',
        [$token, $name, $year, $photo, next_lucky()]));
} catch (Throwable $e) {
    delete_photo($photo);
    throw $e;
}
json_out(['token' => $token]);
