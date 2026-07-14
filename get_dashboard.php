<?php
require '../config.php';

$user = requireLogin();

$out = [
    'user'         => publicUser($user),
    'depositCode'  => getSetting('deposit_code', 'DELL-2026'),
    'telegramLink' => getSetting('telegram_link', 'https://t.me/'),
];

if ($user['role'] === 'admin') {
    // ── Admin overview stats ──
    $out['adminStats'] = [
        'userCount'      => (int)$pdo->query("SELECT COUNT(*) c FROM users WHERE role != 'admin'")->fetch()['c'],
        'totalDeposited' => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE type='deposit' AND status='approved'")->fetch()['s'],
        'pendingWds'     => (int)$pdo->query("SELECT COUNT(*) c FROM transactions WHERE type='withdrawal' AND status='pending'")->fetch()['c'],
        'shareCount'     => (int)$pdo->query("SELECT COUNT(*) c FROM shares")->fetch()['c'],
    ];

    $stmt = $pdo->query(
        "SELECT t.*, u.name AS user_name FROM transactions t
         JOIN users u ON u.id = t.user_id
         ORDER BY t.created_at DESC LIMIT 30"
    );
    $out['recentTxns'] = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT id, name, phone, balance, invested, joined FROM users WHERE role != 'admin' ORDER BY joined DESC");
    $out['users'] = $stmt->fetchAll();

    $stmt = $pdo->query(
        "SELECT t.*, u.name AS user_name FROM transactions t
         JOIN users u ON u.id = t.user_id
         WHERE t.type = 'deposit' ORDER BY t.created_at DESC"
    );
    $out['deposits'] = $stmt->fetchAll();

    $stmt = $pdo->query(
        "SELECT t.*, u.name AS user_name, u.phone AS user_phone FROM transactions t
         JOIN users u ON u.id = t.user_id
         WHERE t.type = 'withdrawal' AND t.status = 'pending' ORDER BY t.created_at DESC"
    );
    $out['pendingWithdrawals'] = $stmt->fetchAll();

    $stmt = $pdo->query(
        "SELECT t.*, u.name AS user_name FROM transactions t
         JOIN users u ON u.id = t.user_id
         WHERE t.type = 'withdrawal' ORDER BY t.created_at DESC"
    );
    $out['allWithdrawals'] = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT * FROM admin_notifs ORDER BY created_at DESC LIMIT 50");
    $out['notifs'] = $stmt->fetchAll();
} else {
    // ── User's own shares ──
    $stmt = $pdo->prepare('SELECT * FROM shares WHERE user_id = ? ORDER BY purchased_at DESC');
    $stmt->execute([$user['id']]);
    $out['shares'] = $stmt->fetchAll();

    // ── User's transactions (all types) ──
    $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user['id']]);
    $out['transactions'] = $stmt->fetchAll();

    // ── Referral earnings history (where this user is the beneficiary) ──
    $stmt = $pdo->prepare(
        "SELECT t.*, u.name AS from_user_name FROM transactions t
         JOIN users u ON u.id = t.user_id
         WHERE t.beneficiary_id = ? AND t.type = 'referral'
         ORDER BY t.created_at DESC"
    );
    $stmt->execute([$user['id']]);
    $out['referrals'] = $stmt->fetchAll();
}

respond($out);
