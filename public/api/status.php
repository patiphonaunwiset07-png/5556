<?php
// หน้าผู้ร่วมงานเรียกทุก ~2 วินาที: สถานะตั๋วของตัวเอง + ผลสุ่มสดล่าสุด
require __DIR__ . '/../../includes/bootstrap.php';

$out = ['ticket' => null, 'received' => null, 'live' => null];
$token = input('t');
$myId = null;

if (preg_match('/^[a-f0-9]{32}$/', $token)) {
    $me = q('SELECT * FROM registrations WHERE token = ?', [$token])->fetch();
    if ($me) {
        $v = reg_view($me);
        $myId = $v['id'];
        unset($v['receiver'], $v['receiver_id'], $v['handed_at']); // ไม่บอกเจ้าของว่าใครได้ของ
        $out['ticket'] = $v;
        $gift = q('SELECT * FROM registrations WHERE receiver_id = ?', [$myId])->fetch();
        if ($gift) {
            $out['received'] = [
                'lucky' => lucky($gift['lucky_number']),
                'photo' => '../uploads/' . $gift['photo'],
                'from' => $gift['name'] . ' (' . $gift['year_level'] . ')',
            ];
        }
    }
}

$live = setting('live');
if ($live && setting('broadcast', true) && time() - $live['ts'] < 30) {
    $live['mine'] = $myId !== null && in_array($myId, $live['ids'], true);
    unset($live['ids'], $live['ts']);
    $out['live'] = $live;
}
json_out($out);
