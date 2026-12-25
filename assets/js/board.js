// ข้อมูลรายชื่อ + บันทึกมอบของ (ใช้ทั้งแอดมินและหน้าสุ่มสาธารณะ)
const Admin = {
    // หน้าสาธารณะชี้ทุกคำสั่งไปที่ api/draw.php ผ่าน <body data-api="...">
    listUrl: (document.body.dataset.api || 'api/registrations.php') + '?action=list',
    handoverUrl: document.body.dataset.api || 'api/registrations.php',
    items: [],
    special: [],
    broadcast: true,
    render: () => {},
    last: '',

    async load(force = false) {
        const data = await api(this.listUrl);
        const json = JSON.stringify(data);
        if (!force && json === this.last) return; // ไม่เปลี่ยนก็ไม่วาดใหม่
        this.last = json;
        Object.assign(this, data);
        this.render();
    },

    start(render) {
        this.render = render;
        this.load(true).catch((e) => toast(e.message));
        setInterval(() => { if (!document.hidden) this.load().catch(() => {}); }, 4000);
    },

    async act(url, data, okMessage) {
        try {
            const res = await api(url, data);
            if (okMessage) toast(okMessage, true);
            await this.load(true);
            return res;
        } catch (e) {
            toast(e.message);
            return null;
        }
    },

    handover(id) {
        return this.act(this.handoverUrl, { action: 'handover', id }, 'บันทึกแล้ว! คนต่อไปมาสุ่มได้เลย');
    },
};

document.querySelectorAll('[data-close]').forEach((b) => { b.onclick = () => b.closest('dialog').close(); });

