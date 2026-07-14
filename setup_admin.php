<?php
// Run this ONCE in your browser (e.g. https://yoursite.com/setup_admin.php)
// after importing schema.sql. It sets a proper bcrypt hash for the admin
// account. DELETE THIS FILE from your server immediately afterward.

require 'config.php';

$newPassword = 'admin123'; // change this to whatever you want the admin password to be

$hash = password_hash($newPassword, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = 'admin001'");
$stmt->execute([$hash]);

echo "Admin password set successfully. DELETE this file (setup_admin.php) now.";
