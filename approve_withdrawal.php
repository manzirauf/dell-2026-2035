<?php
require '../../config.php';

requireAdmin();
$in = jsonInput();
$id = $in['id'] ?? '';

$stmt = $pdo->prepare("UPDATE transactions SET status = 'approved' WHERE id = ? AND type = 'withdrawal'");
$stmt->execute([$id]);

respond(['success' => true]);
