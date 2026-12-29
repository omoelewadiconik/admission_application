<?php
require_once __DIR__ . '/admin_lib.php';
logoutAdmin();
header('Location: admin_login.php');
exit;