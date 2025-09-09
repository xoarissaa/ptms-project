<?php
require __DIR__.'/../app/controllers/auth.php';
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';

if (current_user()) { header('Location: dashboard.php'); exit; }

$allowedDomain = env('ALLOWED_DOMAIN','festech.com');
$allowAuto     = strtolower(env('ALLOW_AUTO_PROVISION','true'))==='true';
$DEFAULT_PW    = env('DEFAULT_PASSWORD','12345678');

$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $email = strtolower(trim($_POST['email'] ?? ''));
  $pass  = $_POST['password'] ?? '';
  $remember = !empty($_POST['remember']);

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email.'; 
  } else {
    $domain = substr(strrchr($email,'@'),1) ?: '';
    $st = $pdo->prepare('SELECT id,name,email,password_hash,role,active FROM users WHERE email=? LIMIT 1');
    $st->execute([$email]);
    $u = $st->fetch();

    // If not admin, enforce company domain
    if ((!$u || $u['role']!=='ADMIN') && $domain !== $allowedDomain) {
      $error = 'Only @'.$allowedDomain.' emails can sign in.';
    } else {
      // Auto-provision (first login) — user must type the default password
      if (!$u && $allowAuto) {
        if ($pass !== $DEFAULT_PW) {
          $error = 'Use the company default password.';
        } else {
          $hash = password_hash($DEFAULT_PW, PASSWORD_DEFAULT);
          $ins = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,1)");
          $ins->execute([ucfirst(strtok($email,'@')), $email, $hash, 'MEMBER']);
          $st->execute([$email]); $u = $st->fetch();
        }
      }

      if ($u && (int)$u['active']===1 && password_verify($pass, $u['password_hash'])) {
        login_user($u, $remember);
        header('Location: dashboard.php'); exit;
      } else if (!$error) {
        $error = 'Invalid email or password.';
      }
    }
  }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8"><title>PTMS • Sign in</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
/* minimal pretty login (no navbar) — tweak as you like */
:root{--brand:#0e5ba3;--bg:#f7f8fb}
*{box-sizing:border-box} body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);font-family:Inter,system-ui,Segoe UI,Arial,sans-serif}
.wrap{width:100%;max-width:520px;padding:24px}
.card{background:#fff;border-radius:16px;padding:26px 24px;box-shadow:0 8px 24px rgba(0,0,0,.08)}
h1{margin:0 0 16px;font-weight:800;font-size:28px}
label{display:block;font-size:13px;margin:8px 0 6px;color:#374151}
input[type=email],input[type=password]{width:100%;padding:12px 14px;border:1.5px solid #d1d5db;border-radius:10px}
input:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(14,91,163,.12)}
.row{display:flex;justify-content:space-between;align-items:center;margin-top:8px;font-size:13px;color:#6b7280}
.btn{width:100%;margin-top:14px;padding:12px 16px;border:0;border-radius:12px;background:#111;color:#fff;font-weight:700;cursor:pointer}
.error{background:#ffebee;color:#b71c1c;border:1px solid #ffcdd2;padding:10px 12px;border-radius:10px;margin-bottom:12px}
.hint{margin-top:10px;font-size:12px;color:#6b7280;text-align:center}
</style>
</head>
<body>
  <div class="wrap">
    <h1>Welcome</h1>
    <div class="card">
      <?php if ($error): ?><div class="error"><?=htmlspecialchars($error)?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <label>Email Address</label>
        <input name="email" type="email" required autocomplete="off" autofocus>
        <label>Password</label>
        <input name="password" type="password" required autocomplete="new-password">
        <div class="row">
          <label><input type="checkbox" name="remember"> Remember me (30 days)</label>
          <a href="#" style="color:var(--brand);text-decoration:none" onclick="alert('Ask admin to reset.');return false;">Forgot password?</a>
        </div>
        <button class="btn" type="submit">Sign in</button>
      </form>
      <div class="hint">Use your <b>@<?=htmlspecialchars($allowedDomain)?></b> email and the company default password.</div>
    </div>
  </div>
</body>
</html>
