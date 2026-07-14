<?php
// Set this up as a cPanel Cron Job to run every 10-15 minutes, e.g.:
//   */10 * * * * php /home/yourcpaneluser/public_html/dell-backend/run_auto_profits.php
// This replaces the browser-based setInterval, which only worked while a
// tab was open. Running it server-side means profits accrue reliably.

require __DIR__ . '/config.php';

$stmt = $pdo->query('SELECT * FROM shares');
$shares = $stmt->fetchAll();

$now = new DateTime();

foreach ($shares as $share) {
    $lastPaid = $share['last_paid'] ? new DateTime($share['last_paid']) : new DateTime($share['purchased_at']);
    $hoursSince = ($now->getTimestamp() - $lastPaid->getTimestamp()) / 3600;

    if ($hoursSince >= 24) {
        $profit = round($share['price'] * 0.10);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
            $stmt->execute([$profit, $share['user_id']]);

            $stmt = $pdo->prepare("UPDATE shares SET last_paid = NOW() WHERE id = ?");
            $stmt->execute([$share['id']]);

            $stmt = $pdo->prepare(
                "INSERT INTO transactions (id, user_id, type, amount, status, note)
                 VALUES (?,?,'profit',?,'completed',?)"
            );
            $stmt->execute([genId('txn'), $share['user_id'], $profit, "Auto daily profit from " . $share['name'] . " (10%)"]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

echo "Auto profits run complete: " . date('Y-m-d H:i:s') . "\n";
