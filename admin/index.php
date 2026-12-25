<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$me = page_staff();
page_head('สแกนและรายชื่อ', ['css/admin.css'], $me['role'] === 'admin' ? 'is-admin' : '');
admin_header($me, 'index');
?>
<main class="card body grid-side">
    <section>
        <div class="box danger">
            <div class="row"><strong class="grow">📷 สแกน QR รับของขวัญ</strong>
                <button id="scanToggle" class="btn primary small">เปิดกล้องสแกน</button></div>
            <label><input type="checkbox" id="continuous" checked>สแกนต่อเนื่อง + เสียง</label>
            <div id="reader" hidden></div>
            <form id="codeForm" class="row">
                <input id="code" class="grow code" placeholder="หรือพิมพ์รหัส เช่น REG-001" autocomplete="off">
                <button class="btn dark">ยืนยัน</button>
            </form>
        </div>
        <div class="stats">
            <div class="box"><b id="sTotal">0</b><small>ลงทะเบียน</small></div>
            <div class="box"><b id="sVerified">0</b><small>รับของแล้ว</small></div>
            <div class="box"><b id="sPending">0</b><small>รอสแกน</small></div>
            <div class="box"><b id="sLeft">0</b><small>ยังไม่ถูกจับ</small></div>
        </div>
    </section>
    <section>
        <div class="row">
            <input id="search" class="grow" placeholder="ค้นหาชื่อ / ชั้นปี / รหัส / เลขสุ่ม...">
            <select id="filter" class="auto">
                <option value="all">ทั้งหมด</option><option value="verified">รับแล้ว</option>
                <option value="pending">รอสแกน</option><option value="notdrawn">ยังไม่ถูกจับ</option>
            </select>
        </div>
        <div id="list" class="list"></div>
    </section>
</main>
<dialog id="editDialog" class="dialog">
    <h3>แก้ไขผู้ลงทะเบียน</h3>
    <form id="editForm" method="dialog">
        <input type="hidden" name="id">
        <label>ชื่อ<input name="name" required maxlength="100"></label>
        <label>ชั้นปี<select name="year"><?php foreach (config('years') as $y): ?><option><?= h($y) ?></option><?php endforeach; ?></select></label>
        <div class="row"><button type="button" class="btn grow" data-close>ยกเลิก</button><button class="btn primary grow">บันทึก</button></div>
    </form>
</dialog>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<?php
page_foot(['../assets/js/board.js', 'js/scan.js']);
