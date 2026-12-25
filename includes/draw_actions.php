<?php
declare(strict_types=1);

require_once __DIR__ . '/draw.php';

/** ข้อมูลสำหรับหน้าสุ่ม/รายชื่อ (ไม่มี token) */
function board_data(): array
{
    $rows = q('SELECT * FROM registrations ORDER BY id DESC')->fetchAll();
    $special = q('SELECT r.id, r.name, r.year_level AS year, w.won_at FROM special_winners w
                  JOIN registrations r ON r.id = w.registration_id ORDER BY w.id DESC')->fetchAll();
    return ['items' => array_map('reg_view', $rows), 'special' => $special, 'broadcast' => setting('broadcast', true)];
}

function find_reg(int $id): array
{
    $r = q('SELECT * FROM registrations WHERE id = ?', [$id])->fetch();
    if (!$r) {
        throw new UserError('ไม่พบรายการนี้', 404);
    }
    return $r;
}

/** ส่งผลไปหน้าจอมือถือผู้ร่วมงาน (เขาโพลมาอ่าน) */
function publish(string $mode, string $label, string $number, string $info, ?string $photo, array $ids): void
{
    set_setting('live', [
        'id' => bin2hex(random_bytes(8)), 'ts' => time(), 'mode' => $mode,
        'label' => $label, 'number' => $number, 'info' => $info, 'photo' => $photo, 'ids' => $ids,
    ]);
}

/** บันทึกว่ามอบของชิ้นนี้แล้ว (ไม่ต้องใส่ชื่อ) ชิ้นนั้นออกจากรอบสุ่ม */
function handover_action(string $actor): never
{
    locked(function () use ($actor) {
        $gift = find_reg((int) input('id'));
        if ($gift['handed_at'] !== null) {
            throw new UserError('ของชิ้นนี้บันทึกมอบไปแล้ว', 409);
        }
        q('UPDATE registrations SET handed_at = NOW(), handed_by = ?, drawn_at = COALESCE(drawn_at, NOW(6)) WHERE id = ?',
            [$actor, $gift['id']]);
    });
    json_out(['ok' => true]);
}

/** คำสั่งสุ่มทั้งหมด — ผู้เรียกต้องตรวจสิทธิ์และ require_post() ก่อน */
function draw_action(string $action, string $actor): never
{
    switch ($action) {
        case 'broadcast':
            set_setting('broadcast', input('on') === '1');
            json_out(['ok' => true]);

        case 'gift':
            $year = input('year');
            $drawerId = (int) input('drawer');
            json_out(locked(function () use ($year, $drawerId) {
                $drawer = null;
                if ($drawerId) {
                    $drawer = q('SELECT * FROM registrations WHERE id = ?', [$drawerId])->fetch();
                    if (!$drawer) {
                        throw new UserError('ไม่พบคนจับ', 404);
                    }
                    if (q('SELECT 1 FROM registrations WHERE receiver_id = ?', [$drawerId])->fetchColumn()) {
                        throw new UserError($drawer['name'] . ' ได้รับของขวัญไปแล้ว', 409);
                    }
                }
                $pool = q('SELECT * FROM registrations WHERE lucky_number IS NOT NULL AND drawn_at IS NULL
                           AND id <> ? AND (? = \'\' OR year_level = ?)', [$drawerId, $year, $year])->fetchAll();
                if (!$pool) {
                    throw new UserError('ไม่มีของขวัญให้สุ่มตามเงื่อนไขที่เลือก');
                }
                $w = $pool[random_int(0, count($pool) - 1)];
                $receiverName = $drawer ? $drawer['name'] . ' (' . $drawer['year_level'] . ')' : null;
                q('UPDATE registrations SET drawn_at = NOW(6), receiver_id = ?, receiver_name = ?,
                   handed_at = IF(? IS NULL, NULL, NOW()) WHERE id = ?',
                    [$drawer['id'] ?? null, $receiverName, $receiverName, $w['id']]);

                $info = "ของขวัญของ: {$w['name']} ({$w['year_level']})" . ($receiverName ? "\n🎉 ผู้ได้รับ: $receiverName" : '');
                publish('gift', 'ได้ของขวัญหมายเลข', lucky($w['lucky_number']), $info, '../uploads/' . $w['photo'],
                    array_values(array_filter([(int) $w['id'], $drawer ? (int) $drawer['id'] : null])));

                $view = reg_view($w);
                $view['receiver'] = $receiverName;
                return ['winner' => $view];
            }));

        case 'special':
            $year = input('year');
            json_out(locked(function () use ($year) {
                $pool = q('SELECT * FROM registrations WHERE id NOT IN (SELECT registration_id FROM special_winners)
                           AND (? = \'\' OR year_level = ?)', [$year, $year])->fetchAll();
                if (!$pool) {
                    throw new UserError('ไม่มีรายชื่อให้สุ่ม');
                }
                $w = $pool[random_int(0, count($pool) - 1)];
                q('INSERT INTO special_winners (registration_id) VALUES (?)', [$w['id']]);
                publish('special', 'ผู้โชคดีคือ', '🏆', "{$w['name']} ({$w['year_level']})", null, [(int) $w['id']]);
                return ['winner' => reg_view($w)];
            }));

        case 'auto':
            json_out(locked(function () use ($actor) {
                $gifts = q('SELECT id FROM registrations WHERE lucky_number IS NOT NULL AND drawn_at IS NULL')->fetchAll(PDO::FETCH_COLUMN);
                if (count($gifts) < 2) {
                    throw new UserError('ต้องมีของขวัญที่ยังไม่ถูกจับอย่างน้อย 2 ชิ้น');
                }
                $people = [];
                foreach (q('SELECT id, name, year_level FROM registrations WHERE lucky_number IS NOT NULL AND id NOT IN
                            (SELECT receiver_id FROM registrations WHERE receiver_id IS NOT NULL)') as $p) {
                    $people[(int) $p['id']] = $p['name'] . ' (' . $p['year_level'] . ')';
                }
                $pairs = match_gifts(array_map('intval', $gifts), array_keys($people));
                foreach ($pairs as $giftId => $receiverId) {
                    q('UPDATE registrations SET drawn_at = NOW(6), receiver_id = ?, receiver_name = ?, handed_at = NOW(), handed_by = ? WHERE id = ?',
                        [$receiverId, $people[$receiverId], $actor, $giftId]);
                }
                publish('gift', 'สุ่มแจกทุกคนพร้อมกันแล้ว!', 'ALL!', 'เช็คของขวัญที่คุณได้รับในหน้าตั๋ว', null,
                    array_values($pairs));
                return ['count' => count($pairs)];
            }));

        case 'reset':
            $mode = input('mode');
            locked(function () use ($mode) {
                if ($mode === 'special') {
                    q('DELETE FROM special_winners');
                } else {
                    q('UPDATE registrations SET drawn_at = NULL, receiver_id = NULL, receiver_name = NULL, handed_at = NULL, handed_by = NULL');
                }
                set_setting('live', null);
            });
            json_out(['ok' => true]);
        default:
            throw new UserError('ไม่รู้จักคำสั่ง');
    }
}
