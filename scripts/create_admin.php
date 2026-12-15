<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command can only be run from the command line.\n");
    exit(1);
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_accounts.php';

$arguments = array_slice($argv, 1);
$targetTurso = in_array('--turso', $arguments, true);
$usernames = array_values(array_filter($arguments, static fn (string $argument): bool => $argument !== '--turso'));
$username = trim((string) ($usernames[0] ?? ''));
if (count($usernames) !== 1 || $username === '' || strlen($username) > 100) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <username> [--turso]\n");
    exit(1);
}

$tursoUrl = getenv('TURSO_URL') ?: '';
$tursoAuthToken = getenv('TURSO_AUTH_TOKEN') ?: '';
$hasTursoConfig = getenv('TURSO_URL') !== false || getenv('TURSO_AUTH_TOKEN') !== false;
if ($targetTurso && ($tursoUrl === '' || $tursoAuthToken === '')) {
    fwrite(STDERR, "Turso reset requires both TURSO_URL and TURSO_AUTH_TOKEN in this process.\n");
    exit(1);
}
if (!$targetTurso && $hasTursoConfig) {
    fwrite(STDERR, "Turso variables are set. Add --turso to confirm you intend to change the remote account.\n");
    exit(1);
}

$db = hms_db();
if ($targetTurso && !($db instanceof HmsTursoDatabase)) {
    fwrite(STDERR, "The configured database is not Turso; refusing to reset the production account.\n");
    exit(1);
}
if ($targetTurso && function_exists('stream_isatty') && stream_isatty(STDIN)) {
    fwrite(STDERR, "For hidden password entry, use scripts/reset_production_admin.ps1.\n");
    exit(1);
}

if ($targetTurso) {
    $passwordLine = fgets(STDIN);
    $confirmationLine = fgets(STDIN);
    if ($passwordLine === false || $confirmationLine === false) {
        fwrite(STDERR, "Password input is incomplete.\n");
        exit(1);
    }
    $password = rtrim($passwordLine, "\r\n");
    $confirmation = rtrim($confirmationLine, "\r\n");
    $inputsMatch = hash_equals($password, $confirmation);
    fwrite(
        STDERR,
        sprintf(
            "Turso password input diagnostics: password_bytes=%d, confirmation_bytes=%d, match=%s\n",
            strlen($password),
            strlen($confirmation),
            $inputsMatch ? 'yes' : 'no'
        )
    );
} elseif (function_exists('readline')) {
    $password = (string) readline('New password (minimum 12 characters): ');
    $confirmation = (string) readline('Confirm password: ');
} else {
    fwrite(STDERR, "Interactive password input requires PHP readline.\n");
    exit(1);
}
$passwordIsLongEnough = strlen($password) >= 12;
$inputsMatch = hash_equals($password, $confirmation);
if (!$passwordIsLongEnough || !$inputsMatch) {
    fwrite(STDERR, "Password confirmation failed or password is too short.\n");
    exit(1);
}

hms_save_admin_password($db, $username, $password);
fwrite(STDOUT, $targetTurso
    ? "Turso administrator created or password reset.\n"
    : "HMS administrator created or password reset.\n");
