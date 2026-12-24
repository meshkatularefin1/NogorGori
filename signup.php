<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_guest();

$role = $_GET['role'] ?? '';
$role = in_array($role, [ROLE_RESIDENT, ROLE_OFFICER], true) ? $role : '';

$old = [];
$errors = [];
$formError = '';

if ($role !== '' && is_post()) {
    $fields = ['full_name', 'email', 'password', 'confirm_password', 'district_id', 'ward_id'];
    $fields = array_merge($fields, $role === ROLE_RESIDENT ? ['nid'] : ['designation']);
    $input = [];
    foreach ($fields as $f) {
        $input[$f] = in_array($f, ['password', 'confirm_password'], true)
            ? (is_string($_POST[$f] ?? null) ? $_POST[$f] : '')
            : post_str($f);
    }
    $old = $input;
    unset($old['password'], $old['confirm_password']);

    if (!csrf_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } else {
        [$clean, $errors] = $role === ROLE_RESIDENT
            ? validate_resident_signup($input)
            : validate_officer_signup($input);

        if (!$errors) {
            try {
                $userId = $role === ROLE_RESIDENT
                    ? UserModel::createResident($clean)
                    : UserModel::createOfficer($clean);

                login_user(UserModel::findById($userId));
                flash('success', 'Welcome to NogorGori, ' . $clean['full_name'] . '! Your account has been created.');
                redirect(portal_path($role));
            } catch (OfficerVerificationException $ex) {
                $formError = $ex->getMessage();
            } catch (PDOException $ex) {
                // Unique constraint race (email / NID registered in parallel).
                if ($ex->getCode() === '23000') {
                    $formError = 'An account with this email or NID already exists.';
                } else {
                    throw $ex;
                }
            }
        } else {
            $formError = 'Please correct the highlighted fields.';
        }
    }
}

$districts = LocationModel::districts();
$wards = LocationModel::wardsForJs();

$pageTitle = 'Sign Up';
$activeNav = 'signup';
$bodyClass = 'page-auth';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/includes/layout/header.php';
?>
<div class="auth-shell">
<div class="container auth-split<?= $role !== '' ? ' auth-split-wide' : '' ?>">
    <?php require __DIR__ . '/includes/partials/auth-brand.php'; ?>

<?php if ($role === ''): ?>
    <div class="auth-card panel">
        <h1 class="auth-title">Create your account</h1>
        <p class="auth-sub">Choose the account that fits you. Residents can sign up straight away. Officer accounts are
            checked against the city authority’s roster first.</p>
        <div class="choice-list">
            <a class="choice" href="<?= e(url('signup.php?role=resident')) ?>">
                <span class="choice-icon"><?= icon('user') ?></span>
                <div>
                    <h2>Resident</h2>
                    <p>Report problems in your area and see what others have reported. You’ll need your NID, district and ward.</p>
                </div>
                <?= icon('arrow-right') ?>
            </a>
            <a class="choice" href="<?= e(url('signup.php?role=officer')) ?>">
                <span class="choice-icon"><?= icon('briefcase') ?></span>
                <div>
                    <h2>Ward officer</h2>
                    <p>For officers authorised by the city authority. You’ll need your official email, designation and assigned ward.</p>
                </div>
                <?= icon('arrow-right') ?>
            </a>
        </div>
        <p class="auth-switch">Already have an account? <a href="<?= e(url('signin.php')) ?>">Sign in</a></p>
    </div>

<?php else: ?>
    <div class="auth-card panel">
        <a class="back-link" href="<?= e(url('signup.php')) ?>"><?= icon('arrow-left', 'icon-sm') ?> Choose a different account type</a>
        <span class="label auth-role-label"><?= icon($role === ROLE_RESIDENT ? 'user' : 'briefcase', 'icon-sm') ?>
            <?= $role === ROLE_RESIDENT ? 'Resident account' : 'Ward officer account' ?></span>
        <h1 class="auth-title">Create your account</h1>
        <?php if ($role === ROLE_OFFICER): ?>
            <p class="auth-sub">Officer accounts are only created for officials on the city authority’s roster. Enter your
                official email, designation, district and assigned ward exactly as they were issued to you.</p>
            <p class="verify-note">If any detail doesn’t match the roster, sign-up is refused with the same message
                whatever the mismatch, so the roster’s contents stay private. Each roster entry can be claimed once.</p>
        <?php else: ?>
            <p class="auth-sub">Your district and ward are used as the default location when you report a problem.
                You can report problems in any ward.</p>
        <?php endif; ?>

        <?php if ($formError): ?>
            <div class="alert alert-error" role="alert"><?= icon('alert-circle', 'icon-sm alert-icon') ?><span><?= e($formError) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('signup.php?role=' . $role)) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <p class="hint form-note">All fields are required.</p>

            <fieldset class="form-section">
                <legend><?= $role === ROLE_RESIDENT ? 'About you' : 'Your official details' ?></legend>
                <div class="form-group">
                    <label for="full_name">Full name</label>
                    <div class="input-wrap">
                        <?= icon('user', 'field-icon') ?>
                        <input type="text" id="full_name" name="full_name" value="<?= old($old, 'full_name') ?>"
                               required minlength="3" maxlength="100" autocomplete="name"
                               class="<?= invalid_class($errors, 'full_name') ?>">
                    </div>
                    <?= field_error($errors, 'full_name') ?>
                </div>

                <?php if ($role === ROLE_RESIDENT): ?>
                    <div class="form-group">
                        <label for="nid">NID number</label>
                        <div class="input-wrap">
                            <?= icon('id-card', 'field-icon') ?>
                            <input type="text" id="nid" name="nid" value="<?= old($old, 'nid') ?>" inputmode="numeric" required
                                   pattern="\d{10}|\d{13}|\d{17}" maxlength="17" placeholder="10, 13 or 17 digits"
                                   aria-describedby="nid-hint"
                                   class="<?= invalid_class($errors, 'nid') ?>">
                        </div>
                        <p class="hint" id="nid-hint">Your NID must be unique: one account per national ID.</p>
                        <?= field_error($errors, 'nid') ?>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="designation">Designation</label>
                        <div class="input-wrap">
                            <?= icon('briefcase', 'field-icon') ?>
                            <input type="text" id="designation" name="designation" value="<?= old($old, 'designation') ?>"
                                   required minlength="2" maxlength="100" placeholder="e.g. Assistant Engineer"
                                   class="<?= invalid_class($errors, 'designation') ?>">
                        </div>
                        <?= field_error($errors, 'designation') ?>
                    </div>
                <?php endif; ?>
            </fieldset>

            <fieldset class="form-section">
                <legend>Sign-in details</legend>
                <div class="form-group">
                    <label for="email"><?= $role === ROLE_OFFICER ? 'Official email' : 'Email' ?></label>
                    <div class="input-wrap">
                        <?= icon('mail', 'field-icon') ?>
                        <input type="email" id="email" name="email" value="<?= old($old, 'email') ?>"
                               required maxlength="191" autocomplete="email" aria-describedby="email-hint"
                               class="<?= invalid_class($errors, 'email') ?>">
                    </div>
                    <p class="hint" id="email-hint">You’ll sign in with this. Each email can have one account.</p>
                    <?= field_error($errors, 'email') ?>
                </div>

                <div class="form-row two-col">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrap input-wrap">
                            <?= icon('lock', 'field-icon') ?>
                            <input type="password" id="password" name="password" required minlength="8" maxlength="72"
                                   autocomplete="new-password" data-password aria-describedby="password-hint"
                                   class="<?= invalid_class($errors, 'password') ?>">
                            <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                        </div>
                        <p class="hint" id="password-hint">At least 8 characters, with a letter and a number.</p>
                        <?= field_error($errors, 'password') ?>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm password</label>
                        <div class="password-wrap input-wrap">
                            <?= icon('lock', 'field-icon') ?>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   autocomplete="new-password" data-match="password"
                                   class="<?= invalid_class($errors, 'confirm_password') ?>">
                            <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                        </div>
                        <?= field_error($errors, 'confirm_password') ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend><?= $role === ROLE_OFFICER ? 'Assigned ward' : 'Where you live' ?></legend>
                <?php
                $wardLabelText = $role === ROLE_OFFICER ? 'Assigned ward' : 'Ward';
                $locationIcons = true;
                require __DIR__ . '/includes/partials/location-fields.php';
                ?>
            </fieldset>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="<?= e(url('signin.php')) ?>">Sign in</a></p>
    </div>
<?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
