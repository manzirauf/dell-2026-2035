<?php
require '../config.php';

$in = jsonInput();
$name  = trim($in['name'] ?? '');
$phone = trim($in['phone'] ?? '');
$email = trim($in['email'] ?? '');
$pass  = trim($in['password'] ?? '');
$ref   = trim($in['referralCode'] ?? '');

if (!$name || !$phone || !$email || !$pass) fail('Fill all required fields.');
if (strlen($pass) < 6) fail('Password must be at least 6 characters.');

$stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
$stmt->execute([$phone]);
if ($stmt->fetch()) fail('Phone number already registered.');

$referredBy = null;
if ($ref) {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE referral_code = ?');
    $stmt->execute([strtoupper($ref)]);
    $refUser = $stmt->fetch();
    if (!$refUser) fail('Invalid referral code.');
    $referredBy = $refUser['id'];
}

$id = genId('usr');
$hash = password_hash($pass, PASSWORD_BCRYPT);
$refCode = genReferralCode();

$stmt = $pdo->prepare(
    'INSERT INTO users (id, phone, name, email, password_hash, referral_code, referred_by)
     VALUES (?,?,?,?,?,?,?)'
);
$stmt->execute([$id, $phone, $name, $email, $hash, $refCode, $referredBy]);

respond(['success' => true, 'message' => 'Account created! Redirecting to login...']);
