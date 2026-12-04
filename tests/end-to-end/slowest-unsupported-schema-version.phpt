--TEST--
otr-report slowest reports an error for a logfile that uses a version of the schema that is not supported
--FILE--
<?php declare(strict_types=1);
$_SERVER['argv'][] = 'slowest';
$_SERVER['argv'][] = __DIR__ . '/../fixture/unsupported-version.xml';

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

print 'Exit code: ' . $exitCode . PHP_EOL;
--EXPECTF--
otr-report %s by Sebastian Bergmann.

%sunsupported-version.xml uses version 9.9.9 of the schema for OTR XML logfiles written by PHPUnit, which is not supported (supported: 0.2.0, 0.6.0)
Exit code: 1
