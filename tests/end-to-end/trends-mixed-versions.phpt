--TEST--
otr-report trends writes an HTML report for runs that were logged by different versions of PHPUnit
--FILE--
<?php declare(strict_types=1);
$output = tempnam(sys_get_temp_dir(), 'otr-report-trends-');

$_SERVER['argv'][] = 'trends';
$_SERVER['argv'][] = __DIR__ . '/../fixture/runs-mixed';
$_SERVER['argv'][] = $output;

require __DIR__ . '/../../vendor/autoload.php';

$exitCode = (new PHPUnit\OtrReport\Application)->run($_SERVER['argv']);

$html = (string) file_get_contents($output);

print 'Exit code: ' . $exitCode . PHP_EOL;
print 'Report lists the run without receipt: ' . (str_contains($html, '<td>–</td><td class="test">a-phpunit-13.4.xml</td>') ? 'yes' : 'no') . PHP_EOL;
print 'Report lists the run that completed: ' . (str_contains($html, '<td>completed</td><td class="num">0</td><td class="num">5</td><td>13.5.1</td><td class="test">b-phpunit-13.5-completed.xml</td>') ? 'yes' : 'no') . PHP_EOL;
print 'Report marks the run that did not complete: ' . (str_contains($html, '<tr class="incomplete"><td>2026-04-04 10:00:00</td>') ? 'yes' : 'no') . PHP_EOL;
print 'Report says that a run is not charted: ' . (str_contains($html, '1 run that did not complete is not charted') ? 'yes' : 'no') . PHP_EOL;
print 'Report charts deprecations: ' . (str_contains($html, '<h2>Deprecations</h2>') ? 'yes' : 'no') . PHP_EOL;

unlink($output);
--EXPECTF--
otr-report %s by Sebastian Bergmann.

Wrote trends report to %s
Exit code: 0
Report lists the run without receipt: yes
Report lists the run that completed: yes
Report marks the run that did not complete: yes
Report says that a run is not charted: yes
Report charts deprecations: yes
