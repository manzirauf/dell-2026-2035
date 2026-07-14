<?php
require '../../config.php';

requireAdmin();
$in = jsonInput();
$id = $in['id'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND type = 'withdrawal'");
$stmt->execute([$id]);
$txn = $stmt->fetch();
if (!$txn) fail('Transaction not found.', 404);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
    $stmt->execute([$txn['amount'], $txn['user_id']]);

    $stmt = $pdo->prepare("UPDATE transactions SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$id]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Failed to reject.', 500);
}

respond(['success' => true]);
