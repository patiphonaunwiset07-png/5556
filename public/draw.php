<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
page_head('สุ่มของขวัญ', ['../assets/css/board.css', 'css/public.css'], 'draw-page', 'api/draw.php');
?>
<header class="top">
    <span class="pill">🎁 <?= h(config('event_title')) ?></span>
    <span class="row"><a class="pill" href="./">ลงทะเบียน</a><a class="pill" href="../admin/">🛡️ สำหรับสตาฟ</a></span>
</header>
<?php
$canManage = true; // หน้าสาธารณะมีทุกปุ่ม
require __DIR__ . '/../includes/draw_view.php';
?>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<?php
page_foot(['../assets/js/board.js', '../assets/js/wheel.js', '../assets/js/draw.js']);
