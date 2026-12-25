<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
page_head('ลงทะเบียนของขวัญ', ['css/public.css']);
?>
<header class="top">
    <span class="pill">🎁 <?= h(config('event_title')) ?></span>
    <span class="row">
        <a id="myTicket" class="pill ok" hidden>🎟️ ดูตั๋วของฉัน</a>
        <a class="pill" href="draw.php">🎲 สุ่มของขวัญ</a>
        <a class="pill" href="../admin/">🛡️ สำหรับสตาฟ</a>
    </span>
</header>
<main class="card split">
    <section class="hero">
        <div class="hero-icon">🎁</div>
        <h1>ลงทะเบียนของขวัญ</h1>
        <p>กรอกชื่อ ชั้นปี และถ่ายรูปของขวัญ เพื่อรับ QR Code ได้เลขสุ่มทันที แล้วยื่นให้สตาฟหน้างาน</p>
        <p class="chip">📡 ดูผลสุ่มสดบนมือถือได้</p>
    </section>
    <form id="regForm" class="body">
        <label>ชื่อ - นามสกุล / ชื่อเล่น *
            <input id="name" name="name" required maxlength="100" placeholder="เช่น บาส (ปฏิภณ)">
        </label>
        <label>ชั้นปี *
            <select id="year" name="year" required>
                <option value="">เลือกชั้นปี</option>
                <?php foreach (config('years') as $y): ?><option><?= h($y) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="drop">
            <input type="file" id="photo" accept="image/*" capture="environment" hidden>
            <span id="dropHint">📷<br>แตะเพื่อถ่ายรูปหรือเลือกรูปของขวัญ</span>
            <img id="preview" alt="รูปของขวัญ" hidden>
        </label>
        <div class="row">
            <button id="submit" class="btn primary big grow">ยืนยันลงทะเบียน &amp; รับ QR Code</button>
            <button type="button" id="clear" class="btn">ล้างข้อมูล</button>
        </div>
    </form>
</main>
<?php
require __DIR__ . '/partials/live.php';
page_foot(['js/live.js', 'js/register.js']);
