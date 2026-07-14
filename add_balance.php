<?php
require '../../config.php';

requireAdmin();
$in = jsonInput();
$phone = trim($in['phone'] ?? '');
$amount = (float)($in['amount'] ?? 0);

if (!$phone || $amount <= 0) fail('Enter valid phone and amount.');

$stmt = $pdo->prepare('SELECT * FROM users WHERE phone = ?');
$stmt->execute([$phone]);
$target = $stmt->fetch();
if (!$target) fail('User not found.', 404);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
    $stmt->execute([$amount, $target['id']]);

    $stmt = $pdo->prepare(
        "INSERT INTO transactions (id, user_id, type, amount, ref_code, status, note)
         VALUES (?,?,'deposit',?,'ADMIN','approved','Admin manual deposit')"
    );
    $stmt->execute([genId('txn'), $target['id'], $amount]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Failed to add balance.', 500);
}

respond(['success' => true, 'name' => $target['name']]);
