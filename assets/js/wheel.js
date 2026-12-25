// วงล้อกวน ๆ: เซิร์ฟเวอร์เลือกผู้ชนะแล้ว วงล้อแค่ลีลาก่อนไปหยุดช่องนั้น
const Wheel = (() => {
    const COLORS = ['#f43f5e', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316'];
    const MAX = 24; // ช่องมากกว่านี้ตัวหนังสืออ่านไม่ออก
    const TAU = Math.PI * 2;
    const ease = {
        inOut: (t) => (t < .5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2),
        out: (t) => 1 - (1 - t) ** 4,
        back: (t) => 1 + 2.7 * (t - 1) ** 3 + 1.7 * (t - 1) ** 2,
    };
    let labels = [];
    let angle = 0;

    const canvas = () => document.getElementById('wheel');
    // ช่องที่อยู่ใต้เข็ม (เข็มอยู่ด้านบนสุด)
    const indexAt = (a) => Math.floor((((-a % TAU) + TAU) % TAU) / (TAU / labels.length)) % labels.length;

    function paint() {
        const c = canvas();
        const ctx = c.getContext('2d');
        const r = c.width / 2;
        ctx.clearRect(0, 0, c.width, c.height);
        const n = labels.length || 1;
        const slice = TAU / n;
        ctx.save();
        ctx.translate(r, r);
        ctx.rotate(angle - Math.PI / 2);
        for (let i = 0; i < n; i++) {
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, r - 22, i * slice, (i + 1) * slice);
            // ช่องสุดท้ายห้ามสีเดียวกับช่องแรก
            ctx.fillStyle = COLORS[(i === n - 1 && i % COLORS.length === 0) ? 3 : i % COLORS.length];
            ctx.fill();
            ctx.strokeStyle = '#ffffffaa';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.save();
            ctx.rotate((i + .5) * slice);
            ctx.fillStyle = '#fff';
            ctx.font = `700 ${n > 16 ? 26 : 34}px Prompt, sans-serif`;
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            ctx.fillText(labels[i] ?? '🎁', r - 40, 0, r * .55);
            ctx.restore();
        }
        ctx.restore();
        // ขอบทอง + ไฟกะพริบ
        ctx.beginPath();
        ctx.arc(r, r, r - 14, 0, TAU);
        ctx.lineWidth = 18;
        ctx.strokeStyle = '#fbbf24';
        ctx.stroke();
        const blink = Math.floor(angle * 8);
        for (let i = 0; i < 24; i++) {
            ctx.beginPath();
            ctx.arc(r + Math.cos(i * TAU / 24) * (r - 14), r + Math.sin(i * TAU / 24) * (r - 14), 5, 0, TAU);
            ctx.fillStyle = (i + blink) % 2 ? '#fff' : '#f43f5e';
            ctx.fill();
        }
        ctx.beginPath();
        ctx.arc(r, r, 46, 0, TAU);
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.lineWidth = 8;
        ctx.stroke();
        ctx.font = '44px sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('🎁', r, r + 3);
    }

    // เลือกช่องที่จะแสดง โดยต้องมีผู้ชนะอยู่ด้วย คืนตำแหน่งผู้ชนะ
    function load(all, winner) {
        let shown = all.slice();
        for (let i = shown.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [shown[i], shown[j]] = [shown[j], shown[i]];
        }
        shown = shown.slice(0, MAX);
        let index = shown.indexOf(winner);
        if (winner !== undefined && index < 0) {
            index = Math.floor(Math.random() * Math.max(1, shown.length));
            shown[index] = winner;
        }
        labels = shown;
        return index;
    }

    return {
        show(all) {
            load(all);
            canvas().parentElement.hidden = false;
            paint();
        },
        hide() { canvas().parentElement.hidden = true; },

        spin(all, winner, say) {
            const index = load(all, winner);
            canvas().parentElement.hidden = false;
            const slice = TAU / labels.length;
            const jitter = () => (Math.random() - .5) * .3;
            const from = angle;
            // มุมที่ทำให้กลางช่องผู้ชนะอยู่ใต้เข็ม หลังหมุนไปอย่างน้อย 6 รอบ
            let target = -(index + .5) * slice;
            target += Math.ceil((from - target) / TAU + 6) * TAU;
            // ระยะแกว่งคิดเป็นองศา ไม่ให้เวอร์เกินเมื่อมีช่องน้อย
            const step = Math.min(slice, .45);
            const edge = (slice / 2) * .93;
            const moves = [ // [จบที่วินาที, มุมปลายทาง, จังหวะ, คำแซว]
                [0.7, from - 1.2, ease.inOut, 'ตั้งหลักก่อนนะ... 😏'],
                [3.8, target + step * (3 + jitter()), ease.out, 'หมุนไปแล้ววว! 🌀'],
                [5.0, target - step * (4 + jitter()), ease.inOut, 'เอ๊ะ! หมุนกลับเฉยเลย 😜'],
                [6.0, target + step * (2 + jitter()), ease.inOut, 'ไม่เอาดีกว่า ไปต่อ! 🏃'],
                [7.1, target - edge - slice * .06, ease.out, 'จะหยุดช่องนี้แล้วววว... 😳'],
                [8.3, target - edge + slice * .04, ease.inOut, 'ลุ้น... ลุ้น... 🫣'],
                [DRAW_ANIMATION_MS / 1000, target, ease.back, 'ดีดดด! 💥'],
            ];
            return new Promise((resolve) => {
                const start = performance.now();
                let current = -1;
                let under = -1;
                const frame = (now) => {
                    const t = (now - start) / 1000;
                    let k = moves.findIndex((m) => t < m[0]);
                    if (k < 0) k = moves.length - 1;
                    const [end, to, curve, text] = moves[k];
                    const begin = k ? moves[k - 1][0] : 0;
                    const a = k ? moves[k - 1][1] : from;
                    angle = a + (to - a) * curve(Math.min(1, (t - begin) / (end - begin)));
                    if (k !== current) { current = k; say(text, null); }
                    const at = indexAt(angle);
                    if (at !== under) {
                        under = at;
                        say(null, labels[at]);
                        tone(520 + (at % 8) * 45, .05);
                        const pin = canvas().parentElement;
                        pin.classList.remove('tick');
                        void pin.offsetWidth;
                        pin.classList.add('tick');
                    }
                    paint();
                    if (t < moves[moves.length - 1][0]) return requestAnimationFrame(frame);
                    angle = target;
                    paint();
                    resolve();
                };
                requestAnimationFrame(frame);
            });
        },
    };
})();
