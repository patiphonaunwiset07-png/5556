(() => {
    const el = (id) => document.getElementById(id);
    const token = new URLSearchParams(location.search).get('t') || store.get('gift_ticket') || '';
    if (!token) { location.replace('./'); return; }
    let drawnQr = '';
    let before = null; // สถานะรอบก่อน ไม่ฉลองซ้ำตอนเปิดหน้า

    el('saveQr').onclick = () => {
        const canvas = el('qr').querySelector('canvas');
        if (canvas) download(canvas.toDataURL('image/png'), `QR-${el('code').textContent}.png`);
    };

    startPolling(token, ({ ticket, received }) => {
        if (!ticket) {
            if (store.get('gift_ticket') === token) store.set('gift_ticket', '');
            if (!el('deleted').open) el('deleted').showModal();
            return;
        }
        if (drawnQr !== ticket.code && window.QRCode) {
            el('qr').innerHTML = '';
            new QRCode(el('qr'), { text: ticket.code, width: 190, height: 190 });
            drawnQr = ticket.code;
        }
        el('code').textContent = ticket.code;
        el('tName').textContent = ticket.name;
        el('tYear').textContent = ticket.year;
        el('tTime').textContent = 'ลงทะเบียนเมื่อ ' + ticket.time;
        if (el('photo').getAttribute('src') !== ticket.photo) el('photo').src = ticket.photo;

        el('ticketHead').classList.toggle('done', ticket.verified);
        el('ticketTitle').textContent = ticket.verified ? 'รับของขวัญเรียบร้อย!' : 'ลงทะเบียนสำเร็จ!';
        el('ticketSub').textContent = ticket.verified ? 'สตาฟรับของขวัญของคุณแล้ว' : 'ยื่นของขวัญพร้อม QR Code นี้ให้สตาฟ';
        el('luckyBox').hidden = !ticket.lucky;
        el('lucky').textContent = ticket.lucky || '';
        el('verifiedBy').textContent = ticket.verified_by ? '✓ ยืนยันโดย ' + ticket.verified_by : '';

        const now = { verified: ticket.verified, received: !!received };
        const gotNumber = before && now.verified && !before.verified;
        const gotGift = before && now.received && !before.received;
        before = now;
        if (gotNumber || gotGift) {
            // ถ้าจอสดกำลังลุ้นอยู่ รอให้เฉลยก่อน
            if (el('live').hidden) { fanfare(); celebrate(); }
            slam(el(gotGift ? 'giftNumber' : 'lucky'));
        }

        el('giftBox').hidden = !received;
        if (received) {
            el('giftNumber').textContent = '#' + received.lucky;
            if (el('giftPhoto').getAttribute('src') !== received.photo) el('giftPhoto').src = received.photo;
            el('giftFrom').textContent = 'จาก: ' + received.from;
        }
    });
})();
