<?php
require '../../config.php';

$admin = requireAdmin();
$in = jsonInput();
$action = $in['action'] ?? '';

if ($action === 'deposit_code') {
    $code = trim($in['value'] ?? '');
    if (!$code) fail('Enter a new code.');
    setSetting('deposit_code', $code);
    respond(['success' => true]);

} elseif ($action === 'telegram_link') {
    $link = trim($in['value'] ?? '');
    if (strpos($link, 'http') !== 0) fail('Enter a valid URL.');
    setSetting('telegram_link', $link);
    respond(['success' => true]);

} elseif ($action === 'admin_password') {
    $pass = trim($in['value'] ?? '');
    if (strlen($pass) < 6) fail('Password must be 6+ characters.');
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$hash, $admin['id']]);
    respond(['success' => true]);

} else {
    fail('Unknown action.');
}
