<?php
require __DIR__ . '/../../includes/bootstrap.php';

$me = require_staff(true);
$action = input('action', 'list');
if ($action === 'list') {
    json_out(['items' => q('SELECT id, name, role FROM staff ORDER BY id')->fetchAll()]);
}
require_post();
$id = (int) input('id');

/** ต้องเหลือแอดมินอย่างน้อย 1 คนเสมอ */
function keep_one_admin(): void
{
    if ((int) q("SELECT COUNT(*) FROM staff WHERE role = 'admin'")->fetchColumn() < 1) {
        throw new UserError('ต้องมีแอดมินอย่างน้อย 1 คน');
    }
}

if ($action === 'save') {
    $name = input('name');
    $pin = input('pin');
    $role = input('role');
    if ($name === '' || mb_strlen($name) > 100 || !in_array($role, ['admin', 'staff'], true)) {
        throw new UserError('ข้อมูลไม่ถูกต้อง');
    }
    if (($pin !== '' || !$id) && !preg_match('/^\d{4,8}$/', $pin)) {
        throw new UserError('PIN ต้องเป็นตัวเลข 4–8 หลัก');
    }
    locked(function () use ($id, $name, $pin, $role) {
        if ($pin !== '') {
            foreach (q('SELECT name, pin_hash FROM staff WHERE id <> ?', [$id]) as $s) {
                if (password_verify($pin, $s['pin_hash'])) {
                    throw new UserError('PIN นี้มีคนใช้แล้ว', 409);
                }
            }
        }
        if ($id) {
            q('UPDATE staff SET name = ?, role = ? WHERE id = ?', [$name, $role, $id]);
            if ($pin !== '') {
                q('UPDATE staff SET pin_hash = ? WHERE id = ?', [password_hash($pin, PASSWORD_DEFAULT), $id]);
            }
        } else {
            q('INSERT INTO staff (name, pin_hash, role) VALUES (?, ?, ?)', [$name, password_hash($pin, PASSWORD_DEFAULT), $role]);
        }
        keep_one_admin();
    });
    json_out(['ok' => true]);
}

if ($action === 'delete') {
    if ($id === (int) $me['id']) {
        throw new UserError('ลบบัญชีตัวเองไม่ได้');
    }
    locked(function () use ($id) {
        q('DELETE FROM staff WHERE id = ?', [$id]);
        keep_one_admin();
    });
    json_out(['ok' => true]);
}
throw new UserError('ไม่รู้จักคำสั่ง');
