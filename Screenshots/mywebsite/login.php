<?php
require 'db.php';

if (!empty($_SESSION['admin_id'])) { header('Location: dashboard.php'); exit; }

$error = '';
$old_user = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_user = trim($_POST['username'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $error = 'Session has been expired,please try again.';
    } else {
        $p = $_POST['password'] ?? '';
        $st = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $st->execute([$old_user]);
        $admin = $st->fetch();
        if ($admin && password_verify($p, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username or password is incorrect.';
    }
}
$_SESSION['csrf'] = bin2hex(random_bytes(16));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<link rel="stylesheet" href="assets/login.css?v=3">
</head>
<body>
<main class="card">
    <div class="logo">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/><path d="M9 12l2 2 4-4"/></svg>
    </div>
    <h1>Welcome back</h1>
    <p class="sub">Sign in to your admin account</p>

    <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" id="form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <label for="username">Username</label>
        <div class="field">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4 0-8 2-8 5v3h16v-3c0-3-4-5-8-5z"/></svg>
            <input type="text" id="username" name="username" value="<?= e($old_user) ?>" placeholder="Enter username" required autofocus>
        </div>

        <label for="pw">Password</label>
        <div class="field">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 8h-1V6a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zM9 6a3 3 0 0 1 6 0v2H9V6z"/></svg>
            <input type="password" id="pw" name="password" placeholder="Enter password" required>
            <button type="button" class="eye" id="eye" aria-label="Show password">
                <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>

        <button type="submit" class="btn" id="btn">Login</button>
    </form>

    <p class="foot">Authorized access only</p>
</main>
<script>
var pw = document.getElementById('pw');
document.getElementById('eye').addEventListener('click', function () {
    pw.type = pw.type === 'password' ? 'text' : 'password';
    this.style.color = pw.type === 'text' ? '#0f766e' : '';
});
document.getElementById('form').addEventListener('submit', function () {
    var b = document.getElementById('btn');
    b.disabled = true; b.textContent = 'Signing in...';
});
</script>
</body>
</html>