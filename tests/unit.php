<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_accounts.php';
putenv('HMS_DB_PATH=:memory:');
putenv('TURSO_URL');
putenv('TURSO_AUTH_TOKEN');

$cases = [
    ['positive integer accepted', hms_positive_int('12') === 12],
    ['zero rejected', hms_positive_int('0') === null],
    ['negative integer rejected', hms_positive_int('-2') === null],
    ['decimal rejected', hms_positive_int('2.5') === null],
    ['expired date detected', hms_is_expired('2000-01-01')],
    ['future date not expired', !hms_is_expired('2999-12-31')],
    ['missing date not expired', !hms_is_expired(null)],
];

$db = hms_db();
$cases[] = ['SQLite PDO driver selected', $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'];
$cases[] = ['all source categories imported', (int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 5];
$cases[] = ['all source medicines imported', (int) $db->query('SELECT COUNT(*) FROM medicines')->fetchColumn() === 5];
$cases[] = ['source pharmacy imported', (int) $db->query('SELECT COUNT(*) FROM pharmacies')->fetchColumn() === 1];
$cases[] = ['source administrator details imported', $db->query("SELECT full_name FROM admin_users WHERE username = 'admin'")->fetchColumn() === 'HMS Pharmacist'];
$cases[] = ['source restricted medicine flag imported', (int) $db->query("SELECT restricted FROM medicines WHERE name = 'Adrenaline 1mg/ml'")->fetchColumn() === 1];
$cases[] = ['source empty dispense history retained', (int) $db->query('SELECT COUNT(*) FROM dispenses')->fetchColumn() === 0];
$cases[] = ['source empty stock history retained', (int) $db->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn() === 0];
$db->exec("UPDATE admin_users SET role = 'pharmacist', status = 'disabled' WHERE username = 'admin'");
hms_save_admin_password($db, 'admin', 'UnitTest-Admin-Password-123');
$updatedAdmin = $db->query("SELECT full_name, role, status, password_hash FROM admin_users WHERE username = 'admin'")->fetch();
$cases[] = ['admin password reset preserves name and role and reactivates account', $updatedAdmin['full_name'] === 'HMS Pharmacist' && $updatedAdmin['role'] === 'pharmacist' && $updatedAdmin['status'] === 'active'];
$cases[] = ['admin password is stored as a verifiable hash', password_verify('UnitTest-Admin-Password-123', $updatedAdmin['password_hash'])];

if (extension_loaded('ffi') && is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/../config/turso_database.php';
    $tursoLocal = new HmsTursoDatabase('', '', new Libsql\Database(':memory:'));
    $migration = file_get_contents(__DIR__ . '/../database/migrations/001_initial_schema.sql');
    if ($migration === false) {
        throw new RuntimeException('Unable to read the SQLite migration for the Turso adapter test.');
    }
    $tursoLocal->executeBatch($migration);
    $cases[] = ['Turso adapter imports the complete SQLite seed data', (int) $tursoLocal->query('SELECT COUNT(*) FROM medicines')->fetchColumn() === 5];
    $tursoLocal->exec("UPDATE admin_users SET role = 'pharmacist', status = 'disabled' WHERE username = 'admin'");
    hms_save_admin_password($tursoLocal, 'admin', 'UnitTest-Admin-Password-123');
    $tursoAdmin = $tursoLocal->query("SELECT full_name, role, status, password_hash FROM admin_users WHERE username = 'admin'")->fetch();
    $cases[] = ['Turso reset preserves name and role and reactivates account', $tursoAdmin['full_name'] === 'HMS Pharmacist' && $tursoAdmin['role'] === 'pharmacist' && $tursoAdmin['status'] === 'active'];
    $cases[] = ['Turso password reset stores a verifiable hash', password_verify('UnitTest-Admin-Password-123', $tursoAdmin['password_hash'])];
    $insert = $tursoLocal->prepare('INSERT INTO categories (name) VALUES (?) RETURNING category_id');
    $insert->execute(['Adapter test']);
    $insertedId = $insert->fetchColumn();
    $select = $tursoLocal->prepare('SELECT name FROM categories WHERE category_id = :category_id');
    $select->execute(['category_id' => $insertedId]);
    $cases[] = ['Turso adapter binds parameters and fetches rows', $select->fetchColumn() === 'Adapter test'];
    $tursoLocal->beginTransaction();
    $tursoLocal->prepare('UPDATE medicines SET stock_quantity = ? WHERE medicine_id = ?')->execute([149, 1]);
    $tursoLocal->rollBack();
    $cases[] = ['Turso adapter transactions roll back', (int) $tursoLocal->query('SELECT stock_quantity FROM medicines WHERE medicine_id = 1')->fetchColumn() === 150];
}

$failed = 0;
foreach ($cases as [$name, $passed]) {
    echo ($passed ? 'PASS' : 'FAIL') . " {$name}\n";
    $failed += $passed ? 0 : 1;
}
exit($failed === 0 ? 0 : 1);
