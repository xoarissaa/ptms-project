<?php
require __DIR__.'/../app/controllers/auth.php'; require_login();
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST'){
  $name  = trim($_POST['name']);
  $email = strtolower(trim($_POST['email']));
  $pass  = $_POST['password'];
  $role  = $_POST['role']==='ADMIN'?'ADMIN':'MEMBER';
  $hash  = password_hash($pass, PASSWORD_DEFAULT);
  $st = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,1)");
  $st->execute([$name,$email,$hash,$role]);
  $msg = 'User created.';
}
?>
<form method="post">
  <p><?=$msg?></p>
  <input name="name" placeholder="Name" required>
  <input name="email" type="email" placeholder="email@festech.com" required>
  <input name="password" type="password" placeholder="Temp password" required>
  <select name="role"><option>MEMBER</option><option>ADMIN</option></select>
  <button>Create</button>
</form>
<?php
require __DIR__.'/../app/controllers/auth.php'; require_admin();
require __DIR__.'/../app/config/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST'){
  $name  = trim($_POST['name']);
  $email = strtolower(trim($_POST['email']));
  $pass  = $_POST['password'];
  $role  = $_POST['role']==='ADMIN'?'ADMIN':'MEMBER';
  $hash  = password_hash($pass, PASSWORD_DEFAULT);
  $st = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,1)");
  $st->execute([$name,$email,$hash,$role]);
  $msg = 'User created.';
}
?>
<form method="post">
  <p><?=$msg?></p>
  <input name="name" placeholder="Name" required>
  <input name="email" type="email" placeholder="email@festech.com" required>
  <input name="password" type="password" placeholder="Temp password" required>
  <select name="role"><option>MEMBER</option><option>ADMIN</option></select>
  <button>Create</button>
</form>
