<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';
require_login();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$win = cfg_due_soon_days();

// KPI counts
$active  = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status IN ('PLANNED','IN_PROGRESS','BLOCKED')")->fetchColumn();
$dueSoon = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status IN ('PLANNED','IN_PROGRESS','BLOCKED') AND due_date IS NOT NULL AND DATEDIFF(due_date,CURDATE()) BETWEEN 0 AND {$win}")->fetchColumn();
$overdue = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status <> 'DONE' AND due_date IS NOT NULL AND DATEDIFF(due_date,CURDATE()) < 0")->fetchColumn();

// order (prefer sort_order if exists)
$hasSort = $pdo->query("SHOW COLUMNS FROM projects LIKE 'sort_order'")->rowCount() > 0;
$orderSql = $hasSort
  ? "FIELD(p.status,'PLANNED','IN_PROGRESS','BLOCKED','DONE'), p.sort_order ASC, p.due_date ASC"
  : "FIELD(p.status,'PLANNED','IN_PROGRESS','BLOCKED','DONE'), p.due_date ASC";

// pull all projects (for board)
$stmt = $pdo->query("
  SELECT p.*, u.name AS owner_name,
         DATEDIFF(p.due_date, CURDATE()) AS days_left
  FROM projects p
  JOIN users u ON u.id = p.owner_id
  ORDER BY $orderSql
");
$rows = $stmt->fetchAll();


$statuses = [
  'PLANNED'     => ['label'=>'To-do',       'class'=>'grey lighten-5'],
  'IN_PROGRESS' => ['label'=>'In Progress', 'class'=>'blue lighten-5'],
  'BLOCKED'     => ['label'=>'Blocked',     'class'=>'amber lighten-5'],
  'DONE'        => ['label'=>'Done',        'class'=>'green lighten-5'],
];
$by = ['PLANNED'=>[], 'IN_PROGRESS'=>[], 'BLOCKED'=>[], 'DONE'=>[]];
foreach ($rows as $r) { $by[$r['status']][] = $r; }
?>

<?php $active='dashboard'; include __DIR__.'/partials/nav.php';?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>PTMS • Dashboard</title>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/theme.css">
  <style>
    body{background:#f6f8fb}
    .card{border-radius:12px}
    .stat-card .card-content{display:flex;align-items:center;gap:16px}
    .stat-card i{font-size:34px;opacity:.9}
    .board{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:8px}
    .column{border-radius:12px;padding:0}
    .column-header{padding:12px 16px;display:flex;align-items:center;gap:8px}
    .kanban-list{min-height:120px;padding:8px 8px 16px}
    .project-card{border-radius:12px;margin:8px 0;padding:10px 12px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.06)}
    .name{font-weight:600}
    .meta{font-size:12px;color:#666}
    .chip{height:22px;line-height:22px}
    .chip.prio-HIGH{background:#ef5350;color:#fff}
    .chip.prio-MEDIUM{background:#90caf9}
    .chip.prio-LOW{background:#bdbdbd}
    .due-over{color:#c62828;font-weight:600}
    .due-week{color:#ef6c00}
    .due-soon{color:#1565c0}
  </style>
</head>
<body>

  <div class="container" style="margin-top:24px">
    <!-- KPI cards -->
    <div class="row">
      <div class="col s12 m4">
        <div class="card stat-card"><div class="card-content">
          <i class="material-icons blue-text">assignment</i>
          <div><div class="grey-text text-darken-1">Active</div>
            <div style="font-size:28px;font-weight:700;"><?=$active?></div></div>
        </div></div>
      </div>
      <div class="col s12 m4">
        <div class="card stat-card"><div class="card-content">
          <i class="material-icons amber-text">schedule</i>
          <div><div class="grey-text text-darken-1">Due Soon (≤<?=$win?>d)</div>
            <div style="font-size:28px;font-weight:700;"><?=$dueSoon?></div></div>
        </div></div>
      </div>
      <div class="col s12 m4">
        <div class="card stat-card"><div class="card-content">
          <i class="material-icons red-text">warning</i>
          <div><div class="grey-text text-darken-1">Overdue</div>
            <div style="font-size:28px;font-weight:700;"><?=$overdue?></div></div>
        </div></div>
      </div>
    </div>

    <!-- Kanban board -->
    <div class="board">
      <?php foreach ($statuses as $code => $info): ?>
        <div class="column <?=$info['class']?>" data-status="<?=$code?>">
          <div class="column-header">
            <span class="chip"><?=$info['label']?></span>
            <span class="grey-text count">(<?=count($by[$code])?>)</span>
          </div>
          <div class="kanban-list">
            <?php foreach ($by[$code] as $r):
              $dl = is_null($r['days_left']) ? null : (int)$r['days_left'];
              $dueClass = $dl===null ? '' : ($dl<0?'due-over':($dl<=7?'due-week':($dl<= $win?'due-soon':'')));
            ?>
              <a href="projects_edit.php?id=<?=$r['id']?>" class="project-card" data-id="<?=$r['id']?>" style="display:block; text-decoration:none; color:inherit;">
                <div class="name"><?=h($r['name'])?></div>
                <div class="meta">
                  Owner: <?=h($r['owner_name'])?> •
                  Due: <span class="<?=$dueClass?>"><?=h($r['due_date'] ?: '—')?></span> •
                  <span class="chip prio-<?=h($r['priority'])?>"><?=h($r['priority'])?></span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- drag & save -->
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
  <script>
  function collect(status){
    return Array.from(document.querySelectorAll('.column[data-status="'+status+'"] .project-card'))
                .map(e=>e.dataset.id);
  }
  function updateCounts(){
    document.querySelectorAll('.column').forEach(col=>{
      const n = col.querySelectorAll('.project-card').length;
      col.querySelector('.count').textContent = '('+n+')';
    });
  }
  function saveBoard(){
    const payload = {
      PLANNED: collect('PLANNED'),
      IN_PROGRESS: collect('IN_PROGRESS'),
      BLOCKED: collect('BLOCKED'),
      DONE: collect('DONE')
    };
    fetch('kanban_update.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    }).then(r=>r.json()).then(j=>{
      if(!j.ok) M.toast({html:'Save failed'});
      else { updateCounts(); M.toast({html:'Board saved'}); }
    }).catch(()=>M.toast({html:'Network error'}));
  }
  document.querySelectorAll('.kanban-list').forEach(list=>{
    new Sortable(list, { group:'board', animation:150, onEnd: saveBoard });
  });
  </script>
</body>
</html>
