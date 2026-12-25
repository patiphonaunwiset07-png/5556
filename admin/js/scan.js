(() => {
    const el = (id) => document.getElementById(id);
    const isAdmin = document.body.classList.contains('is-admin');
    let scanner = null;
    let cooldown = false;

    async function verify(code) {
        try {
            const res = await api('api/registrations.php', { action: 'verify', code });
            beep(true);
            toast(`ยืนยัน ${res.name} แล้ว! เขียนเลข #${res.lucky} แปะกล่องได้เลย`, true);
            await Admin.load(true);
        } catch (e) {
            beep(false);
            toast(e.message);
        }
    }

    async function stopScan() {
        if (!scanner) return;
        const s = scanner;
        scanner = null;
        await s.stop().catch(() => {});
        s.clear();
        el('reader').hidden = true;
        el('scanToggle').textContent = 'เปิดกล้องสแกน';
    }

    el('scanToggle').onclick = async () => {
        if (scanner) return stopScan();
        if (!window.Html5Qrcode) return toast('โหลดตัวสแกนไม่สำเร็จ ตรวจอินเทอร์เน็ต');
        el('reader').hidden = false;
        el('scanToggle').textContent = 'ปิดกล้อง';
        scanner = new Html5Qrcode('reader');
        try {
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async (text) => {
                if (cooldown) return;
                cooldown = true;
                if (!el('continuous').checked) await stopScan();
                await verify(text.trim());
                setTimeout(() => { cooldown = false; }, 1600);
            });
        } catch (e) {
            scanner = null;
            el('reader').hidden = true;
            el('scanToggle').textContent = 'เปิดกล้องสแกน';
            toast('เปิดกล้องไม่ได้ (ต้องใช้ HTTPS หรือ localhost) พิมพ์รหัสแทนได้');
        }
    };

    el('codeForm').onsubmit = (e) => {
        e.preventDefault();
        const code = el('code').value.trim();
        if (code) verify(code);
        el('code').value = '';
    };

    function render() {
        const items = Admin.items;
        const verified = items.filter((r) => r.verified).length;
        el('sTotal').textContent = items.length;
        el('sVerified').textContent = verified;
        el('sPending').textContent = items.length - verified;
        el('sLeft').textContent = items.filter((r) => r.lucky && !r.drawn).length;

        const text = el('search').value.trim().toLowerCase();
        const filter = el('filter').value;
        const shown = items.filter((r) =>
            [r.name, r.code, r.year, r.lucky || ''].join(' ').toLowerCase().includes(text) &&
            (filter === 'all' || (filter === 'verified' && r.verified) || (filter === 'pending' && !r.verified) ||
             (filter === 'notdrawn' && r.lucky && !r.drawn)));

        el('list').innerHTML = shown.map((r) => `
            <div class="item ${r.verified ? 'done' : ''}">
                <img class="thumb" loading="lazy" src="${esc(r.photo)}" alt="">
                <div class="grow">
                    <span class="badge">${r.code}</span> <strong>${esc(r.name)}</strong><br>
                    <small>${esc(r.year)} • ${r.time}</small><br>
                    <small>${r.verified ? `<b class="green">เลขสุ่ม #${r.lucky}</b> ${r.receiver ? '• มอบให้ ' + esc(r.receiver) : ''}` : `เลขสุ่ม #${r.lucky || '-'} • รอสแกนรับของ`}</small>
                </div>
                ${r.verified
                    ? (r.handed_at ? '<span class="badge done-mark">✓ มอบแล้ว</span>' : `<button class="btn small" data-act="handover" data-id="${r.id}">บันทึกมอบ</button>`)
                    : `<button class="btn small dark" data-act="verify" data-id="${r.id}">รับของ</button>`}
                ${isAdmin ? `<button class="btn small" data-act="edit" data-id="${r.id}" title="แก้ไข">✏️</button>
                    <button class="btn small" data-act="delete" data-id="${r.id}" title="ลบ">🗑️</button>` : ''}
            </div>`).join('') || '<p class="hint center">ไม่พบรายชื่อ</p>';
    }

    el('list').onclick = async (e) => {
        const b = e.target.closest('[data-act]');
        if (!b) return;
        const r = Admin.items.find((x) => x.id === Number(b.dataset.id));
        if (!r) return;
        if (b.dataset.act === 'verify') verify(r.code);
        if (b.dataset.act === 'handover' && await confirmBox('บันทึกว่ามอบแล้ว?', `ของ #${r.lucky} จะออกจากรอบสุ่ม`)) Admin.handover(r.id);
        if (b.dataset.act === 'edit') {
            const f = el('editForm').elements;
            f.id.value = r.id;
            f.name.value = r.name;
            f.year.value = r.year;
            el('editDialog').showModal();
        }
        if (b.dataset.act === 'delete' && await confirmBox('ลบรายชื่อนี้?', `${r.name} (${r.code})`)) {
            Admin.act('api/registrations.php', { action: 'delete', id: r.id }, 'ลบเรียบร้อย');
        }
    };

    el('editForm').addEventListener('submit', () => {
        Admin.act('api/registrations.php', { action: 'edit', ...Object.fromEntries(new FormData(el('editForm'))) }, 'แก้ไขเรียบร้อย');
    });

    el('search').oninput = render;
    el('filter').onchange = render;
    Admin.start(render);
})();
