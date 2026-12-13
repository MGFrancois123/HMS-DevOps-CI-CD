<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
putenv('HMS_DB_PATH=:memory:');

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

$failed = 0;
foreach ($cases as [$name, $passed]) {
    echo ($passed ? 'PASS' : 'FAIL') . " {$name}\n";
    $failed += $passed ? 0 : 1;
}
exit($failed === 0 ? 0 : 1);
