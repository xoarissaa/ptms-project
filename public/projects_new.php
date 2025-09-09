<?php
require __DIR__ . '/../app/controllers/auth.php';
require_login();

require __DIR__ . '/../app/config/env.php';
require __DIR__ . '/../app/config/db.php';

// Escape helper
function h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Get current user
$currentUser = $_SESSION['user'] ?? null;
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name      = trim($_POST['name'] ?? '');
  $owner_id  = $currentUser['id'] ?? 0;
  $startDate = $_POST['start_date'] ?: null;
  $dueDate   = $_POST['due_date'] ?: null;
  $notes     = $_POST['description'] ?? null;

  // Explicit status mapping
  $statusMap = [
    'Planned'     => 'PLANNED',
    'In-Progress' => 'IN_PROGRESS',
    'Blocked'     => 'BLOCKED',
    'Done'        => 'DONE',
  ];
  $statusInput = $_POST['status'] ?? 'Planned';
  $status = $statusMap[$statusInput] ?? 'PLANNED';

  // Priority uppercase standard
  $priority = strtoupper($_POST['priority'] ?? 'MEDIUM');

  // Validation
  if ($name === '') {
    $errors[] = 'Project name is required.';
  }
  if (!$dueDate) {
    $errors[] = 'Due date is required.';
  }

  // Proceed with insert if no errors
  if (!$errors) {
    $stmt = $pdo->prepare("
      INSERT INTO projects 
        (name, owner_id, start_date, due_date, status, priority, notes, updated_by, updated_at) 
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
      $name,
      $owner_id,
      $startDate,
      $dueDate,
      $status,
      $priority,
      $notes,
      $owner_id  // Creator is also first updater
    ]);

    // Redirect after success
    header('Location: projects_list.php?created=1');
    exit;
  }
}

// Value getter for sticky form fields
$val = fn($key, $default = '') => h($_POST[$key] ?? $default);
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>PTMS • New Project</title>
  <?php include __DIR__.'/partials/head_links.php'; ?>
</head>
<body class="grey lighten-5">
  <?php include __DIR__.'/partials/nav.php'; ?>

  <div class="container" style="margin-top:24px">
    <div class="card">
      <div class="card-content">
        <span class="card-title">Create Project</span>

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
              <label for="name" class="<?= $val('name') ? 'active' : '' ?>">Project name *</label>
            </div>

            <!-- Owner (auto-assigned, read-only) -->
            <div class="input-field col s12 m6">
              <input type="text" value="<?= h($currentUser['name']) ?> (<?= h($currentUser['role']) ?>)" readonly>
              <label class="active">Owner (auto-assigned)</label>
            </div>

            <!-- Hidden owner_id field -->
            <input type="hidden" name="owner_id" value="<?= h($currentUser['id']) ?>">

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
                $curStatus = $_POST['status'] ?? 'Planned';
                $opts = ['Planned'=>'PLANNED','In-Progress'=>'IN_PROGRESS','Blocked'=>'BLOCKED','Done'=>'DONE'];
                foreach ($opts as $label => $valOpt): ?>
                  <option value="<?= $label ?>" <?= ($curStatus === $label ? 'selected' : '') ?>>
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
                $curPrio = strtoupper($_POST['priority'] ?? 'MEDIUM');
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
              <textarea id="desc" name="description" class="materialize-textarea" rows="6"><?= h($_POST['description'] ?? '') ?></textarea>
              <label for="desc" class="<?= !empty($_POST['description']) ? 'active' : '' ?>">Long description / notes</label>
            </div>

          </div>

          <!-- Action Buttons -->
          <button class="btn waves-effect blue"><i class="material-icons left">save</i>Save</button>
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
