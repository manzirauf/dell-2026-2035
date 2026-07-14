<?php
require '../../config.php';

requireAdmin();
$id = $_GET['id'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) fail('User not found.', 404);

$stmt = $pdo->prepare('SELECT COUNT(*) c FROM shares WHERE user_id = ?');
$stmt->execute([$id]);
$shareCount = $stmt->fetch()['c'];

$profile = publicUser($u);
$profile['shareCount'] = (int)$shareCount;
// Note: password is never returned, even to admins — only a hash exists server-side.

respond($profile);
