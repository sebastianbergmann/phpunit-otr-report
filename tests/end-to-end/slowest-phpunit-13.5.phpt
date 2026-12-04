--TEST--
otr-report slowest lists the slowest tests of a run that was logged by PHPUnit 13.5
--FILE--
<?php declare(strict_types=1);
$_SERVER['argv'][] = 'slowest';
$_SERVER['argv'][] = '--limit';
$_SERVER['argv'][] = '3';
$_SERVER['argv'][] = __DIR__ . '/../fixture/status-0.6.0.xml';

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

print 'Exit code: ' . $exitCode . PHP_EOL;
--EXPECTF--
otr-report %s by Sebastian Bergmann.

 Time(s)  Test
 -------  ----
0.002255  PHPUnit\TestFixture\Basic\StatusTest::testFailure
0.002028  PHPUnit\TestFixture\Basic\StatusTest::testSuccess
0.001392  PHPUnit\TestFixture\Basic\StatusTest::testFailureWithMessage
Exit code: 0
