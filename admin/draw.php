<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$me = page_staff();
$canManage = $me['role'] === 'admin'; // ปุ่มสุ่มแจกทั้งหมด/รีเซ็ต
page_head('สุ่มของขวัญ', ['css/admin.css'], $canManage ? 'is-admin' : '');
admin_header($me, 'draw');
require __DIR__ . '/../includes/draw_view.php';
?>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<?php
page_foot(['../assets/js/board.js', '../assets/js/wheel.js', '../assets/js/draw.js']);
