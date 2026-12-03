<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['hms_admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        $statement = hms_db()->prepare(
            "SELECT admin_id, username, password_hash FROM admin_users WHERE username = :username AND status = 'active' LIMIT 1"
        );
        $statement->execute(['username' => $username]);
        $admin = $statement->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['hms_admin_id'] = (int) $admin['admin_id'];
            $_SESSION['hms_admin_name'] = $admin['username'];
            header('Location: index.php');
            exit;
        }
        $error = 'The username or password was not accepted.';
    } catch (PDOException $exception) {
        error_log('[HMS login] ' . $exception->getMessage());
        $error = 'HMS database is not ready. Follow the setup steps in HMS/README.md.';
    }
}

$pageTitle = 'Sign in';
$loginPage = true;
require __DIR__ . '/includes/header.php';
?>
<section class="auth-card" aria-labelledby="login-title">
    <div class="auth-brand" aria-label="Hospital Management System Pharmacy">
        <div class="auth-brand-mark">H</div>
        <div class="auth-brand-name">HOSPITAL<br>MANAGEMENT SYSTEM</div>
        <div class="auth-brand-subtitle">PHARMACY</div>
    </div>
    <h1 id="login-title">Welcome back</h1>
    <p class="auth-subtitle">Sign in to continue</p>
    <?php if ($error !== ''): ?><div class="notice notice-error"><?= hms_escape($error) ?></div><?php endif; ?>
    <form method="post" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>">
        <label class="auth-field">
            <span class="field-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0h14Z"/></svg>
            </span>
            <span class="visually-hidden">Username</span>
            <input name="username" placeholder="Username" autocomplete="username" required>
        </label>
        <label class="auth-field">
            <span class="field-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 10V7a5 5 0 0 1 10 0v3h2v11H5V10h2Zm2 0h6V7a3 3 0 0 0-6 0v3Z"/></svg>
            </span>
            <span class="visually-hidden">Password</span>
            <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>
        </label>
        <button class="auth-submit" type="submit">➜ LOGIN</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
