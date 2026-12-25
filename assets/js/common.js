// ฟังก์ชันที่ใช้ร่วมกันทุกหน้า
const DRAW_ANIMATION_MS = 9000; // เวทีและมือถือใช้เวลาเท่ากัน จะได้ไม่เฉลยก่อนวงล้อหยุด

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const store = {
    get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* โหมดส่วนตัว */ } },
};

async function api(url, data, retried = false) {
    const meta = document.querySelector('meta[name=csrf]');
    const options = { cache: 'no-store', headers: {} };
    if (data) {
        options.method = 'POST';
        options.headers['X-CSRF-Token'] = meta.content;
        options.body = data instanceof FormData ? data : new URLSearchParams(data);
    }
    let res;
    try {
        res = await fetch(url, options);
    } catch (e) {
        throw new Error('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจ Wi-Fi แล้วลองใหม่');
    }
    // หน้าเปิดค้างจนรหัสหมดอายุ: ขอรหัสใหม่แล้วส่งซ้ำให้เอง (เซิร์ฟเวอร์ยังไม่ได้ทำรายการ จึงส่งซ้ำได้)
    if (res.status === 419 && !retried) {
        meta.content = (await (await fetch('../public/api/token.php', { cache: 'no-store' })).json()).csrf;
        return api(url, data, true);
    }
    const json = await res.json().catch(() => ({ error: 'เซิร์ฟเวอร์ตอบกลับผิดรูปแบบ' }));
    if (res.status === 401) location.href = 'login.php';
    if (!res.ok || json.error) throw new Error(json.error || 'เกิดข้อผิดพลาด');
    return json;
}

let toastTimer;
function toast(message, ok = false) {
    const t = document.getElementById('toast');
    (document.fullscreenElement || document.body).append(t);
    t.textContent = message;
    t.className = 'toast' + (ok ? ' ok' : '');
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.hidden = true; }, 3200);
}

function confirmBox(title, message) {
    const d = document.getElementById('confirmDialog');
    d.querySelector('h3').textContent = title;
    d.querySelector('p').textContent = message;
    d.returnValue = 'no';
    d.showModal();
    return new Promise((resolve) => d.addEventListener('close', () => resolve(d.returnValue === 'yes'), { once: true }));
}

function download(url, filename) {
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
}

// เสียง (เบราว์เซอร์จะเล่นได้หลังผู้ใช้แตะหน้าจอแล้ว)
let audioCtx;
let soundOn = true;
function tone(freq, length = 0.15, delay = 0, type = 'triangle') {
    if (!soundOn) return;
    try {
        audioCtx ??= new AudioContext();
        audioCtx.resume();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        const at = audioCtx.currentTime + delay;
        osc.type = type;
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(0.14, at);
        gain.gain.exponentialRampToValueAtTime(0.001, at + length);
        osc.connect(gain).connect(audioCtx.destination);
        osc.start(at);
        osc.stop(at + length);
    } catch (e) { /* ไม่มีเสียงก็ใช้งานต่อได้ */ }
}
const beep = (ok) => tone(ok ? 1050 : 320, ok ? 0.18 : 0.3, 0, ok ? 'sine' : 'sawtooth');
const fanfare = () => [523, 659, 784, 1047, 784, 1047, 1319].forEach((f, i) => tone(f, i === 6 ? 0.9 : 0.35, i * 0.11));

const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

// เอฟเฟกต์ต้องอยู่ในองค์ประกอบที่เต็มจออยู่ ไม่งั้นโหมดโปรเจกเตอร์จะมองไม่เห็น
const fxHost = () => document.fullscreenElement || document.body;

// เล่นอนิเมชันกระแทกซ้ำได้ทุกรอบ
function slam(...elements) {
    elements.forEach((e) => {
        e.classList.remove('slam');
        void e.offsetWidth;
        e.classList.add('slam');
    });
}

// แสงวาบ + ระเบิดกลางจอ + ปืนใหญ่สองข้าง + พลุต่อเนื่อง
function celebrate() {
    if (calm()) return;
    const flash = document.createElement('div');
    flash.className = 'fx-flash';
    fxHost().append(flash);
    setTimeout(() => flash.remove(), 800);
    if (!window.confetti) return;

    const canvas = document.createElement('canvas');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:10000';
    fxHost().append(canvas);
    const fire = confetti.create(canvas, { resize: true });
    const colors = ['#fbbf24', '#f43f5e', '#8b5cf6', '#10b981', '#38bdf8', '#ffffff'];

    fire({ particleCount: 160, spread: 100, startVelocity: 48, origin: { y: 0.6 }, colors });
    [[0, 60], [1, 120]].forEach(([x, angle]) => fire({ particleCount: 90, angle, spread: 60, startVelocity: 60, origin: { x, y: 0.85 }, colors }));
    for (let i = 1; i <= 8; i++) {
        setTimeout(() => fire({
            particleCount: 55, spread: 360, startVelocity: 28, gravity: 0.7, ticks: 90, shapes: ['star'], colors,
            origin: { x: 0.1 + Math.random() * 0.8, y: 0.1 + Math.random() * 0.4 },
        }), i * 350);
    }
    setTimeout(() => { fire.reset(); canvas.remove(); }, 6000);
}

// ของขวัญลอยพื้นหลังเฉพาะหน้าผู้ร่วมงาน
if (location.pathname.includes('/public/') && !calm()) {
    ['🎁', '✨', '🎉', '⭐', '🎈', '🎁', '✨', '🎊', '🎁', '⭐', '🎈', '✨'].forEach((icon, i) => {
        const s = document.createElement('span');
        s.className = 'fx-float';
        s.textContent = icon;
        s.style.cssText = `left:${(i * 8.3 + 2) % 98}%;font-size:${18 + (i * 7) % 22}px;animation-duration:${11 + (i * 5) % 12}s;animation-delay:-${(i * 3.7) % 15}s`;
        document.body.append(s);
    });
}
