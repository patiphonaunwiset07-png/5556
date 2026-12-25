<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
page_head('ตั๋วของฉัน', ['css/public.css']);
?>
<header class="top">
    <span class="pill">🎁 <?= h(config('event_title')) ?></span>
    <span class="row"><a class="pill" href="draw.php">🎲 สุ่มของขวัญ</a><a class="pill" href="./">ลงทะเบียนใหม่</a></span>
</header>
<main class="card">
    <div id="ticketHead" class="ticket-head">
        <h2 id="ticketTitle">กำลังโหลด...</h2>
        <p id="ticketSub"></p>
    </div>
    <div class="body two">
        <section class="center">
            <div id="qr" class="qr"></div>
            <p>รหัสอ้างอิง: <strong id="code">-</strong></p>
            <button id="saveQr" class="btn small">⬇️ บันทึกรูป QR Code</button>
        </section>
        <section>
            <div id="luckyBox" class="box ok center" hidden>
                <small>หมายเลขสุ่มของขวัญของคุณ</small>
                <div id="lucky" class="huge"></div>
                <small id="verifiedBy"></small>
            </div>
            <div id="giftBox" class="box info center" hidden>
                <span class="badge">🎁 ของขวัญที่คุณได้รับ</span>
                <div id="giftNumber" class="huge"></div>
                <img id="giftPhoto" class="thumb big" alt="ของขวัญที่ได้รับ">
                <strong id="giftFrom"></strong>
            </div>
            <div class="box row">
                <img id="photo" class="thumb" alt="ของขวัญของคุณ">
                <div><strong id="tName"></strong><br><span id="tYear"></span><br><small id="tTime"></small></div>
            </div>
            <p class="hint">เปิดหน้านี้ค้างไว้เพื่อดูผลการสุ่มแบบสด</p>
        </section>
    </div>
</main>
<dialog id="deleted" class="dialog">
    <h3>รายการของคุณถูกลบแล้ว</h3>
    <p>กรุณาติดต่อสตาฟ หรือลงทะเบียนใหม่อีกครั้ง</p>
    <a class="btn primary" href="./">กลับไปลงทะเบียน</a>
</dialog>
<?php
require __DIR__ . '/partials/live.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<?php
page_foot(['js/live.js', 'js/ticket.js']);
