<?php
// ตั้งค่าระบบ — ถ้าจะใช้ค่าอื่นบนเครื่องจริง ให้สร้าง config/config.local.php ที่ return อาร์เรย์เฉพาะคีย์ที่ต้องการทับ
$config = [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('DB_PORT') ?: '3306',
    'db_name' => getenv('DB_NAME') ?: 'gift_exchange',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_pass' => getenv('DB_PASS') ?: '',
    'event_title' => 'Gift Exchange 2027',
    'years' => ['ปี 1', 'ปี 2', 'ปี 3', 'ปี 4', 'อาจารย์ / ศิษย์เก่า'],
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
return $config;
