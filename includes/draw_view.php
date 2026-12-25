<?php if (!function_exists('h')) { http_response_code(404); exit; } ?>
<main class="card body grid-draw">
    <section id="stage">
        <div class="filters">
            <select id="mode" class="auto"><option value="gift">🎁 สุ่มของขวัญ</option><option value="special">🏆 รางวัลพิเศษ (สุ่มคน)</option></select>
            <select id="yearFilter" class="auto"><option value="">ทุกชั้นปี</option><?php foreach (config('years') as $y): ?><option value="<?= h($y) ?>">เฉพาะ <?= h($y) ?></option><?php endforeach; ?></select>
        </div>
        <label id="drawerBox">👤 คนจับ (ผู้ได้รับ)<select id="drawer"></select></label>
        <div class="tools">
            <span id="pool" class="badge red"></span>
            <span class="grow"></span>
            <button id="broadcast" class="btn small"></button>
            <button id="sound" class="btn small">🔊 เสียงเปิด</button>
            <button id="projector" class="btn small dark">⛶ โปรเจกเตอร์</button>
        </div>
        <div class="screen">
            <p id="label">ได้ของขวัญหมายเลข</p>
            <div class="wheel-box"><canvas id="wheel" width="640" height="640" aria-label="วงล้อสุ่ม"></canvas></div>
            <div id="teaser" class="teaser"></div>
            <div id="number" class="number">???</div>
            <img id="drawPhoto" alt="รูปของขวัญ" hidden>
            <div id="winner">กดปุ่มด้านล่างเพื่อเริ่มสุ่ม</div>
            <div id="announce" class="announce" hidden></div>
            <button id="quickHandover" class="btn ok" hidden>✅ บันทึกแล้ว — คนต่อไป</button>
        </div>
        <div class="row controls">
            <button id="start" class="btn primary big grow">🎲 สุ่ม!</button>
            <?php if ($canManage): ?>
            <button id="autoMatch" class="btn dark">⚡ สุ่มแจกทุกคนพร้อมกัน</button>
            <button id="reset" class="btn">↺ รีเซ็ตการสุ่ม</button>
            <?php endif; ?>
        </div>
    </section>
    <aside id="historyPanel">
        <h3 id="historyTitle">ประวัติการจับของขวัญ</h3>
        <div id="history" class="list one"></div>
    </aside>
</main>
