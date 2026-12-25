<?php
declare(strict_types=1);

function secure_shuffle(array $a): array
{
    for ($i = count($a) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
    }
    return $a;
}

/**
 * จับคู่ของขวัญ (id เจ้าของ) กับผู้รับ โดยไม่มีใครได้ของตัวเอง และผู้รับไม่ซ้ำ
 * @return array<int,int> giftId => receiverId
 */
function match_gifts(array $giftIds, array $receiverIds): array
{
    $gifts = secure_shuffle(array_values($giftIds));
    $all = secure_shuffle(array_values($receiverIds));
    $n = count($gifts);
    if ($n === 0 || count($all) < $n) {
        throw new UserError('จำนวนผู้รับไม่พอกับจำนวนของขวัญ');
    }
    $picked = array_slice($all, 0, $n);

    if ($n === 1) {
        $others = array_values(array_diff($all, $gifts));
        if (!$others) {
            throw new UserError('เหลือเฉพาะของขวัญของตัวเอง จับคู่ไม่ได้');
        }
        return [$gifts[0] => $others[0]];
    }
    // ใครได้ของตัวเอง ให้สลับกับคนถัดไป (id ไม่ซ้ำ จึงไม่ชนทั้งสองตำแหน่งหลังสลับ)
    for ($i = 0; $i < $n; $i++) {
        if ($picked[$i] === $gifts[$i]) {
            $k = ($i + 1) % $n;
            [$picked[$i], $picked[$k]] = [$picked[$k], $picked[$i]];
        }
    }
    return array_combine($gifts, $picked);
}
