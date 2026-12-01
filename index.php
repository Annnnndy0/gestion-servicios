<?php
require __DIR__ . '/app/bootstrap.php';
header('Location: ' . (Auth::user() ? 'dashboard.php' : 'login.php'));
exit;
