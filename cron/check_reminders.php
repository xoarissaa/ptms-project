<?php
require __DIR__.'/../app/config/db.php';
require __DIR__.'/../app/config/env.php';

$days = cfg_due_soon_days();

// Due soon (0..$days)
$st = $pdo->prepare("
  SELECT p.id, p.name, p.due_date,
         DATEDIFF(p.due_date, CURDATE()) AS days_left
  FROM projects p
  WHERE p.status IN ('PLANNED','IN_PROGRESS','BLOCKED')
    AND p.due_date IS NOT NULL
    AND DATEDIFF(p.due_date, CURDATE()) BETWEEN 0 AND :days
  ORDER BY p.due_date ASC
");
$st->execute([':days' => $days]);
$dueSoon = $st->fetchAll();

// Overdue (<0)
$overdue = $pdo->query("
  SELECT p.id, p.name, p.due_date,
         DATEDIFF(p.due_date, CURDATE()) AS days_left
  FROM projects p
  WHERE p.status <> 'DONE'
    AND p.due_date IS NOT NULL
    AND DATEDIFF(p.due_date, CURDATE()) < 0
  ORDER BY p.due_date ASC
")->fetchAll();

echo "[Reminder check] ".count($dueSoon)." due within {$days} days; ".count($overdue)." overdue.\n";
// Next: write in-app notifications or email if you decide to enable SMTP.
