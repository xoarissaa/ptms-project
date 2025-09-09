<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$daysWindow = cfg_due_soon_days();

$q = trim($_GET['q'] ?? '');
$st = strtoupper(str_replace('-', '_', $_GET['status'] ?? ''));
$showDone = isset($_GET['show_done']) && $_GET['show_done']=='1';

$hasSort = $pdo->query("SHOW COLUMNS FROM projects LIKE 'sort_order'")->rowCount() > 0;
$orderSql = $hasSort
  ? "FIELD(p.status,'PLANNED','IN_PROGRESS','BLOCKED','DONE'), p.sort_order ASC, p.due_date ASC"
  : "p.due_date ASC";

$where = []; $params = [];
if ($q !== '') { $where[] = "p.name LIKE ?"; $params[] = "%$q%"; }
if ($st !== '' && in_array($st,['PLANNED','IN_PROGRESS','BLOCKED','DONE'])) {
  $where[] = "p.status = ?"; $params[] = $st;
}
if (!$showDone) { $where[] = "p.status <> 'DONE'"; }

$sql = "
  SELECT p.*, u.name AS owner_name,
         DATEDIFF(p.due_date, CURDATE()) AS days_left
  FROM projects p
  JOIN users u ON u.id = p.owner_id
";
if ($where) $sql .= " WHERE ".implode(" AND ", $where);
$sql .= " ORDER BY $orderSql";

$stt = $pdo->prepare($sql);
$stt->execute($params);
$rows = $stt->fetchAll();

$label = ['PLANNED'=>'Planned','IN_PROGRESS'=>'In Progress','BLOCKED'=>'Blocked','DONE'=>'Done'];
?>

<?php $active='projects_list'; include __DIR__.'/partials/nav.php'; ?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>PTMS • Projects</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/theme.css">
<style>
  body { background: #f6f8fb; }
  table { border-collapse: collapse; }
  td, th { border: 1px solid #ccc; padding: 8px; }
  .row-overdue { background: #ffe5e5; }
  .row-week { background: #fff4d6; }
  .row-window { background: #f3f9ff; }
  .chip { height: 22px; line-height: 22px; }
  .chip.st-planned { background: #9e9e9e; color: #fff; }
  .chip.st-inprog { background: #42a5f5; color: #fff; }
  .chip.st-blocked { background: #ffb300; }
  .chip.st-done { background: #66bb6a; color: #fff; }
  .chip.prio-HIGH { background: #ef5350; color: #fff; }
  .chip.prio-MEDIUM { background: #90caf9; }
  .chip.prio-LOW { background: #bdbdbd; }
</style>
</head>
<body>

<div class="container" style="margin-top:24px">
  <form class="row" method="get" action="">
    <div class="input-field col s12 m5">
      <input name="q" id="q" value="<?=h($q)?>" placeholder="Search name">
      <label for="q" class="active">Search</label>
    </div>
    <div class="input-field col s12 m3">
      <select name="status">
        <option value="" <?=$st===''?'selected':''?>>All statuses</option>
        <option value="Planned" <?=$st==='PLANNED'?'selected':''?>>Planned</option>
        <option value="In-Progress" <?=$st==='IN_PROGRESS'?'selected':''?>>In-Progress</option>
        <option value="Blocked" <?=$st==='BLOCKED'?'selected':''?>>Blocked</option>
        <option value="Done" <?=$st==='DONE'?'selected':''?>>Done</option>
      </select>
      <label>Status</label>
    </div>
    <div class="input-field col s12 m2" style="padding-top:18px">
      <label>
        <input type="checkbox" name="show_done" value="1" <?= $showDone?'checked':''?>>
        <span>Show Done</span>
      </label>
    </div>
    <div class="input-field col s12 m2" style="padding-top:12px">
      <button class="btn waves-effect">Filter</button>
    </div>
  </form>

  <div class="card">
    <div class="card-content" style="padding:0">
      <table class="striped highlight">
        <thead>
          <tr>
            <th>Name</th><th>Owner</th><th>Status</th><th>Priority</th><th>Due</th><th>Days Left</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $dl = is_null($r['days_left']) ? null : (int)$r['days_left'];
          $cls = '';
          if ($dl !== null) {
            if ($dl < 0 && $r['status'] !== 'DONE') $cls = 'row-overdue';
            elseif ($dl <= 7) $cls = 'row-week';
            elseif ($dl <= $daysWindow) $cls = 'row-window';
          }
          $stClass = [
            'PLANNED'=>'st-planned','IN_PROGRESS'=>'st-inprog',
            'BLOCKED'=>'st-blocked','DONE'=>'st-done'
          ][$r['status']] ?? 'st-planned';
        ?>
          <tr class="<?=$cls?>">
            <td>
              <a href="projects_edit.php?id=<?=$r['id']?>" style="text-decoration:none;color:#1565c0;font-weight:500">
                <?=h($r['name'])?>
              </a>
            </td>
            <td><?=h($r['owner_name'])?></td>
            <td><span class="chip <?=$stClass?>"><?=h($label[$r['status']] ?? $r['status'])?></span></td>
            <td><span class="chip prio-<?=h($r['priority'])?>"><?=h($r['priority'])?></span></td>
            <td><?=h($r['due_date'])?></td>
            <td><?=($dl===null?'-':$dl)?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <p><small>Color key: Overdue (red) · ≤7 days (amber) · ≤<?= (int)$daysWindow ?> days (blue)</small></p>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
<script>document.addEventListener('DOMContentLoaded',()=>{M.FormSelect.init(document.querySelectorAll('select'));});</script>
</body>
</html>
