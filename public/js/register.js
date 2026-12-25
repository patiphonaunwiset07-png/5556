(() => {
    const el = (id) => document.getElementById(id);
    const form = el('regForm');
    let blob = null;

    const saved = store.get('gift_ticket');
    if (saved) {
        el('myTicket').href = 'ticket.php?t=' + encodeURIComponent(saved);
        el('myTicket').hidden = false;
    }
    startPolling(saved, ({ ticket }) => {
        if (saved && !ticket) el('myTicket').hidden = true; // ตั๋วถูกลบแล้ว
    });

    // เก็บร่างชื่อ/ชั้นปีไว้เผื่อปิดหน้าโดยไม่ตั้งใจ
    el('name').value = store.get('gift_draft_name') || '';
    el('year').value = store.get('gift_draft_year') || '';
    form.addEventListener('input', () => {
        store.set('gift_draft_name', el('name').value);
        store.set('gift_draft_year', el('year').value);
    });

    function reset() {
        form.reset();
        blob = null;
        el('preview').hidden = true;
        el('dropHint').hidden = false;
        store.set('gift_draft_name', '');
        store.set('gift_draft_year', '');
    }

    // ย่อรูปก่อนส่งให้อัปโหลดไว
    el('photo').onchange = async () => {
        const file = el('photo').files[0];
        if (!file) return;
        try {
            const bmp = await createImageBitmap(file);
            const scale = Math.min(1, 900 / Math.max(bmp.width, bmp.height));
            const c = document.createElement('canvas');
            c.width = Math.round(bmp.width * scale);
            c.height = Math.round(bmp.height * scale);
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, c.width, c.height);
            ctx.drawImage(bmp, 0, 0, c.width, c.height);
            blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.8));
            el('preview').src = URL.createObjectURL(blob);
            el('preview').hidden = false;
            el('dropHint').hidden = true;
        } catch (e) {
            toast('เปิดรูปนี้ไม่ได้ กรุณาใช้ไฟล์ JPG หรือ PNG');
        }
    };

    el('clear').onclick = async () => {
        if (await confirmBox('ล้างข้อมูลในฟอร์ม?', 'ชื่อ ชั้นปี และรูปจะถูกล้าง')) reset();
    };

    form.onsubmit = async (e) => {
        e.preventDefault();
        if (!blob) return toast('กรุณาถ่ายรูปหรือเลือกรูปของขวัญก่อน');
        const data = new FormData(form);
        data.append('photo', blob, 'gift.jpg');
        el('submit').disabled = true;
        try {
            const res = await api('api/register.php', data);
            store.set('gift_ticket', res.token);
            reset();
            location.href = 'ticket.php?t=' + res.token;
        } catch (err) {
            toast(err.message);
        }
        el('submit').disabled = false;
    };
})();
