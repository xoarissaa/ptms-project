<?php
require __DIR__.'/../app/controllers/auth.php'; require_admin();
require __DIR__.'/../app/config/db.php';

$id = (int)($_GET['id'] ?? 0);
$active = (int)($_GET['active'] ?? 0);

if ($id > 0) {
    $st = $pdo->prepare("UPDATE users SET active=? WHERE id=?");
    $st->execute([$active, $id]);
}

header('Location: admin.php');
exit;
