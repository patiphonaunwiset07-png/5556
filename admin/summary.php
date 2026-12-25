<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$me = page_staff();
page_head('สรุปยอด', ['css/admin.css']);
admin_header($me, 'summary');
?>
<main class="card body">
    <div class="stats four">
        <div class="box"><b id="sTotal">0</b><small>ลงทะเบียนทั้งหมด</small></div>
        <div class="box"><b id="sVerified">0</b><small>ส่งของขวัญแล้ว</small></div>
        <div class="box"><b id="sDrawn">0</b><small>ถูกจับไปแล้ว</small></div>
        <div class="box"><b id="sHanded">0</b><small>บันทึกมอบของแล้ว</small></div>
    </div>
    <div class="two">
        <section><h3>แยกตามชั้นปี</h3><div id="byYear" data-years="<?= h(json_encode(config('years'), JSON_UNESCAPED_UNICODE)) ?>"></div></section>
        <section><h3>ของขวัญที่จับไปแล้ว</h3><div id="pairs" class="list one"></div></section>
    </div>
</main>
<?php page_foot(['../assets/js/board.js', 'js/summary.js']);
