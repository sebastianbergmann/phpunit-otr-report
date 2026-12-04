--TEST--
otr-report slowest says why there are no tests when the run was not started
--FILE--
<?php declare(strict_types=1);
$_SERVER['argv'][] = 'slowest';
$_SERVER['argv'][] = __DIR__ . '/../fixture/not-started.xml';

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

print 'Exit code: ' . $exitCode . PHP_EOL;
--EXPECTF--
otr-report %s by Sebastian Bergmann.

Warning: The test run was not started: Cannot open bootstrap script "does-not-exist.php"

No tests found in %snot-started.xml
Exit code: 1
