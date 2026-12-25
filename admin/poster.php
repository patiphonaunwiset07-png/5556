<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$me = page_staff(true);
page_head('โปสเตอร์ QR', ['css/admin.css', 'css/poster.css']);
admin_header($me, 'poster');
?>
<section class="card body no-print">
    <div class="two">
        <label>ชนิดโปสเตอร์<select id="type"><option value="reg">หน้าลงทะเบียน (ผู้ร่วมงาน)</option><option value="staff">หน้าสตาฟ</option></select></label>
        <label>ลิงก์ใน QR<input id="url" type="url"></label>
        <label>วันที่<input id="date" value="วันพุธที่ 6 มกราคม 2570"></label>
        <label>เวลา<input id="time" value="13:00 – 16:00 น."></label>
        <label>ห้อง / สถานที่<input id="room" value="ห้อง 28403-1"></label>
    </div>
    <p id="localWarn" class="box danger" hidden>ลิงก์เป็น localhost มือถือจะสแกนเข้าไม่ได้ ให้แก้เป็น IP ของเครื่องนี้ เช่น http://192.168.1.10/5556/public/</p>
    <div class="row">
        <button onclick="window.print()" class="btn primary">🖨️ พิมพ์ / บันทึก PDF (A4)</button>
        <button id="saveQr" class="btn">⬇️ โหลดรูป QR</button>
    </div>
</section>
<article id="poster" class="poster">
    <p class="badge red" id="pBadge"></p>
    <h1 id="pHeading"></h1>
    <p><strong>สาขาวิชาคอมพิวเตอร์ศึกษา (ค.บ.) มหาวิทยาลัยราชภัฏสุรินทร์</strong></p>
    <div id="qr" class="poster-qr"></div>
    <h2 id="pCaption"></h2>
    <ol id="pSteps"><li>สแกน QR Code เข้าหน้าลงทะเบียน</li><li>กรอกชื่อ ชั้นปี และถ่ายรูปของขวัญ</li><li>รับเลขสุ่ม แล้วยื่นของขวัญพร้อมตั๋วให้สตาฟ</li></ol>
    <h3 id="pInfo"></h3>
    <p id="pRule"></p>
</article>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<?php page_foot(['js/poster.js']);
