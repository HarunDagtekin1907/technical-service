<?php
require 'includes/init.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim($_POST['username'] ?? '');
    $u = login($username, $_POST['password'] ?? '');

    if ($u) {
        flash('Welcome, ' . $u['name'] . '!');
        redirect('index.php');
    }
    $error = 'Wrong username or password.';
}

$title = 'Login';
$user = null;
require 'includes/header.php';
?>

<div class="card login-box">
    <div class="login-head">
        <img src="assets/logo.svg" alt="" width="52" height="52">
        <h1>Welcome back</h1>
        <p class="muted">Sign in to manage service records.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Username
            <input name="username" value="<?= e($username) ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-full">Login</button>
    </form>

    <p class="login-note">Customer? <a href="track.php">Track your car here</a> with your tracking code.</p>

    <details class="demo">
        <summary>Test accounts</summary>
        <table class="table">
            <tr><td>Admin</td><td>admin / admin123</td></tr>
            <tr><td>Technician</td><td>technician / 1234</td></tr>
            <tr><td>Technician 2</td><td>technician2 / 1234</td></tr>
            <tr><td>Service Staff</td><td>staff / 1234</td></tr>
        </table>
    </details>
</div>

<?php require 'includes/footer.php'; ?>
