--TEST--
otr-report results warns when the run did not complete
--FILE--
<?php declare(strict_types=1);
$output = tempnam(sys_get_temp_dir(), 'otr-report-results-');

$_SERVER['argv'][] = 'results';
$_SERVER['argv'][] = __DIR__ . '/../fixture/receipt.xml';
$_SERVER['argv'][] = $output;

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

$html = (string) file_get_contents($output);

print 'Exit code: ' . $exitCode . PHP_EOL;
print 'Report says how the run ended: ' . (str_contains($html, '<span class="pill run-incomplete">stopped</span> The test run was stopped by --stop-on-failure') ? 'yes' : 'no') . PHP_EOL;

unlink($output);
--EXPECTF--
otr-report %s by Sebastian Bergmann.

Warning: The test run was stopped by --stop-on-failure

Wrote test results report to %s
Exit code: 0
Report says how the run ended: yes
