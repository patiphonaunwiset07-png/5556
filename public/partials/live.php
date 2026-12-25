<?php if (!function_exists('h')) { http_response_code(404); exit; } ?>
<div id="live" class="live" hidden>
    <button type="button" id="liveClose" class="btn small">ปิดหน้าจอสด ✕</button>
    <span id="liveBadge" class="badge red"></span>
    <p id="liveLabel"></p>
    <div id="liveNumber" class="live-number"></div>
    <img id="livePhoto" alt="ของขวัญ" hidden>
    <div id="liveInfo"></div>
    <div id="liveMine" class="mine" hidden>🎉 ยินดีด้วย! คุณมีชื่อในผลรอบนี้</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
