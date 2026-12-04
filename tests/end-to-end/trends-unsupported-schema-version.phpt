--TEST--
otr-report trends reports an error for a logfile that uses a version of the schema that is not supported
--FILE--
<?php declare(strict_types=1);
$output = tempnam(sys_get_temp_dir(), 'otr-report-trends-');

$_SERVER['argv'][] = 'trends';
$_SERVER['argv'][] = __DIR__ . '/../fixture/runs-unsupported';
$_SERVER['argv'][] = $output;

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

print 'Exit code: ' . $exitCode . PHP_EOL;

unlink($output);
--EXPECTF--
otr-report %s by Sebastian Bergmann.

%srun.xml uses version 9.9.9 of the schema for OTR XML logfiles written by PHPUnit, which is not supported (supported: 0.2.0, 0.6.0)
Exit code: 1
