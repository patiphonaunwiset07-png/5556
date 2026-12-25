<?php
declare(strict_types=1);

/** ส่วนหัว/ท้ายหน้าเว็บ ใช้ร่วมกันทั้ง public และ admin (ทุกหน้าอยู่ลึก 1 ชั้นจากรากโปรเจกต์) */
function page_head(string $title, array $css = [], string $bodyClass = '', string $api = ''): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    ?><!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= h(csrf_token()) ?>">
    <title><?= h($title) ?> · <?= h(config('event_title')) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="../assets/css/base.css">
<?php if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/')) { array_unshift($css, '../assets/css/board.css'); } ?>
<?php foreach ($css as $f): ?>    <link rel="stylesheet" href="<?= h($f) ?>">
<?php endforeach; ?>    <link rel="stylesheet" href="../assets/css/fx.css">
</head>
<body class="<?= h($bodyClass) ?>"<?= $api ? ' data-api="' . h($api) . '"' : '' ?>>
<?php
}

function page_foot(array $js = []): void
{
    ?><div id="toast" class="toast" role="status" hidden></div>
<dialog id="confirmDialog" class="dialog">
    <h3></h3><p></p>
    <form method="dialog" class="row">
        <button value="no" class="btn grow">ยกเลิก</button>
        <button value="yes" class="btn primary grow">ยืนยัน</button>
    </form>
</dialog>
<script src="../assets/js/common.js"></script>
<?php foreach ($js as $src): ?><script src="<?= h($src) ?>"></script>
<?php endforeach; ?></body>
</html>
<?php
}

/** เมนูฝั่งแอดมิน */
function admin_header(array $me, string $active): void
{
    $tabs = ['index' => '📷 สแกน & รายชื่อ', 'draw' => '🎲 สุ่มของขวัญ', 'summary' => '📊 สรุปยอด'];
    if ($me['role'] === 'admin') {
        $tabs += ['staff' => '👥 สตาฟ & ตั้งค่า', 'poster' => '🖨️ โปสเตอร์ QR'];
    }
    ?><header class="admin-top">
    <div><strong>แดชบอร์ดสตาฟ</strong>
        <small><?= h($me['name']) ?> <span class="badge"><?= h(strtoupper($me['role'])) ?></span></small></div>
    <div class="row">
        <?php if ($me['role'] === 'admin'): ?><a class="btn small ok" href="export.php">ส่งออก CSV</a><?php endif; ?>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <button class="btn small">ออกจากระบบ</button>
        </form>
    </div>
</header>
<nav class="tabs">
<?php foreach ($tabs as $key => $label): ?>
    <a href="<?= $key ?>.php" class="<?= $key === $active ? 'active' : '' ?>"><?= $label ?></a>
<?php endforeach; ?>
</nav>
<?php
}

/** หน้า admin ต้องล็อกอิน ถ้าไม่ให้เด้งไป login */
function page_staff(bool $adminOnly = false): array
{
    $me = current_staff();
    if (!$me) {
        header('Location: login.php');
        exit;
    }
    if ($adminOnly && $me['role'] !== 'admin') {
        header('Location: index.php');
        exit;
    }
    return $me;
}
