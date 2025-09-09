<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$currentUser = $_SESSION['user'] ?? null;
$errors = [];

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  die('Invalid project ID.');
}

// Fetch the project
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
  die('Project not found.');
}

// Fetch user who last edited
$lastEditor = null;
if (!empty($project
['updated_by'])){
    $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
$stmt->execute([$project['updated_by']]);
$lastEditor = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name      = trim($_POST['name'] ?? '');
  $startDate = $_POST['start_date'] ?: null;
  $dueDate   = $_POST['due_date'] ?: null;
  $status    = strtoupper(str_replace('-', '_', $_POST['status'] ?? 'PLANNED'));
  $priority  = strtoupper($_POST['priority'] ?? 'MEDIUM');
  $notes     = $_POST['description'] ?? null;

  if ($name === '') {
    $errors[] = 'Project name is required.';
  }
  if (!$dueDate) {
    $errors[] = 'Due date is required.';
  }

  if (!$errors) {
    $stmt = $pdo->prepare("
      UPDATE projects SET
        name = ?, 
        start_date = ?, 
        due_date = ?, 
        status = ?, 
        priority = ?, 
        notes = ?, 
        updated_by = ?, 
        updated_at = NOW()
      WHERE id = ?
    ");
    $stmt->execute([
      $name,
      $startDate,
      $dueDate,
      $status,
      $priority,
      $notes,
      $currentUser['id'],
      $id
    ]);

    header('Location: projects_list.php?updated=1');
    exit;
  }
}

$val = fn($key, $default = '') => h($_POST[$key] ?? $project[$key] ?? $default);
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>PTMS • Edit Project</title>
  <?php include __DIR__.'/partials/head_links.php'; ?>
</head>
<body class="grey lighten-5">
  <?php include __DIR__.'/partials/nav.php'; ?>

  <div class="container" style="margin-top:24px">
    <div class="card">
      <div class="card-content">
        <span class="card-title">Edit Project</span>

        <?php if ($lastEditor): ?>
            <p style="margin-bottom:10px; font-size: 0.95rem; color: #555;">
                <i class="material-icons tiny" style="vertical-align: bottom;">edit</i>
                Last edited by <strong><?= h($lastEditor['name']) ?> (<?= h($lastEditor['role']) ?>) </strong>
                on <strong><?= date('Y-m-d H:i:s', strtotime($project['updated_at'])) ?></strong>
        </p>
    <?php endif; ?>

        <?php if ($errors): ?>
          <div class="card-panel red lighten-4" style="padding:10px">
            <ul style="margin:0">
              <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="">
          <div class="row">

            <!-- Project Name -->
            <div class="input-field col s12 m8">
              <input id="name" name="name" type="text" required value="<?= $val('name') ?>">
              <label for="name" class="active">Project name *</label>
            </div>

            <!-- Owner (read-only) -->
            <div class="input-field col s12 m6">
              <input type="text" value="<?= h($project['owner_id']) ?> (owner ID)" readonly>
              <label class="active">Owner</label>
            </div>

            <!-- Start Date -->
            <div class="input-field col s12 m6">
              <input id="start" name="start_date" type="date" value="<?= $val('start_date') ?>">
              <label for="start" class="active">Start date</label>
            </div>

            <!-- Due Date -->
            <div class="input-field col s12 m6">
              <input id="due" name="due_date" type="date" required value="<?= $val('due_date') ?>">
              <label for="due" class="active">Due date *</label>
            </div>

            <!-- Status -->
            <div class="input-field col s12 m6">
              <select name="status" id="status">
                <?php
                $curStatus = $val('status', 'PLANNED');
                $opts = ['Planned'=>'PLANNED','In-Progress'=>'IN_PROGRESS','Blocked'=>'BLOCKED','Done'=>'DONE'];
                foreach ($opts as $label => $valOpt): ?>
                  <option value="<?= $valOpt ?>" <?= ($curStatus === $valOpt ? 'selected' : '') ?>>
                    <?= $label ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <label>Status</label>
            </div>

            <!-- Priority -->
            <div class="input-field col s12 m6">
              <select name="priority" id="priority">
                <?php
                $curPrio = strtoupper($val('priority', 'MEDIUM'));
                foreach (['LOW', 'MEDIUM', 'HIGH'] as $p): ?>
                  <option value="<?= $p ?>" <?= ($curPrio === $p ? 'selected' : '') ?>>
                    <?= $p ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <label>Priority</label>
            </div>

            <!-- Description -->
            <div class="input-field col s12">
              <textarea id="desc" name="description" class="materialize-textarea" rows="6"><?= $val('notes') ?></textarea>
              <label for="desc" class="active">Long description / notes</label>
            </div>

          </div>

          <!-- Action Buttons -->
          <button class="btn waves-effect blue"><i class="material-icons left">save</i>Save Changes</button>
          <a class="btn-flat" href="projects_list.php">Cancel</a>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      M.FormSelect.init(document.querySelectorAll('select'));
      M.updateTextFields();
    });
  </script>
</body>
</html>
