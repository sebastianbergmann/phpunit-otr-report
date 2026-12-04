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

use function assert;
use function file_get_contents;
use function sprintf;
use function substr_count;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlReport::class)]
#[UsesClass(Chart::class)]
#[UsesClass(DataSeries::class)]
#[UsesClass(Invocation::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(NumberFormatter::class)]
#[UsesClass(Outcome::class)]
#[UsesClass(Receipt::class)]
#[UsesClass(RunStatus::class)]
#[UsesClass(Sparkline::class)]
#[UsesClass(TestRun::class)]
#[UsesClass(TestRunCollection::class)]
#[TestDox('HtmlReport')]
#[Small]
final class HtmlReportTest extends TestCase
{
    public function testRendersATrendReportForMultipleRuns(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.1, ['Slow::a' => 1.0, 'Fast::b' => 0.1], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 2.7, ['Slow::a' => 2.0, 'Fast::b' => 0.2, 'New::c' => 0.5], '/path/run2.xml'),
            ],
        );

        $this->assertSame(
            $this->expectation('html/trends.html'),
            (new HtmlReport)->render($collection),
        );
    }

    public function testRendersATrendReportForManyRuns(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 50.0, ['Slow::a' => 10.0], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 100.0, ['Slow::a' => 60.0], '/path/run2.xml'),
                $this->createTestRun('2026-01-03T10:00:00.000000Z', 150.0, ['Slow::a' => 120.0], '/path/run3.xml'),
            ],
        );

        $this->assertSame(
            $this->expectation('html/trends-with-many-runs.html'),
            (new HtmlReport)->render($collection),
        );
    }

    public function testRendersATrendReportForASingleRun(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.1, ['Slow::a' => 1.0, 'Fast::b' => 0.1], '/path/run1.xml'),
            ],
        );

        $this->assertSame(
            $this->expectation('html/trends-with-single-run.html'),
            (new HtmlReport)->render($collection),
        );
    }

    public function testListsAtMostTheTenSlowestTests(): void
    {
        $tests = [];

        for ($i = 1; $i <= 12; $i++) {
            $tests[sprintf('Test%02d::test', $i)] = $i / 100;
        }

        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.0, $tests, '/path/run1.xml'),
            ],
        );

        $this->assertSame(10, substr_count((new HtmlReport)->render($collection), 'class="spark"'));
    }

    public function testHighlightsTestsThatChangedByAtLeastTenPercent(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.0, ['Grew::a' => 10.0, 'Shrank::b' => 10.0], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 1.0, ['Grew::a' => 11.0, 'Shrank::b' => 9.0], '/path/run2.xml'),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString('<span style="color:#c53030;', $html);
        $this->assertStringContainsString('<span style="color:#2f855a;', $html);
    }

    public function testOmitsTheDeltaWhenTheBaselineValueIsZero(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.0, ['Zero::a' => 0.0], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 1.0, ['Zero::a' => 1.0], '/path/run2.xml'),
            ],
        );

        $this->assertStringNotContainsString('style="color:', (new HtmlReport)->render($collection));
    }

    public function testRendersATrendReportForRunsWithAndWithoutReceipt(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 1.1, ['Slow::a' => 1.0, 'Fast::b' => 0.1], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 2.7, ['Slow::a' => 2.0, 'Fast::b' => 0.2, 'New::c' => 0.5], '/path/run2.xml', $this->receipt(RunStatus::Completed, 0, new IssueCounts(1, 2, 0, 0, 0, 4, 0, 0), new IssueCounts(0, 8, 0, 0, 0, 16, 0, 32))),
                $this->createTestRun('2026-01-03T10:00:00.000000Z', 0.4, ['Slow::a' => 0.3], '/path/run3.xml', $this->receipt(RunStatus::Interrupted, 130, new IssueCounts(0, 1, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0))),
            ],
        );

        $this->assertSame(
            $this->expectation('html/trends-with-receipts.html'),
            (new HtmlReport)->render($collection),
        );
    }

    public function testDoesNotChartRunsThatDidNotComplete(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml', $this->receipt(RunStatus::Completed)),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 9.0, ['Slow::a' => 2.0, 'Fast::b' => 0.2], '/path/run2.xml', $this->receipt(RunStatus::Stopped)),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString('<title>4.00 s @ 2026-01-01 10:00</title>', $html);
        $this->assertStringNotContainsString('<title>9.00 s @ 2026-01-02 10:00</title>', $html);
        $this->assertStringContainsString('<title>1.00 @ 2026-01-01 10:00</title>', $html);
        $this->assertStringNotContainsString('<title>2.00 @ 2026-01-02 10:00</title>', $html);
        $this->assertStringNotContainsString('<title>0.0000 @ 2026-01-02 10:00</title>', $html);
    }

    public function testUsesTheLatestRunThatCompletedAsTheLatestRun(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0, 'Fast::b' => 0.1], '/path/run1.xml', $this->receipt(RunStatus::Completed)),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 5.0, ['Slow::a' => 2.0, 'Fast::b' => 0.2, 'New::c' => 0.5], '/path/run2.xml', $this->receipt(RunStatus::Completed)),
                $this->createTestRun('2026-01-03T10:00:00.000000Z', 9.0, ['Slow::a' => 3.0], '/path/run3.xml', $this->receipt(RunStatus::Crashed)),
                $this->createTestRun('2026-01-04T10:00:00.000000Z', 0.0, [], '/path/run4.xml', $this->receipt(RunStatus::NotStarted)),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString("<div class=\"v\">2026-01-04</div>\n        <div class=\"l\">latest run</div>", $html);
        $this->assertStringContainsString("<div class=\"v\">3</div>\n        <div class=\"l\">tests (latest)</div>", $html);
        $this->assertStringContainsString("<div class=\"v\">5.00 s</div>\n        <div class=\"l\">total (latest)</div>", $html);
        $this->assertStringContainsString('<td class="test">New::c</td>', $html);
        $this->assertStringContainsString('<p class="note">2 runs that did not complete are not charted and not used as the latest run.</p>', $html);
    }

    public function testUsesTheLatestRunAsTheLatestRunWhenNoRunCompleted(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0, 'Fast::b' => 0.1], '/path/run1.xml', $this->receipt(RunStatus::Stopped)),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 9.0, ['Slow::a' => 3.0], '/path/run2.xml', $this->receipt(RunStatus::Interrupted)),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString("<div class=\"v\">1</div>\n        <div class=\"l\">tests (latest)</div>", $html);
        $this->assertStringContainsString("<div class=\"v\">9.00 s</div>\n        <div class=\"l\">total (latest)</div>", $html);
        $this->assertStringNotContainsString('<h2>Issues</h2>', $html);
    }

    public function testSaysWhenASingleRunDidNotComplete(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml', $this->receipt(RunStatus::Completed)),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 9.0, ['Slow::a' => 3.0], '/path/run2.xml', $this->receipt(RunStatus::TimeLimitExceeded)),
            ],
        );

        $this->assertStringContainsString(
            '<p class="note">1 run that did not complete is not charted and not used as the latest run.</p>',
            (new HtmlReport)->render($collection),
        );
    }

    public function testDoesNotSayThatRunsDidNotCompleteWhenAllRunsCompleted(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml', $this->receipt(RunStatus::Completed)),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringNotContainsString('class="note"', $html);
        $this->assertStringNotContainsString('<tr class="incomplete">', $html);
    }

    public function testChartsTheIssuesAndTheDeprecationsOfRunsThatCompleted(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run2.xml', $this->receipt(RunStatus::Completed, 0, new IssueCounts(1, 2, 0, 0, 0, 4, 0, 0), new IssueCounts(0, 8, 0, 0, 0, 16, 0, 32))),
                $this->createTestRun('2026-01-03T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run3.xml', $this->receipt(RunStatus::Stopped, 1, new IssueCounts(64, 128, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0))),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString('<h2>Issues</h2>', $html);
        $this->assertStringContainsString('<title>63.00 @ 2026-01-02 10:00</title>', $html);
        $this->assertStringContainsString('<h2>Deprecations</h2>', $html);
        $this->assertStringContainsString('<title>30.00 @ 2026-01-02 10:00</title>', $html);
        $this->assertStringNotContainsString('<title>192 @ 2026-01-03 10:00</title>', $html);
        $this->assertStringNotContainsString('<title>128 @ 2026-01-03 10:00</title>', $html);
    }

    public function testListsTheStatusTheShellExitCodeTheIssuesAndThePhpunitVersionOfEachRun(): void
    {
        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml'),
                $this->createTestRun('2026-01-02T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run2.xml', $this->receipt(RunStatus::Completed, 0, new IssueCounts(1, 2, 0, 0, 0, 4, 0, 0), new IssueCounts(0, 8, 0, 0, 0, 16, 0, 32))),
                $this->createTestRun('2026-01-03T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run3.xml', $this->receipt(RunStatus::Stopped, 1)),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringContainsString('<tr><td>2026-01-01 10:00:00</td><td class="num">4.000</td><td class="num">1</td><td>–</td><td class="num">–</td><td class="num">–</td><td>–</td><td class="test">run1.xml</td></tr>', $html);
        $this->assertStringContainsString('<tr><td>2026-01-02 10:00:00</td><td class="num">4.000</td><td class="num">1</td><td>completed</td><td class="num">0</td><td class="num">63</td><td>13.5.1</td><td class="test">run2.xml</td></tr>', $html);
        $this->assertStringContainsString('<tr class="incomplete"><td>2026-01-03 10:00:00</td><td class="num">4.000</td><td class="num">1</td><td>stopped</td><td class="num">1</td><td class="num">0</td><td>13.5.1</td><td class="test">run3.xml</td></tr>', $html);
    }

    public function testEscapesThePhpunitVersionOfARun(): void
    {
        $receipt = new Receipt(
            null,
            new Invocation('<version>', null, '/path/to/project', [], null, null, [], [], null, null),
            new Outcome(RunStatus::Completed, null, null, 0, 1.5, 1, 1, 0, 0, 0, 0, 0, new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0)),
        );

        $collection = TestRunCollection::fromArray(
            [
                $this->createTestRun('2026-01-01T10:00:00.000000Z', 4.0, ['Slow::a' => 1.0], '/path/run1.xml', $receipt),
            ],
        );

        $html = (new HtmlReport)->render($collection);

        $this->assertStringNotContainsString('<version>', $html);
        $this->assertStringContainsString('<td>&lt;version&gt;</td>', $html);
    }

    public function testRendersNothingForAnEmptyCollection(): void
    {
        $this->assertSame('', (new HtmlReport)->render(TestRunCollection::fromArray([])));
    }

    /**
     * @param array<non-empty-string, float> $tests
     */
    private function createTestRun(string $startedAt, float $totalTime, array $tests, string $file, ?Receipt $receipt = null): TestRun
    {
        return new TestRun($file, new DateTimeImmutable($startedAt), $totalTime, $tests, [], [], [], $receipt);
    }

    private function receipt(RunStatus $status, int $shellExitCode = 0, ?IssueCounts $issuesTriggeredByTests = null, ?IssueCounts $issuesTriggeredByTestRunner = null): Receipt
    {
        return new Receipt(
            12345,
            new Invocation('13.5.1', '8.5.12', '/path/to/project', [], null, null, [], [], null, null),
            new Outcome(
                $status,
                null,
                null,
                $shellExitCode,
                1.5,
                1,
                1,
                0,
                0,
                0,
                0,
                0,
                $issuesTriggeredByTests ?? new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0),
                $issuesTriggeredByTestRunner ?? new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0),
            ),
        );
    }

    /**
     * @param non-empty-string $path
     *
     * @return non-empty-string
     */
    private function expectation(string $path): string
    {
        $contents = file_get_contents(__DIR__ . '/../../expectations/' . $path);

        assert($contents !== false);
        assert($contents !== '');

        return $contents;
    }
}
