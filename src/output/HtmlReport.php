<?php declare(strict_types=1);
/*
 * This file is part of phpunit/otr-report.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace PHPUnit\OtrReport;

use const ENT_QUOTES;
use function array_filter;
use function array_key_last;
use function array_map;
use function array_reverse;
use function array_slice;
use function arsort;
use function basename;
use function count;
use function htmlspecialchars;
use function sprintf;
use SebastianBergmann\Template\Template;

final readonly class HtmlReport
{
    /**
     * What is shown for a test run without a receipt, which PHPUnit 13.5 and
     * newer record.
     */
    private const string NOT_RECORDED = '–';

    public function render(TestRunCollection $runs): string
    {
        $runsArray = $runs->asArray();

        if ($runsArray === []) {
            return '';
        }

        $nRuns      = count($runsArray);
        $latest     = $runsArray[array_key_last($runsArray)];
        $first      = $runsArray[0];
        $reference  = $this->latestRunNotKnownToBeIncomplete($runsArray);
        $runLabels  = array_map(static fn (TestRun $run): string => $run->startedAt()->format('Y-m-d H:i'), $runsArray);
        $totalTimes = array_map(static fn (TestRun $run): ?float => $run->isKnownToBeIncomplete() ? null : $run->totalTime(), $runsArray);
        $testCounts = array_map(static fn (TestRun $run): ?int => $run->isKnownToBeIncomplete() ? null : $run->testCount(), $runsArray);

        $latestTests = $reference->tests();

        arsort($latestTests);

        $slowest = array_slice($latestTests, 0, 10, true);

        $chart = new Chart;

        $template = new Template(__DIR__ . '/html/report.html');

        $template->setVar(
            [
                'runs'            => (string) $nRuns,
                'firstRun'        => $this->escape($first->startedAt()->format('Y-m-d')),
                'latestRun'       => $this->escape($latest->startedAt()->format('Y-m-d')),
                'latestTestCount' => (string) $reference->testCount(),
                'latestTotalTime' => (new NumberFormatter)->format($reference->totalTime()),
                'incompleteRuns'  => $this->incompleteRuns($runsArray),
                'totalTimeChart'  => $chart->render($totalTimes, $runLabels, 1040, 300, ' s'),
                'testCountChart'  => $chart->render($testCounts, $runLabels, 1040, 240),
                'issues'          => $this->issues($runsArray, $runLabels),
                'slowestRows'     => $this->slowestRows($slowest, $runsArray, $nRuns),
                'runRows'         => $this->runRows($runsArray),
            ],
        );

        return $template->render();
    }

    /**
     * @param array<non-empty-string, float> $slowest
     * @param list<TestRun>                  $runs
     * @param positive-int                   $nRuns
     */
    private function slowestRows(array $slowest, array $runs, int $nRuns): string
    {
        $sparkline = new Sparkline;
        $template  = new Template(__DIR__ . '/html/slowest_row.html');
        $rows      = '';

        foreach ($slowest as $name => $time) {
            $values = array_map(static fn (TestRun $run): ?float => $run->tests()[$name] ?? null, $runs);

            $template->setVar(
                [
                    'test'      => $this->escape($name),
                    'time'      => sprintf('%.6f', $time),
                    'delta'     => $this->delta($values, $time, $nRuns),
                    'sparkline' => $sparkline->render($values, 220, 28),
                ],
            );

            $rows .= $template->render();
        }

        return $rows;
    }

    /**
     * @param list<TestRun> $runs
     */
    private function runRows(array $runs): string
    {
        $template = new Template(__DIR__ . '/html/run_row.html');
        $rows     = '';

        foreach ($runs as $run) {
            $receipt = $run->receipt();

            $template->setVar(
                [
                    'class'          => $run->isKnownToBeIncomplete() ? ' class="incomplete"' : '',
                    'started'        => $this->escape($run->startedAt()->format('Y-m-d H:i:s')),
                    'totalTime'      => sprintf('%.3f', $run->totalTime()),
                    'testCount'      => (string) $run->testCount(),
                    'status'         => $this->escape($receipt?->outcome()->status()->value ?? self::NOT_RECORDED),
                    'shellExitCode'  => (string) ($receipt?->outcome()->shellExitCode() ?? self::NOT_RECORDED),
                    'issues'         => (string) ($receipt?->outcome()->issues() ?? self::NOT_RECORDED),
                    'phpunitVersion' => $this->escape($receipt?->invocation()->phpunitVersion() ?? self::NOT_RECORDED),
                    'file'           => $this->escape(basename($run->file())),
                ],
            );

            $rows .= $template->render();
        }

        return $rows;
    }

    /**
     * The latest test run that completed, or about which nothing else is
     * known. The latest test run when no test run completed.
     *
     * @param non-empty-list<TestRun> $runs
     */
    private function latestRunNotKnownToBeIncomplete(array $runs): TestRun
    {
        foreach (array_reverse($runs) as $run) {
            if (!$run->isKnownToBeIncomplete()) {
                return $run;
            }
        }

        return $runs[array_key_last($runs)];
    }

    /**
     * @param list<TestRun> $runs
     */
    private function incompleteRuns(array $runs): string
    {
        $incomplete = count(array_filter($runs, static fn (TestRun $run): bool => $run->isKnownToBeIncomplete()));

        if ($incomplete === 0) {
            return '';
        }

        return sprintf(
            '<p class="note">%s not charted and not used as the latest run.</p>',
            $incomplete === 1 ? '1 run that did not complete is' : $incomplete . ' runs that did not complete are',
        );
    }

    /**
     * The numbers of issues are only known for test runs that have a receipt,
     * and they are only comparable for test runs that completed.
     *
     * @param list<TestRun> $runs
     * @param list<string>  $runLabels
     */
    private function issues(array $runs, array $runLabels): string
    {
        $issues       = [];
        $deprecations = [];

        foreach ($runs as $run) {
            $outcome = $run->isKnownToBeIncomplete() ? null : $run->receipt()?->outcome();

            $issues[]       = $outcome?->issues();
            $deprecations[] = $outcome?->deprecations();
        }

        $chart = new Chart;

        $issuesChart = $chart->render($issues, $runLabels, 1040, 240);

        if ($issuesChart === '') {
            return '';
        }

        $template = new Template(__DIR__ . '/html/issues.html');

        $template->setVar(
            [
                'issuesChart'       => $issuesChart,
                'deprecationsChart' => $chart->render($deprecations, $runLabels, 1040, 240),
            ],
        );

        return $template->render();
    }

    /**
     * @param list<null|float> $values
     * @param positive-int     $nRuns
     */
    private function delta(array $values, float $time, int $nRuns): string
    {
        $start = null;

        foreach ($values as $value) {
            if ($value !== null) {
                $start = $value;

                break;
            }
        }

        if ($start === null || $start <= 0 || $nRuns <= 1) {
            return '';
        }

        $percent = ($time - $start) / $start * 100;

        $template = new Template(__DIR__ . '/html/delta.html');

        $template->setVar(
            [
                'color'   => $percent >= 10 ? '#c53030' : ($percent <= -10 ? '#2f855a' : '#718096'),
                'sign'    => $percent >= 0 ? '+' : '',
                'percent' => sprintf('%.0f', $percent),
            ],
        );

        return $template->render();
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }
}
