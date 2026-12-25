<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_staff()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_post();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $pin = input('pin');
        $staffId = locked(function () use ($ip, $pin): ?int {
            $a = q('SELECT fails, locked_until > NOW() AS blocked FROM login_attempts WHERE ip = ?', [$ip])->fetch();
            if ($a && $a['blocked']) {
                return 0;
            }
            foreach (q('SELECT id, pin_hash FROM staff')->fetchAll() as $s) {
                if (password_verify($pin, $s['pin_hash'])) {
                    q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
                    return (int) $s['id'];
                }
            }
            // ผิดครบ 5 ครั้ง ล็อก 1 นาที
            $fails = ($a['fails'] ?? 0) + 1;
            q('INSERT INTO login_attempts (ip, fails, locked_until) VALUES (?, ?, IF(? >= 5, NOW() + INTERVAL 1 MINUTE, NULL))
               ON DUPLICATE KEY UPDATE fails = VALUES(fails), locked_until = VALUES(locked_until)',
                [$ip, $fails >= 5 ? 0 : $fails, $fails]);
            return null;
        });
        if ($staffId) {
            session_regenerate_id(true);
            $_SESSION['staff_id'] = $staffId;
            header('Location: index.php');
            exit;
        }
        $error = $staffId === 0 ? 'ใส่ PIN ผิดหลายครั้ง รอ 1 นาทีแล้วลองใหม่' : 'รหัส PIN ไม่ถูกต้อง';
    } catch (UserError $e) {
        $error = $e->getMessage();
    }
}

page_head('เข้าสู่ระบบสตาฟ', ['css/admin.css']);
?>
<main class="card login body center">
    <div class="huge">🔒</div>
    <h2>เข้าสู่ระบบสตาฟ</h2>
    <p class="hint">กรอกรหัส PIN เพื่อเข้าใช้งาน</p>
    <?php if ($error): ?><p class="box danger"><?= h($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <label><input type="password" name="pin" class="pin" inputmode="numeric" autocomplete="current-password" required autofocus></label>
        <button class="btn dark big">เข้าสู่ระบบ</button>
    </form>
    <p><a class="hint" href="../public/">กลับหน้าลงทะเบียน</a></p>
</main>
<?php page_foot();
