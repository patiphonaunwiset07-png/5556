// โพลสถานะจากเซิร์ฟเวอร์ และเล่นหน้าจอถ่ายทอดสด
(() => {
    const el = (id) => document.getElementById(id);
    let lastLive = sessionStorage.getItem('gift_live') || '';
    let rolling = null;
    let pending = null;

    el('liveClose').onclick = () => { el('live').hidden = true; };

    function play(ev) {
        clearInterval(rolling);
        clearTimeout(pending);
        el('live').hidden = false;
        el('live').classList.add('rolling');
        el('liveNumber').classList.remove('slam');
        el('livePhoto').hidden = true;
        el('liveMine').hidden = true;
        el('liveInfo').textContent = 'ลุ้นไปพร้อม ๆ กัน!';
        el('liveBadge').textContent = ev.mode === 'special' ? 'กำลังสุ่มรางวัลพิเศษ!' : 'กำลังสุ่มของขวัญ!';
        el('liveLabel').textContent = '';
        rolling = setInterval(() => {
            el('liveNumber').textContent = String(1 + Math.floor(Math.random() * 99)).padStart(3, '0');
        }, 90);

        pending = setTimeout(() => {
            clearInterval(rolling);
            el('live').classList.remove('rolling');
            el('liveBadge').textContent = ev.mode === 'special' ? '🏆 ผลรางวัลพิเศษ' : '🎉 ประกาศผล';
            el('liveLabel').textContent = ev.label;
            el('liveNumber').textContent = ev.number;
            if (ev.photo) { el('livePhoto').src = ev.photo; el('livePhoto').hidden = false; }
            el('liveInfo').textContent = ev.info;
            el('liveMine').hidden = !ev.mine;
            slam(el('liveNumber'), ...(ev.photo ? [el('livePhoto')] : []));
            fanfare();
            celebrate();
        }, DRAW_ANIMATION_MS);
    }

    window.startPolling = (token, onData) => {
        let busy = false;
        const tick = async () => {
            if (busy || document.hidden) return;
            busy = true;
            try {
                const res = await fetch('api/status.php?t=' + encodeURIComponent(token || ''), { cache: 'no-store' });
                if (res.ok) {
                    const data = await res.json();
                    if (data.live && data.live.id !== lastLive) {
                        lastLive = data.live.id;
                        sessionStorage.setItem('gift_live', lastLive);
                        play(data.live);
                    }
                    if (onData) onData(data);
                }
            } catch (e) { /* เน็ตหลุด รอรอบถัดไป */ }
            busy = false;
        };
        tick();
        setInterval(tick, 2000);
        document.addEventListener('visibilitychange', tick);
    };
})();
