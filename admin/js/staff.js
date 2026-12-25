(() => {
    const el = (id) => document.getElementById(id);
    const myId = Number(document.querySelector('[data-me]').dataset.me);
    const form = el('staffForm');
    let staff = [];

    async function load() {
        staff = (await api('api/staff.php')).items;
        el('staffList').innerHTML = staff.map((s) => `
            <div class="item"><div class="grow"><strong>${esc(s.name)}</strong>
                <span class="badge">${s.role.toUpperCase()}</span> ${s.id === myId ? '<small class="green">(คุณ)</small>' : ''}</div>
                <button class="btn small" data-edit="${s.id}">✏️</button>
                ${s.id === myId ? '' : `<button class="btn small" data-del="${s.id}">🗑️</button>`}
            </div>`).join('');
    }

    async function run(url, data, message) {
        try {
            await api(url, data);
            toast(message, true);
            await load();
            return true;
        } catch (e) {
            toast(e.message);
            return false;
        }
    }

    form.onreset = () => {
        form.elements.id.value = '';
        el('formTitle').textContent = 'เพิ่มสตาฟใหม่';
        form.elements.pin.placeholder = '';
    };
    form.onsubmit = async (e) => {
        e.preventDefault();
        if (await run('api/staff.php', { action: 'save', ...Object.fromEntries(new FormData(form)) }, 'บันทึกสตาฟแล้ว')) form.reset();
    };

    el('staffList').onclick = async (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        const s = staff.find((x) => x.id === Number(b.dataset.edit || b.dataset.del));
        if (b.dataset.edit) {
            form.elements.id.value = s.id;
            form.elements.name.value = s.name;
            form.elements.role.value = s.role;
            form.elements.pin.value = '';
            form.elements.pin.placeholder = 'เว้นว่าง = ใช้ PIN เดิม';
            el('formTitle').textContent = 'แก้ไขสตาฟ';
        } else if (await confirmBox('ลบสตาฟ?', s.name)) {
            run('api/staff.php', { action: 'delete', id: s.id }, 'ลบแล้ว');
        }
    };

    const danger = (id, action, title, message, done) => {
        el(id).onclick = async () => {
            if (!await confirmBox(title, message)) return;
            el(id).disabled = true;
            await run('api/registrations.php', { action }, done);
            el(id).disabled = false;
        };
    };
    danger('seed', 'seed', 'สร้างข้อมูลทดลอง 50 คน?', 'ใช้สำหรับทดสอบเท่านั้น', 'เพิ่มข้อมูลทดลองแล้ว');
    danger('renumber', 'renumber', 'เรียงเลขสุ่มใหม่?', 'ใช้ก่อนเขียนป้ายแปะกล่องจริงเท่านั้น', 'เรียงเลขใหม่แล้ว');
    danger('clearAll', 'clear', 'ล้างรายชื่อทั้งหมด?', 'ข้อมูลและรูปทั้งหมดจะถูกลบถาวร กู้คืนไม่ได้', 'ล้างข้อมูลแล้ว');

    load().catch((e) => toast(e.message));
})();
