<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/photo.php';
require __DIR__ . '/../../includes/draw_actions.php';

$action = input('action', 'list');
if ($action === 'list') {
    require_staff();
    session_write_close();
    json_out(board_data());
}

require_post();

switch ($action) {
    case 'verify': // สแกน QR หรือพิมพ์รหัส
        $me = require_staff();
        if (!preg_match('/^(?:REG-)?0*(\d{1,9})$/i', input('code'), $m)) {
            throw new UserError('รูปแบบรหัสไม่ถูกต้อง');
        }
        json_out(locked(function () use ($me, $m) {
            $r = find_reg((int) $m[1]);
            if ($r['verified_at'] !== null) {
                throw new UserError($r['name'] . ' รับเลขไปแล้ว (#' . lucky($r['lucky_number']) . ')', 409);
            }
            $next = $r['lucky_number'] ?? next_lucky();
            q('UPDATE registrations SET lucky_number = ?, verified_at = NOW(), verified_by = ? WHERE id = ?', [$next, $me['name'], $r['id']]);
            return ['name' => $r['name'], 'lucky' => lucky($next)];
        }));

    case 'handover':
        $me = require_staff();
        handover_action($me['name']);

    case 'edit':
        require_staff(true);
        $name = input('name');
        $year = input('year');
        if ($name === '' || mb_strlen($name) > 100 || !in_array($year, config('years'), true)) {
            throw new UserError('ข้อมูลไม่ถูกต้อง');
        }
        find_reg((int) input('id'));
        q('UPDATE registrations SET name = ?, year_level = ? WHERE id = ?', [$name, $year, (int) input('id')]);
        json_out(['ok' => true]);

    case 'delete':
        require_staff(true);
        $r = find_reg((int) input('id'));
        locked(function () use ($r) {
            // ของที่คนนี้ได้รับไว้ ให้กลับไปสุ่มใหม่ได้
            q('UPDATE registrations SET drawn_at = NULL, receiver_id = NULL, receiver_name = NULL, handed_at = NULL, handed_by = NULL WHERE receiver_id = ?', [$r['id']]);
            q('DELETE FROM registrations WHERE id = ?', [$r['id']]);
        });
        delete_photo($r['photo']);
        json_out(['ok' => true]);

    case 'renumber':
        require_staff(true);
        locked(function () {
            $ids = q('SELECT id FROM registrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
            q('UPDATE registrations SET lucky_number = NULL');
            foreach ($ids as $i => $id) {
                q('UPDATE registrations SET lucky_number = ? WHERE id = ?', [$i + 1, $id]);
            }
        });
        json_out(['ok' => true]);

    case 'clear':
        require_staff(true);
        $photos = locked(function () {
            $photos = q('SELECT photo FROM registrations')->fetchAll(PDO::FETCH_COLUMN);
            q('DELETE FROM registrations');
            set_setting('live', null);
            return $photos;
        });
        array_map('delete_photo', $photos);
        db()->exec('ALTER TABLE registrations AUTO_INCREMENT = 1');
        json_out(['ok' => true]);

    case 'seed':
        $me = require_staff(true);
        $names = ['ก้อง', 'พลอย', 'มิ้นท์', 'เจมส์', 'แบม', 'นนท์', 'มายด์', 'ภูมิ', 'ฟ้า', 'ออม', 'เบนซ์', 'นัท', 'ต้นกล้า', 'ขิง', 'แพร', 'เติ้ล', 'ซีน', 'พีท', 'บิว', 'ไอซ์'];
        $colors = [[244, 63, 94], [59, 130, 246], [16, 185, 129], [245, 158, 11], [139, 92, 246]];
        locked(function () use ($me, $names, $colors) {
            $next = (int) q('SELECT COALESCE(MAX(lucky_number), 0) FROM registrations')->fetchColumn();
            for ($i = 1; $i <= 50; $i++) {
                $img = imagecreatetruecolor(300, 300);
                imagefill($img, 0, 0, imagecolorallocate($img, ...$colors[$i % 5]));
                imagestring($img, 5, 120, 142, "GIFT $i", imagecolorallocate($img, 255, 255, 255));
                $photo = bin2hex(random_bytes(16)) . '.jpg';
                imagejpeg($img, UPLOAD_DIR . $photo, 80);
                $verified = $i <= 40;
                q('INSERT INTO registrations (token, name, year_level, photo, lucky_number, verified_at, verified_by) VALUES (?, ?, ?, ?, ?, ?, ?)', [
                    bin2hex(random_bytes(16)),
                    $names[($i - 1) % count($names)] . " (ทดสอบ $i)",
                    config('years')[random_int(0, count(config('years')) - 1)],
                    $photo,
                    ++$next,
                    $verified ? date('Y-m-d H:i:s') : null,
                    $verified ? $me['name'] : null,
                ]);
            }
        });
        json_out(['ok' => true]);

    default:
        throw new UserError('ไม่รู้จักคำสั่ง');
}
