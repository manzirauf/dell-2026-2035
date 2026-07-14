<?php
require '../config.php';

$user = requireLogin();
$in = jsonInput();
$amount = (float)($in['amount'] ?? 0);
$ref = trim($in['ref'] ?? '');

if ($amount <= 0) fail('Enter a valid amount.');
if (!$ref) fail('Enter your transaction reference code.');

$stmt = $pdo->prepare(
    "INSERT INTO transactions (id, user_id, type, amount, ref_code, status, note)
     VALUES (?,?,'deposit',?,?,'pending','Awaiting admin approval')"
);
$stmt->execute([genId('txn'), $user['id'], $amount, $ref]);

pushAdminNotif('💳', 'New Deposit Request',
    htmlspecialchars($user['name']) . " (" . htmlspecialchars($user['phone']) . ") requested a deposit. Ref: " . htmlspecialchars($ref));

respond(['success' => true, 'message' => 'Deposit submitted! Admin will approve shortly.']);
