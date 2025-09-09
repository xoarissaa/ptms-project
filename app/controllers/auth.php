<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function current_user(){ return $_SESSION['user'] ?? null; }

function login_user(array $u, bool $remember=false){
  $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
  if (!$remember) return;

  if (!isset($GLOBALS['pdo']) || !$GLOBALS['pdo'] instanceof PDO) return; // no DB yet
  global $pdo;

  $token = bin2hex(random_bytes(32));
  $hash  = hash('sha256', $token);
  $exp   = date('Y-m-d H:i:s', time() + 60*60*24*30);

  $pdo->prepare("UPDATE users SET remember_token_hash=?, remember_expire=? WHERE id=?")
      ->execute([$hash, $exp, $u['id']]);

  setcookie('ptms_remember', $u['id'].':'.$token, time()+60*60*24*30, '/', '', false, true);
}

function try_autologin(){
  if (!empty($_SESSION['user'])) return;
  if (empty($_COOKIE['ptms_remember'])) return;
  if (!isset($GLOBALS['pdo']) || !$GLOBALS['pdo'] instanceof PDO) return; // DB not loaded

  global $pdo;
  [$uid,$token] = array_pad(explode(':', $_COOKIE['ptms_remember'], 2), 2, null);
  if (!$uid || !$token){ setcookie('ptms_remember','',time()-3600,'/'); return; }

  $st = $pdo->prepare("SELECT id,name,email,role,remember_token_hash,remember_expire FROM users WHERE id=?");
  $st->execute([(int)$uid]);
  if ($u = $st->fetch()){
    if ($u['remember_expire'] && strtotime($u['remember_expire']) > time()){
      if (hash_equals($u['remember_token_hash'] ?? '', hash('sha256',$token))){
        $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
        return;
      }
    }
  }
  setcookie('ptms_remember','', time()-3600, '/');
}

function require_login(){
  try_autologin();
  if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
}

function require_admin(){
  require_login();
  if ((current_user()['role'] ?? '') !== 'ADMIN') { http_response_code(403); exit('Forbidden'); }
}

function logout_user(){
  if (isset($_SESSION['user']['id']) && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO){
    global $pdo;
    $pdo->prepare("UPDATE users SET remember_token_hash=NULL, remember_expire=NULL WHERE id=?")
        ->execute([$_SESSION['user']['id']]);
  }
  setcookie('ptms_remember','', time()-3600, '/');
  $_SESSION=[]; session_destroy();
  header('Location: login.php'); exit;
}
