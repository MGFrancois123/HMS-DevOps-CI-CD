<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command can only be run from the command line.\n");
    exit(1);
}
require_once __DIR__ . '/../config/database.php';

$username = trim((string) ($argv[1] ?? ''));
if ($username === '' || strlen($username) > 100) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <username>\n");
    exit(1);
}

if (function_exists('readline')) {
    $password = (string) readline('New password (minimum 12 characters): ');
    $confirmation = (string) readline('Confirm password: ');
} else {
    fwrite(STDERR, "Interactive password input requires PHP readline.\n");
    exit(1);
}
if (strlen($password) < 12 || !hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Password confirmation failed or password is too short.\n");
    exit(1);
}

$statement = hms_db()->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
$statement->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "HMS administrator created.\n");
