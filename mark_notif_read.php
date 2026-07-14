<?php
require '../../config.php';

requireAdmin();
$in = jsonInput();
$id = $in['id'] ?? null;

if ($id) {
    $stmt = $pdo->prepare('UPDATE admin_notifs SET is_read = 1 WHERE id = ?');
    $stmt->execute([$id]);
} else {
    // mark all as read
    $pdo->exec('UPDATE admin_notifs SET is_read = 1');
}

respond(['success' => true]);
