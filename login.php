<?php
require_once 'config.php';
if (!empty($_SESSION['user'])) {
    redirect_to('dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $user = db_one("SELECT id, name, email, password, role, status, profile_image FROM users WHERE email = ? LIMIT 1", 's', array($email));
    if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = array('id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'], 'profile_image' => $user['profile_image']);
        redirect_to('dashboard.php');
    }
    $error = 'The email or password is incorrect, or the account is inactive.';
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | ProductDesk</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <div class="auth-card">
        <a class="brand-logo auth-logo" href="#"><span class="logo-mark">P</span><span>Product<span
                    class="logo-light">Desk</span></span></a>
        <div class="eyebrow">WELCOME BACK</div>
        <h1>Sign in to your workspace</h1>
        <p class="muted">Manage products, brands, categories and suppliers.</p>
        <?php if ($error !== ''): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
        <?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>
            <label>Email address<input type="email" name="email" placeholder="name@example.com" required
                    autocomplete="username"></label>
            <label>Password<input type="password" name="password" placeholder="Enter your password" required
                    autocomplete="current-password"></label>
            <button class="btn btn-primary btn-full" type="submit">Sign in <i class="fa-solid fa-arrow-right-to-bracket"
                    aria-hidden="true"></i></button>
        </form>
        <div class="auth-foot">First time setup? Import <strong>database.sql</strong>, then open
            <code>create_admin.php</code>.</div>
    </div>
</body>

</html>