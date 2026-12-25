(() => {
    const el = (id) => document.getElementById(id);
    const publicUrl = new URL('../public/', location.href).href;
    const staffUrl = new URL('./login.php', location.href).href;
    const fields = ['date', 'time', 'room'];
    fields.forEach((f) => { el(f).value = store.get('gift_poster_' + f) || el(f).value; });

    function draw() {
        const staff = el('type').value === 'staff';
        el('poster').classList.toggle('staff', staff);
        el('pBadge').textContent = staff ? '🛡️ เฉพาะสตาฟ / ผู้จัดงาน' : '🎉 งานสังสรรค์ปีใหม่ & จับของขวัญ 2570';
        el('pHeading').textContent = staff ? 'QR Code เข้าสู่ระบบสตาฟ' : 'สแกนเพื่อลงทะเบียนของขวัญ';
        el('pCaption').textContent = staff ? '📱 สแกนเพื่อเปิดหน้าล็อกอินสตาฟ' : '📱 เปิดกล้องมือถือสแกนที่นี่ได้เลย!';
        el('pSteps').hidden = staff;
        el('pRule').textContent = staff ? 'สแกนผู้ร่วมงาน ยืนยันรับของขวัญ และสุ่มรางวัลหน้างาน' : '🎁 งบประมาณจับของขวัญ 100 บาท (ไม่รวมค่าห่อ)';
        el('pInfo').textContent = `📅 ${el('date').value} | ⏰ ${el('time').value} | 📍 ${el('room').value}`;
        fields.forEach((f) => store.set('gift_poster_' + f, el(f).value));

        const url = el('url').value;
        el('localWarn').hidden = !/\/\/(localhost|127\.)/.test(url);
        el('qr').innerHTML = '';
        if (window.QRCode && url) new QRCode(el('qr'), { text: url, width: 280, height: 280 });
    }

    el('type').onchange = () => { el('url').value = el('type').value === 'staff' ? staffUrl : publicUrl; draw(); };
    ['url', ...fields].forEach((f) => { el(f).oninput = draw; });
    el('saveQr').onclick = () => {
        const canvas = el('qr').querySelector('canvas');
        if (canvas) download(canvas.toDataURL('image/png'), `QR-${el('type').value}.png`);
    };
    el('url').value = publicUrl;
    draw();
})();
