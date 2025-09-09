<?php
require __DIR__.'/../app/controllers/auth.php';
session_destroy();
header('Location: login.php');
require __DIR__.'/../app/controllers/auth.php'; logout_user();
