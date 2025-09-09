<?php
require __DIR__.'/../app/controllers/auth.php'; 
require_admin();
$currentUser = $_SESSION['user'] ?? null;

require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';

$users = $pdo->query("SELECT id, name, email, role, active FROM users ORDER BY role DESC, name")->fetchAll();

// Handle user activation toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $uid = (int)$_POST['toggle_id'];
    $pdo->prepare("UPDATE users SET active = 1 - active WHERE id = ?")->execute([$uid]);
    header("Location: admin.php");
    exit;
}

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $userId = (int)$_POST['delete_user_id'];
    if ($userId !== $currentUser['id']) { // prevent admin from deleting themselves
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
    }
    header("Location: admin.php");
    exit;
}

// Handle new user creation
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = strtolower(trim($_POST['email']));
    $pass = $_POST['password'];
    $role = in_array($_POST['role'], ['ADMIN', 'MEMBER', 'STAFF']) ? $_POST['role'] : 'MEMBER';
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $st = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, active) VALUES (?, ?, ?, ?, 1)");
    $st->execute([$name, $email, $hash, $role]);
    $msg = '✅ User created successfully.';
    header("Location: admin.php");
    exit;
}

$active = 'admin';
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Panel • PTMS</title>
  <?php include __DIR__.'/partials/head_links.php'; ?>
</head>
<body>
<?php include __DIR__.'/partials/nav.php'; ?>

<div class="container" style="margin-top: 30px;">

  <!-- User Management -->
  <div class="card">
    <div class="card-content">
      <span class="card-title">User Management</span>
      <table class="striped">
        <thead>
          <tr>
            <th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
            <?= ($u['role'] === 'MEMBER' || $u['role'] === 'STAFF') ? 'STAFF' : $u['role'] ?>
            </td>

            <td><?= $u['active'] ? 'Active' : 'Inactive' ?></td>
            <td>
              <!-- Toggle Active/Inactive -->
              <form method="post" style="margin:0; display:inline">
                <input type="hidden" name="toggle_id" value="<?= $u['id'] ?>">
                <button class="btn <?= $u['active'] ? 'red' : 'green' ?>" type="submit">
                  <?= $u['active'] ? 'Deactivate' : 'Activate' ?>
                </button>
              </form>

              <!-- Delete User -->
              <?php if ($u['id'] !== $currentUser['id']): ?>
                <form method="post" action="admin.php" onsubmit="return confirm('Are you sure you want to delete this user?');" style="display:inline">
                  <input type="hidden" name="delete_user_id" value="<?= $u['id'] ?>">
                  <button type="submit" class="btn grey darken-2">DELETE</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add New User -->
  <div class="card" style="margin-top: 30px;">
    <div class="card-content">
      <span class="card-title">Add New User</span>
      <?php if ($msg): ?>
        <p style="color: green; font-weight: bold;"><?= $msg ?></p>
      <?php endif; ?>
      <form method="post">
        <input type="hidden" name="add_user" value="1">

        <div class="row">
          <div class="input-field col s12 m6">
            <input name="name" id="name" type="text" required>
            <label for="name">Full Name</label>
          </div>

          <div class="input-field col s12 m6">
            <input name="email" id="email" type="email" required>
            <label for="email">Email</label>
          </div>

          <div class="input-field col s12 m6">
            <input name="password" id="password" type="password" required>
            <label for="password">Temporary Password</label>
          </div>

          <div class="input-field col s12 m6">
            <select name="role" required>
            <option value="" disabled selected>Choose role</option>
            <option value="MEMBER">MEMBER</option>
            <option value="STAFF">STAFF</option>
            <option value="ADMIN">ADMIN</option>
            </select>

            <label for="role">Role</label>
          </div>
        </div>

        <button class="btn blue" type="submit"><i class="material-icons left">person_add</i>Add User</button>
      </form>
    </div>
  </div>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    M.FormSelect.init(document.querySelectorAll('select'));
  });
</script>

</body>
</html>
