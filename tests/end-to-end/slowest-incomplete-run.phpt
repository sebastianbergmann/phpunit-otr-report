--TEST--
otr-report slowest warns when the run did not complete
--FILE--
<?php declare(strict_types=1);
$_SERVER['argv'][] = 'slowest';
$_SERVER['argv'][] = __DIR__ . '/../fixture/receipt.xml';

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

print 'Exit code: ' . $exitCode . PHP_EOL;
--EXPECTF--
otr-report %s by Sebastian Bergmann.

Warning: The test run was stopped by --stop-on-failure

 Time(s)  Test
 -------  ----
0.250000  Vendor\ExampleTest::testOne
Exit code: 0
