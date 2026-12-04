--TEST--
otr-report results writes an HTML report with the receipt of a run that was logged by PHPUnit 13.5
--FILE--
<?php declare(strict_types=1);
$output = tempnam(sys_get_temp_dir(), 'otr-report-results-');

$_SERVER['argv'][] = 'results';
$_SERVER['argv'][] = __DIR__ . '/../fixture/status-0.6.0.xml';
$_SERVER['argv'][] = $output;

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

$html = (string) file_get_contents($output);

print 'Exit code: ' . $exitCode . PHP_EOL;
print 'Report contains the test class: ' . (str_contains($html, 'PHPUnit\TestFixture\Basic\StatusTest') ? 'yes' : 'no') . PHP_EOL;
print 'Report contains the status of the run: ' . (str_contains($html, '<span class="pill run-completed">completed</span> The test run completed') ? 'yes' : 'no') . PHP_EOL;
print 'Report contains the PHPUnit version: ' . (str_contains($html, '<tr><th>PHPUnit</th><td>13.5.1</td></tr>') ? 'yes' : 'no') . PHP_EOL;
print 'Report contains the random seed: ' . (str_contains($html, '<tr><th>Random seed</th><td>1796378070</td></tr>') ? 'yes' : 'no') . PHP_EOL;
print 'Report contains the issues triggered by the test runner: ' . (str_contains($html, '<div class="l">issues (test runner)</div>') ? 'yes' : 'no') . PHP_EOL;

unlink($output);
--EXPECTF--
otr-report %s by Sebastian Bergmann.

Wrote test results report to %s
Exit code: 0
Report contains the test class: yes
Report contains the status of the run: yes
Report contains the PHPUnit version: yes
Report contains the random seed: yes
Report contains the issues triggered by the test runner: yes
