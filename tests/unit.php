<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$cases = [
    ['positive integer accepted', hms_positive_int('12') === 12],
    ['zero rejected', hms_positive_int('0') === null],
    ['negative integer rejected', hms_positive_int('-2') === null],
    ['decimal rejected', hms_positive_int('2.5') === null],
    ['expired date detected', hms_is_expired('2000-01-01')],
    ['future date not expired', !hms_is_expired('2999-12-31')],
    ['missing date not expired', !hms_is_expired(null)],
];

$failed = 0;
foreach ($cases as [$name, $passed]) {
    echo ($passed ? 'PASS' : 'FAIL') . " {$name}\n";
    $failed += $passed ? 0 : 1;
}
exit($failed === 0 ? 0 : 1);
