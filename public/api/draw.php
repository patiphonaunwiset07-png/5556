<?php
// หน้าสุ่มสาธารณะ: เปิดให้ทุกคนกดได้ทุกคำสั่ง (รวมรีเซ็ต/สุ่มแจกทั้งหมด) ไม่ต้องล็อกอิน
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/draw_actions.php';

$action = input('action', 'list');
if ($action === 'list') {
    json_out(board_data());
}
require_post();
if ($action === 'handover') {
    handover_action('หน้าสาธารณะ');
}
draw_action($action, 'หน้าสาธารณะ');
