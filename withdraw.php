<?php
require '../config.php';

$user = requireLogin();
$in = jsonInput();
$amount = (float)($in['amount'] ?? 0);
$phone = trim($in['phone'] ?? '');

if ($amount < 2500) fail('Minimum withdrawal is 2,500 RWF.');
if (!$phone) fail('Enter your phone number.');
if ((float)$user['balance'] < $amount) fail('Insufficient balance.');

$tax = round($amount * 0.05);
$net = $amount - $tax;

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
    $stmt->execute([$amount, $user['id']]);

    $stmt = $pdo->prepare(
        "INSERT INTO transactions (id, user_id, type, amount, tax, net, phone, status, note)
         VALUES (?,?,'withdrawal',?,?,?,?,'pending','Awaiting admin approval')"
    );
    $stmt->execute([genId('txn'), $user['id'], $amount, $tax, $net, $phone]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Withdrawal failed. Try again.', 500);
}

pushAdminNotif('💸', 'New Withdrawal Request',
    htmlspecialchars($user['name']) . " (" . htmlspecialchars($user['phone']) . ") requested withdrawal (net after tax). Send to: " . htmlspecialchars($phone));

respond(['success' => true, 'net' => $net, 'message' => "Withdrawal submitted. Status: PENDING."]);
