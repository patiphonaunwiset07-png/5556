<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');
ini_set('display_errors', '0');

define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');

/** ข้อผิดพลาดที่แสดงข้อความให้ผู้ใช้เห็นได้ */
class UserError extends RuntimeException {}

set_exception_handler(function (Throwable $e): void {
    $known = $e instanceof UserError;
    if (!$known) {
        error_log((string) $e);
    }
    $msg = $known ? $e->getMessage() : 'ระบบขัดข้อง (ตรวจว่า MySQL เปิดอยู่และนำเข้า SQL แล้ว)';
    http_response_code($known ? ($e->getCode() ?: 400) : 500);
    if (str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $msg;
    }
    exit;
});

function config(string $key): mixed
{
    static $c;
    $c ??= require dirname(__DIR__) . '/config/config.php';
    return $c[$key];
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', config('db_host'), config('db_port'), config('db_name')),
            config('db_user'),
            config('db_pass'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** ทำงานภายใต้ lock + transaction กันสตาฟหลายเครื่องกดพร้อมกันแล้วเลขซ้ำ */
function locked(callable $fn): mixed
{
    if ((int) q("SELECT GET_LOCK(CONCAT(DATABASE(), '.gift'), 10)")->fetchColumn() !== 1) {
        throw new UserError('ระบบกำลังยุ่ง ลองใหม่อีกครั้ง', 503);
    }
    try {
        db()->beginTransaction();
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    } finally {
        q("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '.gift'))");
    }
}

/** เลขสุ่มว่างที่น้อยที่สุด — เรียกภายใน locked() เท่านั้น */
function next_lucky(): int
{
    $next = 1;
    foreach (q('SELECT lucky_number FROM registrations WHERE lucky_number IS NOT NULL ORDER BY lucky_number')->fetchAll(PDO::FETCH_COLUMN) as $used) {
        if ((int) $used !== $next) {
            break;
        }
        $next++;
    }
    return $next;
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function session_boot(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // เก็บแยกจากโปรเจกต์อื่น ไม่งั้นถูกล้างที่ 24 นาที หน้าที่เปิดค้างจะกดอะไรไม่ได้
        $dir = __DIR__ . '/sessions';
        if (is_dir($dir) || @mkdir($dir, 0700)) {
            session_save_path($dir);
        }
        ini_set('session.gc_maxlifetime', '43200');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '1000');
        session_name('GIFTSESS');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}

function csrf_token(): string
{
    session_boot();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new UserError('ต้องใช้ POST', 405);
    }
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        throw new UserError('หน้านี้หมดอายุ กรุณารีเฟรชแล้วลองใหม่', 419);
    }
}

/** สตาฟที่ล็อกอินอยู่ (อ่านจาก DB ทุกครั้ง ลบ/ลดสิทธิ์แล้วมีผลทันที) */
function current_staff(): ?array
{
    session_boot();
    if (empty($_SESSION['staff_id'])) {
        return null;
    }
    return q('SELECT id, name, role FROM staff WHERE id = ?', [$_SESSION['staff_id']])->fetch() ?: null;
}

function require_staff(bool $adminOnly = false): array
{
    $me = current_staff();
    if (!$me) {
        throw new UserError('กรุณาเข้าสู่ระบบ', 401);
    }
    if ($adminOnly && $me['role'] !== 'admin') {
        throw new UserError('เฉพาะแอดมินเท่านั้น', 403);
    }
    return $me;
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function json_out(array $data): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function setting(string $key, mixed $default = null): mixed
{
    $v = q('SELECT v FROM settings WHERE k = ?', [$key])->fetchColumn();
    return $v === false ? $default : json_decode($v, true);
}

function set_setting(string $key, mixed $value): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)',
        [$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
}

function reg_code(int|string $id): string
{
    return 'REG-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
}

function lucky(int|string|null $n): ?string
{
    return $n === null ? null : str_pad((string) $n, 3, '0', STR_PAD_LEFT);
}

/** แปลงแถวจาก DB เป็นข้อมูลส่งให้หน้าเว็บ (ไม่มี token) */
function reg_view(array $r): array
{
    return [
        'id' => (int) $r['id'],
        'code' => reg_code($r['id']),
        'name' => $r['name'],
        'year' => $r['year_level'],
        'photo' => '../uploads/' . $r['photo'],
        'lucky' => lucky($r['lucky_number']),
        'verified' => $r['verified_at'] !== null,
        'verified_by' => $r['verified_by'],
        'drawn' => $r['drawn_at'] !== null,
        'drawn_at' => $r['drawn_at'],
        'receiver_id' => $r['receiver_id'] === null ? null : (int) $r['receiver_id'],
        'receiver' => $r['receiver_name'],
        'handed_at' => $r['handed_at'] ? date('H:i', strtotime($r['handed_at'])) . ' น.' : null,
        'time' => date('H:i', strtotime($r['created_at'])) . ' น.',
    ];
}
