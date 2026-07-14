<?php
require '../config.php';

$user = requireLogin();
$today = date('Y-m-d');

if ($user['last_claim'] === $today) {
    fail('You already claimed today. Come back tomorrow!');
}

$total = 200 + (float)$user['daily_earnings'];

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE users SET balance = balance + ?, last_claim = ? WHERE id = ?');
    $stmt->execute([$total, $today, $user['id']]);

    $stmt = $pdo->prepare(
        "INSERT INTO transactions (id, user_id, type, amount, status, note)
         VALUES (?,?,'claim',?,'completed',?)"
    );
    $stmt->execute([genId('txn'), $user['id'], $total, "200 base + " . $user['daily_earnings'] . " share earnings"]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Claim failed. Try again.', 500);
}

respond(['success' => true, 'total' => $total]);
