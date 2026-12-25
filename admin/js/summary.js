(() => {
    const el = (id) => document.getElementById(id);
    const years = JSON.parse(el('byYear').dataset.years);

    Admin.start(() => {
        const items = Admin.items;
        const count = (fn) => items.filter(fn).length;
        el('sTotal').textContent = items.length;
        el('sVerified').textContent = count((r) => r.verified);
        el('sDrawn').textContent = count((r) => r.drawn);
        el('sHanded').textContent = count((r) => r.handed_at);

        el('byYear').innerHTML = years.map((y) => {
            const list = items.filter((r) => r.year === y);
            const pct = items.length ? Math.round(list.length / items.length * 100) : 0;
            return `<p><strong>${esc(y)}</strong> — ${list.length} คน <small>(ส่งของแล้ว ${list.filter((r) => r.verified).length})</small></p>
                    <div class="bar"><i style="width:${pct}%"></i></div>`;
        }).join('');

        el('pairs').innerHTML = items.filter((r) => r.drawn).map((r) => `
            <div class="item"><div class="grow"><b class="red">#${r.lucky}</b> ${esc(r.name)} → <b class="green">${esc(r.receiver || 'ไม่ระบุชื่อ')}</b></div>
            <small>${r.handed_at || 'รอบันทึก'}</small></div>`).join('') || '<p class="hint center">ยังไม่มีรายการ</p>';
    });
})();
