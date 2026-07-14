<?php
// ── DATABASE CONFIG ─────────────────────────────────────────────────────────
// Fill these in with your cPanel MySQL database details.
// cPanel > MySQL Databases will show you the DB name and username
// (usually prefixed with your cPanel username, e.g. "cpaneluser_dell").
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_cpanel_db_name');
define('DB_USER', 'your_cpanel_db_user');
define('DB_PASS', 'your_cpanel_db_password');

// ── CONNECTION ───────────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed.']));
}

session_start();

header('Content-Type: application/json');
// Restrict this to your own domain in production instead of '*'.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// ── HELPERS ──────────────────────────────────────────────────────────────────
function jsonInput(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail(string $message, int $code = 400): void {
    respond(['error' => $message], $code);
}

function genId(string $prefix): string {
    return $prefix . bin2hex(random_bytes(8));
}

function genReferralCode(): string {
    return strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
}

function requireLogin(): array {
    if (empty($_SESSION['user_id'])) {
        fail('Not logged in.', 401);
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) fail('Session invalid.', 401);
    return $user;
}

function requireAdmin(): array {
    $user = requireLogin();
    if ($user['role'] !== 'admin') fail('Admin access required.', 403);
    return $user;
}

function pushAdminNotif(string $icon, string $title, string $sub): void {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO admin_notifs (id, icon, title, sub) VALUES (?,?,?,?)');
    $stmt->execute([genId('n'), $icon, $title, $sub]);
}

function getSetting(string $key, string $default = ''): string {
    global $pdo;
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function setSetting(string $key, string $value): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

// Serializes a user row for JSON responses, never exposing the password hash.
function publicUser(array $u): array {
    return [
        'id'               => $u['id'],
        'phone'            => $u['phone'],
        'name'             => $u['name'],
        'email'            => $u['email'],
        'balance'          => (float)$u['balance'],
        'invested'         => (float)$u['invested'],
        'dailyEarnings'    => (float)$u['daily_earnings'],
        'referralCode'     => $u['referral_code'],
        'referralEarnings' => (float)$u['referral_earnings'],
        'lastClaim'        => $u['last_claim'],
        'role'             => $u['role'],
        'joined'           => $u['joined'],
    ];
}
