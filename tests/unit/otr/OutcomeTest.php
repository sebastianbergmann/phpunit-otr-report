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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Outcome::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(RunStatus::class)]
#[TestDox('Outcome')]
#[Small]
final class OutcomeTest extends TestCase
{
    public function testExposesTheValuesItWasCreatedFrom(): void
    {
        $issuesTriggeredByTests      = new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128);
        $issuesTriggeredByTestRunner = new IssueCounts(256, 512, 1024, 2048, 4096, 8192, 16384, 32768);

        $outcome = new Outcome(
            RunStatus::Stopped,
            'failure',
            'reason',
            1,
            1.5,
            7,
            6,
            5,
            4,
            3,
            2,
            1,
            $issuesTriggeredByTests,
            $issuesTriggeredByTestRunner,
        );

        $this->assertSame(RunStatus::Stopped, $outcome->status());
        $this->assertSame('failure', $outcome->stoppedBy());
        $this->assertSame('reason', $outcome->reason());
        $this->assertSame(1, $outcome->shellExitCode());
        $this->assertSame(1.5, $outcome->duration());
        $this->assertSame(7, $outcome->testsRun());
        $this->assertSame(6, $outcome->assertions());
        $this->assertSame(5, $outcome->erroredTests());
        $this->assertSame(4, $outcome->failedTests());
        $this->assertSame(3, $outcome->skippedTests());
        $this->assertSame(2, $outcome->incompleteTests());
        $this->assertSame(1, $outcome->riskyTests());
        $this->assertSame($issuesTriggeredByTests, $outcome->issuesTriggeredByTests());
        $this->assertSame($issuesTriggeredByTestRunner, $outcome->issuesTriggeredByTestRunner());
    }

    public function testSumsUpTheIssuesTriggeredByTestsAndByTheTestRunner(): void
    {
        $outcome = $this->outcome(
            RunStatus::Completed,
            null,
            null,
            new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128),
            new IssueCounts(256, 512, 1024, 2048, 4096, 8192, 16384, 32768),
        );

        $this->assertSame(65535, $outcome->issues());
    }

    public function testSumsUpTheDeprecationsTriggeredByTestsAndByTheTestRunner(): void
    {
        $outcome = $this->outcome(
            RunStatus::Completed,
            null,
            null,
            new IssueCounts(1, 2, 4, 8, 16, 32, 64, 128),
            new IssueCounts(256, 512, 1024, 2048, 4096, 8192, 16384, 32768),
        );

        $this->assertSame(8738, $outcome->deprecations());
    }

    public function testDescribesHowTheTestRunEnded(): void
    {
        $this->assertSame(
            'The test run completed',
            $this->outcome(RunStatus::Completed, null, null)->description(),
        );
    }

    public function testDescriptionNamesTheOptionThatStoppedTheTestRun(): void
    {
        $this->assertSame(
            'The test run was stopped by --stop-on-failure',
            $this->outcome(RunStatus::Stopped, 'failure', null)->description(),
        );
    }

    public function testDescriptionGivesTheReasonWhyTheTestRunDidNotReachItsEnd(): void
    {
        $this->assertSame(
            'The test run was not started: Cannot open bootstrap script "does-not-exist.php"',
            $this->outcome(RunStatus::NotStarted, null, 'Cannot open bootstrap script "does-not-exist.php"')->description(),
        );
    }

    /**
     * @param ?non-empty-string $stoppedBy
     * @param ?non-empty-string $reason
     */
    private function outcome(RunStatus $status, ?string $stoppedBy, ?string $reason, ?IssueCounts $issuesTriggeredByTests = null, ?IssueCounts $issuesTriggeredByTestRunner = null): Outcome
    {
        return new Outcome(
            $status,
            $stoppedBy,
            $reason,
            0,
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
        );
    }
}
