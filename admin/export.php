<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff(true);

/** กัน Excel ตีความข้อความจากผู้ใช้เป็นสูตร */
$safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="gift_exchange_report_' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['รหัสอ้างอิง', 'ชื่อเจ้าของของขวัญ', 'ชั้นปี', 'เวลาลงทะเบียน', 'สถานะรับของ', 'เลขสุ่ม', 'สตาฟผู้สแกน', 'สถานะการจับ', 'ผู้ได้รับของขวัญ', 'เวลามอบ'], ',', '"', '');
foreach (q('SELECT * FROM registrations ORDER BY id') as $row) {
    $r = reg_view($row);
    fputcsv($out, array_map($safe, [
        $r['code'], $r['name'], $r['year'], $row['created_at'],
        $r['verified'] ? 'รับของแล้ว' : 'รอสแกน', $r['lucky'] ?? '-', $r['verified_by'] ?? '-',
        $r['drawn'] ? 'จับแล้ว' : 'ยังไม่จับ', $r['receiver'] ?? '-', $r['handed_at'] ?? '-',
    ]), ',', '"', '');
}
