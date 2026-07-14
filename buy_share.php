<?php
require '../config.php';

$user = requireLogin();
$in = jsonInput();
$price = (float)($in['price'] ?? 0);
$name = trim($in['name'] ?? '');

if ($price <= 0 || !$name) fail('Invalid share selection.');
if ((float)$user['balance'] < $price) {
    fail("Insufficient balance. You need more than your current balance to buy this share.");
}

$dailyGain = $price * 0.1;

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'UPDATE users SET balance = balance - ?, invested = invested + ?, daily_earnings = daily_earnings + ? WHERE id = ?'
    );
    $stmt->execute([$price, $price, $dailyGain, $user['id']]);

    $shareId = genId('sh');
    $stmt = $pdo->prepare('INSERT INTO shares (id, user_id, name, price) VALUES (?,?,?,?)');
    $stmt->execute([$shareId, $user['id'], $name, $price]);

    $stmt = $pdo->prepare(
        "INSERT INTO transactions (id, user_id, type, amount, status, note)
         VALUES (?,?,'share',?,'completed',?)"
    );
    $stmt->execute([genId('txn'), $user['id'], $price, "Purchased $name"]);

    // Referral bonus
    if ($user['referred_by']) {
        $bonus = round($price * 0.25);
        $stmt = $pdo->prepare('UPDATE users SET balance = balance + ?, referral_earnings = referral_earnings + ? WHERE id = ?');
        $stmt->execute([$bonus, $bonus, $user['referred_by']]);

        $stmt = $pdo->prepare(
            "INSERT INTO transactions (id, user_id, type, amount, original_amount, beneficiary_id, status, note)
             VALUES (?,?,'referral',?,?,?,'completed',?)"
        );
        $stmt->execute([genId('txn'), $user['id'], $bonus, $price, $user['referred_by'], "Referral bonus from " . $user['name']]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fail('Purchase failed. Try again.', 500);
}

respond(['success' => true, 'message' => "$name purchased! You now earn extra daily."]);
