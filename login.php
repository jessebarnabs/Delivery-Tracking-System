<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect(current_user()['role'] === 'dispatcher' ? 'dashboard.php' : 'rider.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(post('email'));
    $password = post('password');

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        login_user($user);
        redirect($user['role'] === 'dispatcher' ? 'dashboard.php' : 'rider.php');
    }
    $error = 'Email or password is not correct.';
}

$pageTitle = 'Staff login';
$active = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
    <div class="auth-main">
        <div class="auth-card">
            <h1>Staff sign in</h1>
            <p class="muted small">Dispatchers and riders sign in here. Customers use the tracking page.</p>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="login.php" style="margin-top:20px">
                <?= csrf_field() ?>
                <div class="field">
                    <label class="label" for="email">Email address</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" required>
                </div>
                <div class="field">
                    <label class="label" for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" required>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Sign in</button>
            </form>
            <div class="demo-box">
                <strong>Demo accounts</strong><br>
                Dispatcher: <code>dispatcher@trackit.test</code><br>
                Rider: <code>brian@trackit.test</code><br>
                Password: <code>Passw0rd!</code>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
