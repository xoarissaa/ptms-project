<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/db.php';

$me = current_user();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $current = $_POST['current'] ?? '';
  $new     = $_POST['new'] ?? '';
  $confirm = $_POST['confirm'] ?? '';

  if (strlen($new) < 8)        $err = 'New password must be at least 8 characters.';
  elseif ($new !== $confirm)   $err = 'Passwords do not match.';
  else {
    $st = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
    $st->execute([$me['id']]); $row = $st->fetch();
    if (!$row || !password_verify($current, $row['password_hash'])) {
      $err = 'Current password is incorrect.';
    } else {
      $hash = password_hash($new, PASSWORD_DEFAULT);
      $up = $pdo->prepare("UPDATE users SET password_hash=?, pw_must_change=0, password_updated_at=NOW(), remember_token_hash=NULL, remember_expire=NULL WHERE id=?");
      $up->execute([$hash, $me['id']]);
      // kill remember cookies on other devices
      setcookie('ptms_remember','', time()-3600, '/');
      $msg = 'Password updated.';
    }
  }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>PTMS • Change Password</title>
<link rel="stylesheet" href="css/theme.css">
</head>
<body>
<?php $active=''; include __DIR__.'/partials/nav.php'; ?>
<div class="container" style="max-width:560px;margin-top:24px">
  <div class="card">
    <div class="card-content">
      <span class="card-title">Change Password</span>
      <?php if (isset($_GET['first'])): ?>
        <p class="grey-text">First login detected — please set a new password.</p>
      <?php endif; ?>
      <?php if ($err): ?><p style="color:#c62828"><?=htmlspecialchars($err)?></p><?php endif; ?>
      <?php if ($msg): ?><p style="color:#2e7d32"><?=htmlspecialchars($msg)?></p><?php endif; ?>

      <form method="post">
        <div class="input-field">
          <label class="active">Current password</label>
          <input name="current" type="password" required>
        </div>
        <div class="input-field">
          <label class="active">New password (min 8)</label>
          <input name="new" type="password" minlength="8" required>
        </div>
        <div class="input-field">
          <label class="active">Confirm new password</label>
          <input name="confirm" type="password" minlength="8" required>
        </div>
        <button class="btn brand">Update Password</button>
        <a class="btn-flat" href="dashboard.php">Cancel</a>
      </form>
    </div>
  </div>
</div>
</body>
</html>
