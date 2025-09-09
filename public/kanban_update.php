<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/env.php'; 
require __DIR__.'/../app/config/db.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !is_array($input)) { echo json_encode(['ok'=>false,'err'=>'bad payload']); exit; }

$statuses = ['PLANNED','IN_PROGRESS','BLOCKED','DONE'];

try {
  $pdo->beginTransaction();
  $stmt = $pdo->prepare("UPDATE projects SET status=?, sort_order=? WHERE id=?");

  foreach ($statuses as $s) {
    if (!isset($input[$s]) || !is_array($input[$s])) continue;
    $pos = 1;
    foreach ($input[$s] as $id) {
      $id = (int)$id;
      if ($id<=0) continue;
      $stmt->execute([$s, $pos, $id]);
      $pos++;
    }
  }
  $pdo->commit();
  echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['ok'=>false,'err'=>$e->getMessage()]);
}
