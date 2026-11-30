<?php
require_once 'config.php';

$existing = db_count("SELECT COUNT(*) AS total FROM users");
$message = '';
$error = '';

if ($existing > 0) {
    $message = 'An account already exists. For security, initial administrator setup is now disabled.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $image_upload = profile_image_upload();
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter a name, valid email and password with at least 8 characters.';
    } elseif ($image_upload['error'] !== '') {
        $error = $image_upload['error'];
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (db_exec("INSERT INTO users(name,email,password,profile_image,role,status) VALUES(?,?,?,?, 'admin','active')", 'ssss', array($name, $email, $hash, $image_upload['path']))) {
            $message = 'Administrator created successfully. Delete create_admin.php now, then sign in.';
        } else {
            if ($image_upload['uploaded']) {
                profile_image_delete($image_upload['path']);
            }
            $error = 'Could not create the administrator. The email may already exist.';
        }
    }
}

?>

<!-- Html Section -->
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Initial administrator setup</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <div class="auth-card">
        <a class="brand-logo auth-logo" href="login.php">
            <span class="logo-mark">P</span>
            <span>Product
                <span class="logo-light">Desk</span>
            </span>
        </a>

        <h1>Create administrator</h1>
        <p class="muted">Create the first account for this application.</p>

        <?php if ($message !== ''): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($existing === 0 && strpos($message, 'created successfully') === false): ?>

            <form method="post" class="form-stack" enctype="multipart/form-data"><?= csrf_field() ?>
                <label>Full name<input name="name" required></label>
                <label>Email<input type="email" name="email" required></label>
                <label>Password<input type="password" name="password" minlength="8" required></label>
                <label>Profile image (optional)<input type="file" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
                <button class="btn btn-primary btn-full">Create administrator</button>
            </form>

        <?php endif; ?>
        <p class="auth-foot">
            <a href="login.php">Go to sign in</a>
        </p>
    </div>
</body>

</html>