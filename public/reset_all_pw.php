<?php
// 1) Load config + DB first so $pdo exists
require __DIR__.'/../app/config/env.php';
require __DIR__.'/../app/config/db.php';      // creates $pdo
require __DIR__.'/../app/controllers/auth.php'; // uses $pdo
require_login();

// 2) Now load auth helpers and check admin
require __DIR__.'/../app/controllers/auth.php';
require_admin();  // <-- works now, because $pdo is set

// 3) Do the reset
$DEFAULT = env('DEFAULT_PASSWORD','12345678');
$hash = password_hash($DEFAULT, PASSWORD_DEFAULT);

// keep ADMIN as-is; reset all active non-admins
$pdo->prepare("UPDATE users
               SET password_hash=?, remember_token_hash=NULL, remember_expire=NULL
               WHERE role <> 'ADMIN' AND active=1")
    ->execute([$hash]);

echo "OK — all non-admin users now use the default password. Delete this file.";
