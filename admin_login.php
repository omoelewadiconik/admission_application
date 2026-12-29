<?php
require_once __DIR__ . '/admin_lib.php';

if (currentAdmin()) {
    header('Location: admin_dashboard.php');
    exit;
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $loginError = 'Enter both your username and password.';
    } elseif (attemptAdminLogin($pdo, $username, $password)) {
        header('Location: admin_dashboard.php');
        exit;
    } else {
        $loginError = 'Those details were not accepted. Try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admissions sign in — Elewa University</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin_sections/admin.css">
</head>
<body>
  <div class="login-wrap">
    <form class="login" method="post" action="admin_login.php">
      <div class="brand">
        <span class="crest">EU</span>
        <div>
          <strong>Elewa University</strong>
          <small>Admissions office</small>
        </div>
      </div>
      <h1>Sign in</h1>
      <p>Staff accounts are stored in the database. Passwords are encrypted.</p>
      <?php if ($loginError): ?><div class="error"><?= h($loginError) ?></div><?php endif; ?>
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" autocomplete="username" required>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary" type="submit">Open dashboard</button>
    </form>
  </div>
</body>
</html>