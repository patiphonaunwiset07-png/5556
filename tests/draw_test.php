<?php
// php tests/draw_test.php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/draw.php';

function check(bool $ok, string $what): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL: $what\n");
        exit(1);
    }
}

for ($run = 0; $run < 3000; $run++) {
    $gifts = range(1, random_int(1, 8));
    $receivers = range(1, random_int(max(2, count($gifts)), 10));
    $pairs = match_gifts($gifts, $receivers);
    check(count($pairs) === count($gifts), 'every gift matched');
    check(count(array_unique($pairs)) === count($pairs), 'receivers unique');
    foreach ($pairs as $g => $r) {
        check($g !== $r, 'nobody gets own gift');
        check(in_array($r, $receivers, true), 'receiver valid');
    }
}
try {
    match_gifts([1], [1]);
    check(false, 'own gift only must fail');
} catch (UserError $e) {
}
echo "OK\n";
