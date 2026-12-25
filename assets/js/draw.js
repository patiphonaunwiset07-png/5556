(() => {
    const el = (id) => document.getElementById(id);
    let drawing = false;
    let lastWinnerId = null;
    let wheelKey = null;
    let revealed = false; // กำลังโชว์ผลอยู่
    const gift = () => el('mode').value === 'gift';

    function eligible() {
        const year = el('yearFilter').value;
        const match = (r) => !year || r.year === year;
        if (!gift()) {
            const won = new Set(Admin.special.map((w) => w.id));
            return Admin.items.filter((r) => !won.has(r.id) && match(r));
        }
        const drawer = Number(el('drawer').value);
        return Admin.items.filter((r) => r.lucky && !r.drawn && r.id !== drawer && match(r));
    }

    function render() {
        const taken = new Set(Admin.items.map((r) => r.receiver_id));
        const previous = el('drawer').value;
        el('drawer').innerHTML = '<option value="">-- ไม่ระบุ --</option>' + Admin.items
            .filter((r) => !taken.has(r.id))
            .map((r) => `<option value="${r.id}">${esc(r.name)} (${esc(r.year)})</option>`).join('');
        el('drawer').value = previous;
        if (el('drawer').selectedIndex < 0) el('drawer').value = '';

        el('pool').textContent = `พร้อมสุ่ม ${eligible().length} ${gift() ? 'ชิ้น' : 'คน'}`;
        el('broadcast').textContent = Admin.broadcast ? '📡 ยิงสดเข้ามือถือ: เปิด' : '📡 ยิงสดเข้ามือถือ: ปิด';
        el('broadcast').classList.toggle('ok', Admin.broadcast);

        if (drawing) return; // อย่าเฉลยในประวัติก่อนอนิเมชันจบ
        const key = eligible().map((r) => r.id).join();
        if (key !== wheelKey && !revealed) { wheelKey = key; idleWheel(); }
        el('historyTitle').textContent = gift() ? 'ประวัติการจับของขวัญ' : 'ประวัติรางวัลพิเศษ';
        const rows = gift()
            ? Admin.items.filter((r) => r.drawn)
            : Admin.special;
        if (gift()) rows.sort((a, b) => b.drawn_at.localeCompare(a.drawn_at)); // ล่าสุดอยู่บน
        el('history').innerHTML = rows.map((r) => gift()
            ? `<div class="item"><img class="thumb" loading="lazy" src="${esc(r.photo)}" alt="">
                   <div class="grow"><b class="red">#${r.lucky}</b> ${esc(r.name)}<br><small>${r.receiver ? 'ผู้รับ: ' + esc(r.receiver) : esc(r.year)}</small></div>
                   ${r.handed_at ? '<span class="badge done-mark">✓ มอบแล้ว</span>' : `<button class="btn small ok" data-id="${r.id}">บันทึก</button>`}</div>`
            : `<div class="item"><div class="grow">🏆 <strong>${esc(r.name)}</strong> <small>(${esc(r.year)})</small></div><small>${esc(r.won_at.slice(11, 16))}</small></div>`
        ).join('') || '<p class="hint center">ยังไม่มีผลการสุ่ม</p>';
    }

    function clearStage() {
        el('number').textContent = '???';
        el('winner').textContent = 'กดปุ่มด้านล่างเพื่อเริ่มสุ่ม';
        ['drawPhoto', 'announce', 'quickHandover'].forEach((id) => { el(id).hidden = true; });
        el('teaser').textContent = '';
        revealed = false;
        idleWheel();
    }

    const labelOf = (r) => (gift() ? r.lucky : r.name.split(' ')[0]);

    // วงล้อรอบที่ยังไม่ได้สุ่ม แสดงรายการที่มีสิทธิ์ตอนนี้
    function idleWheel() {
        const pool = eligible();
        Wheel.show(pool.length ? pool.map(labelOf) : ['?', '?', '?', '?', '?', '?', '?', '?']);
    }

    async function animate(pool, winner) {
        if (!pool.some((r) => r.id === winner.id)) pool.push(winner);
        const names = pool.map(labelOf);
        // ชื่อซ้ำกันได้ ให้วงล้อหยุดช่องที่ข้อความตรงกับผู้ชนะ
        await Wheel.spin(names, labelOf(winner), (teaser, under) => {
            if (teaser) el('teaser').textContent = teaser;
            if (under) el('number').textContent = under;
        });
        await new Promise((r) => setTimeout(r, 1200)); // ให้เห็นว่าหยุดตรงไหนก่อนเฉลย
        Wheel.hide();
        el('teaser').textContent = '';
    }


    el('start').onclick = async () => {
        if (drawing) return;
        const pool = eligible();
        if (!pool.length) return toast('ไม่มีรายการให้สุ่มตามเงื่อนไขที่เลือก');
        drawing = true;
        el('start').disabled = true;
        clearStage();
        el('winner').textContent = 'กำลังสุ่ม...';
        el('number').classList.remove('slam');
        el('stage').classList.add('rolling');
        const mode = el('mode').value;
        try {
            // เซิร์ฟเวอร์เป็นคนเลือกผู้ชนะ หน้าจอแค่เล่นอนิเมชัน
            const { winner } = await api('api/draw.php', { action: mode, year: el('yearFilter').value, drawer: el('drawer').value });
            await animate(pool, winner);
            revealed = true;
            if (mode === 'gift') {
                lastWinnerId = winner.id;
                el('number').textContent = winner.lucky;
                el('drawPhoto').src = winner.photo;
                el('drawPhoto').hidden = false;
                el('winner').textContent = `ของขวัญของ: ${winner.name} (${winner.year})`;
                el('announce').textContent = winner.receiver
                    ? `📣 ขอเชิญคุณ ${winner.name} มอบของขวัญหมายเลข #${winner.lucky} ให้คุณ ${winner.receiver}`
                    : `📣 ของขวัญหมายเลข #${winner.lucky} ของคุณ ${winner.name} ขอเชิญออกมามอบให้ผู้โชคดี`;
                el('announce').hidden = false;
                el('quickHandover').hidden = false;
                el('drawer').value = '';
            } else {
                el('number').textContent = '🏆';
                el('winner').textContent = `${winner.name} (${winner.year})`;
            }
            el('stage').classList.remove('rolling');
            slam(el('number'), ...(mode === 'gift' ? [el('drawPhoto')] : []));
            fanfare();
            celebrate();
        } catch (e) {
            clearStage();
            toast(e.message);
        }
        el('stage').classList.remove('rolling');
        drawing = false;
        el('start').disabled = false;
        Admin.load(true).catch(() => {});
    };

    el('mode').onchange = () => {
        el('drawerBox').hidden = !gift();
        el('label').textContent = gift() ? 'ได้ของขวัญหมายเลข' : '🏆 ผู้โชคดีรางวัลพิเศษ';
        clearStage();
        render();
    };
    el('yearFilter').onchange = render;
    el('drawer').onchange = render;
    // บันทึกแล้วเคลียร์เวทีให้คนต่อไป
    el('quickHandover').onclick = async () => {
        el('quickHandover').disabled = true;
        if (await Admin.handover(lastWinnerId)) clearStage();
        el('quickHandover').disabled = false;
    };
    el('history').onclick = (e) => {
        const b = e.target.closest('[data-id]');
        if (b) { b.disabled = true; Admin.handover(Number(b.dataset.id)); }
    };
    el('broadcast').onclick = () => Admin.act('api/draw.php', { action: 'broadcast', on: Admin.broadcast ? '0' : '1' });
    el('sound').onclick = () => {
        soundOn = !soundOn;
        el('sound').textContent = soundOn ? '🔊 เสียงเปิด' : '🔇 ปิดเสียง';
    };
    el('projector').onclick = () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else el('stage').requestFullscreen().catch(() => toast('เบราว์เซอร์นี้ไม่รองรับเต็มจอ'));
    };

    if (el('autoMatch')) {
        el('autoMatch').onclick = async () => {
            if (!await confirmBox('สุ่มแจกทุกคนพร้อมกัน?', 'ของขวัญที่เหลือจะถูกจับคู่ ไม่มีใครได้ของตัวเอง')) return;
            const res = await Admin.act('api/draw.php', { action: 'auto' }, 'สุ่มแจกเรียบร้อย');
            if (res) {
                clearStage();
                el('number').textContent = 'ALL!';
                slam(el('number'));
                el('winner').textContent = `สุ่มแจกครบ ${res.count} คู่ ดูรายการได้ที่แท็บสรุปยอด`;
                fanfare();
                celebrate();
            }
        };
        el('reset').onclick = async () => {
            const what = gift() ? 'ผลจับของขวัญและผู้รับทั้งหมดจะถูกล้าง' : 'รายชื่อผู้ได้รางวัลพิเศษจะถูกล้าง';
            if (!await confirmBox('รีเซ็ตการสุ่ม?', what)) return;
            if (await Admin.act('api/draw.php', { action: 'reset', mode: el('mode').value }, 'รีเซ็ตเรียบร้อย')) clearStage();
        };
    }

    Admin.start(render);
})();
