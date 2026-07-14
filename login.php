<?php
require '../config.php';

$in = jsonInput();
$phone = trim($in['phone'] ?? '');
$pass  = trim($in['password'] ?? '');

$stmt = $pdo->prepare('SELECT * FROM users WHERE phone = ?');
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user || !password_verify($pass, $user['password_hash'])) {
    fail('Incorrect phone or password.', 401);
}

$_SESSION['user_id'] = $user['id'];

respond(['success' => true, 'user' => publicUser($user)]);
