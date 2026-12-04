<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

/*
 * Precious Satin Bouquet configuration.
 * For production, set PS_DB_HOST, PS_DB_NAME, PS_DB_USER and PS_DB_PASS
 * as environment variables instead of editing this file.
 */

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

/*
 * Use a separate session for the Admin panel.
 * Customer pages use precious_satin_session.
 * Admin pages use precious_satin_admin_session.
 */
$isAdminArea = isset($_SERVER['REQUEST_URI'])
    && str_contains($_SERVER['REQUEST_URI'], '/admin/');

if ($isAdminArea) {
    session_name('precious_satin_admin_session');
} else {
    session_name('precious_satin_session');
}

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

date_default_timezone_set('Asia/Manila');

$DB_HOST = getenv('PS_DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('PS_DB_NAME') ?: 'precious_satin_bouquet';
$DB_USER = getenv('PS_DB_USER') ?: 'precious_satin_user';
$DB_PASS = getenv('PS_DB_PASS') ?: 'admin123';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_errno) {
    error_log('Precious Satin database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('The store is temporarily unavailable. Please try again later.');
}

$conn->set_charset('utf8mb4');

const SHOP_NAME = 'Precious Satin Bouquet';
const SHOP_TAGLINE = 'Fleur de Satin Collection';
const SHOP_FB = 'https://www.facebook.com/profile.php?id=61577825431395';
const GCash_NUMBER = '09XX XXX XXXX';
const GCash_QR_IMAGE = 'assets/img/gcash.png';

const PASSWORD_OTP_MINUTES = 10;
const PASSWORD_OTP_MAX_ATTEMPTS = 5;
const MAX_CART_QUANTITY = 100;
const MAX_UPLOAD_BYTES = 2_097_152;
define('MAIL_FROM', getenv('PS_MAIL_FROM') ?: 'no-reply@precioussatin.local');

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url, true, 302);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Your session expired. Please go back and try again.');
    }
}

function user(): ?array {
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

function require_login(): void {
    if (!user()) {
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
    }
}

function is_admin(): bool {
    return isset($_SESSION['admin']) && is_array($_SESSION['admin']);
}

function require_admin(): void {
    if (!is_admin()) {
        redirect('login.php');
    }
}

function money(mixed $n): string {
    return '₱' . number_format((float)$n, 2);
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = [$type, $message];
}

function take_flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function cart_count(): int {
    if (!user()) return 0;
    global $conn;
    $stmt = $conn->prepare('SELECT COALESCE(SUM(quantity),0) AS c FROM cart WHERE user_id=?');
    if (!$stmt) return 0;
    $uid = (int)user()['id'];
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $count = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count;
}

function password_score(string $password): array {
    $score = 0;
    $tips = [];
    if (strlen($password) >= 8) $score++; else $tips[] = 'Use at least 8 characters.';
    if (preg_match('/[A-Z]/', $password)) $score++; else $tips[] = 'Add an uppercase letter.';
    if (preg_match('/[a-z]/', $password)) $score++; else $tips[] = 'Add a lowercase letter.';
    if (preg_match('/\d/', $password)) $score++; else $tips[] = 'Add a number.';
    if (preg_match('/[^A-Za-z0-9]/', $password)) $score++; else $tips[] = 'Add a symbol.';
    return [$score, $tips];
}


function send_password_otp(string $email, string $otp): bool {
    $subject = SHOP_NAME . ' password reset code';
    $message = "Your Precious Satin Bouquet password reset code is: {$otp}\n\n"
             . "This code expires in " . PASSWORD_OTP_MINUTES . " minutes.\n"
             . "If you did not request a password reset, you can ignore this email.";
    $headers = [
        'From: ' . MAIL_FROM,
        'Reply-To: ' . MAIL_FROM,
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    return function_exists('mail') && @mail(
        $email,
        $subject,
        $message,
        implode("\r\n", $headers)
    );
}

function image_url(?string $image, string $fallback = 'assets/img/PS.jpg'): string {
    $image = trim((string)$image);
    if ($image === '') return $fallback;
    if (preg_match('#^https?://#i', $image)) return $image;
    if (str_starts_with($image, 'assets/')) return $image;
    return 'assets/img/products/' . ltrim($image, '/');
}

function notify_user(int $userId, string $title, string $message, string $link = ''): bool {
    global $conn;
    if ($userId <= 0) return false;
    $stmt = $conn->prepare('INSERT INTO notifications(user_id,title,message,link) VALUES(?,?,?,?)');
    if (!$stmt) return false;
    $stmt->bind_param('isss', $userId, $title, $message, $link);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function product_image_url(?string $image, string $prefix = ''): string {
    static $cache = [];
    $root = __DIR__ . '/';
    $fallback = 'assets/img/PS.jpg';
    $image = trim((string)$image);

    if ($image === '') return $prefix . $fallback;
    if (preg_match('#^https?://#i', $image)) return $image;

    if (!isset($cache[$image])) {
        $rel  = ltrim($image, '/');
        $base = basename($rel);
        $found = null;

        foreach ([$rel, 'assets/img/products/' . $base, 'assets/img/' . $base] as $candidate) {
            if (is_file($root . $candidate)) { $found = $candidate; break; }
        }

        // last resort: search every folder under assets/img for the same filename
        if (!$found && is_dir($root . 'assets/img')) {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root . 'assets/img', FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $f) {
                if ($f->isFile() && strcasecmp($f->getFilename(), $base) === 0) {
                    $found = str_replace('\\', '/', substr($f->getPathname(), strlen($root)));
                    break;
                }
            }
        }
        $cache[$image] = $found ?? $fallback;
    }
    return $prefix . $cache[$image];
}