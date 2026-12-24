<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_guest();

$email = '';
$error = '';

if (is_post()) {
    $email = post_str('email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        // The role is detected from the account itself – no role picker needed.
        $user = attempt_login($email, $password);
        if ($user === null) {
            $error = 'Incorrect email or password.';
        } elseif (($blocked = account_block_message($user)) !== null) {
            $error = $blocked;
        } else {
            login_user($user);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(portal_path($user['role']));
        }
    }
}

$pageTitle = 'Sign In';
$activeNav = 'signin';
$bodyClass = 'page-auth';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/includes/layout/header.php';
?>
<div class="auth-shell">
<div class="container auth-split">
    <?php require __DIR__ . '/includes/partials/auth-brand.php'; ?>

    <div class="auth-card panel">
        <span class="label auth-role-label"><?= icon('user', 'icon-sm') ?> Residents and ward officers</span>
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-sub">Residents and ward officers use the same sign-in. We recognise your account type from your email.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= icon('alert-circle', 'icon-sm alert-icon') ?><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('signin.php')) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <div class="input-wrap">
                    <?= icon('mail', 'field-icon') ?>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus
                           placeholder="you@example.com">
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrap input-wrap">
                    <?= icon('lock', 'field-icon') ?>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign in</button>
        </form>
        <p class="auth-switch">New to NogorGori? <a href="<?= e(url('signup.php')) ?>">Create an account</a></p>
    </div>
</div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
