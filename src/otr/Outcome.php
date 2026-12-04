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

/**
 * How a test run ended: the second part of the receipt of a test run that
 * PHPUnit 13.5 and newer record.
 */
final readonly class Outcome
{
    private RunStatus $status;

    /**
     * @var ?non-empty-string
     */
    private ?string $stoppedBy;

    /**
     * @var ?non-empty-string
     */
    private ?string $reason;
    private int $shellExitCode;
    private float $duration;
    private int $testsRun;
    private int $assertions;
    private int $erroredTests;
    private int $failedTests;
    private int $skippedTests;
    private int $incompleteTests;
    private int $riskyTests;
    private IssueCounts $issuesTriggeredByTests;
    private IssueCounts $issuesTriggeredByTestRunner;

    /**
     * @param ?non-empty-string $stoppedBy
     * @param ?non-empty-string $reason
     */
    public function __construct(RunStatus $status, ?string $stoppedBy, ?string $reason, int $shellExitCode, float $duration, int $testsRun, int $assertions, int $erroredTests, int $failedTests, int $skippedTests, int $incompleteTests, int $riskyTests, IssueCounts $issuesTriggeredByTests, IssueCounts $issuesTriggeredByTestRunner)
    {
        $this->status                      = $status;
        $this->stoppedBy                   = $stoppedBy;
        $this->reason                      = $reason;
        $this->shellExitCode               = $shellExitCode;
        $this->duration                    = $duration;
        $this->testsRun                    = $testsRun;
        $this->assertions                  = $assertions;
        $this->erroredTests                = $erroredTests;
        $this->failedTests                 = $failedTests;
        $this->skippedTests                = $skippedTests;
        $this->incompleteTests             = $incompleteTests;
        $this->riskyTests                  = $riskyTests;
        $this->issuesTriggeredByTests      = $issuesTriggeredByTests;
        $this->issuesTriggeredByTestRunner = $issuesTriggeredByTestRunner;
    }

    public function status(): RunStatus
    {
        return $this->status;
    }

    /**
     * The stop condition, for instance "failure" for --stop-on-failure, that
     * ended the test run.
     *
     * @return ?non-empty-string
     */
    public function stoppedBy(): ?string
    {
        return $this->stoppedBy;
    }

    /**
     * Why the test run was not started or did not reach its end.
     *
     * @return ?non-empty-string
     */
    public function reason(): ?string
    {
        return $this->reason;
    }

    public function shellExitCode(): int
    {
        return $this->shellExitCode;
    }

    /**
     * The time it took to run the tests, in seconds.
     */
    public function duration(): float
    {
        return $this->duration;
    }

    public function testsRun(): int
    {
        return $this->testsRun;
    }

    public function assertions(): int
    {
        return $this->assertions;
    }

    public function erroredTests(): int
    {
        return $this->erroredTests;
    }

    public function failedTests(): int
    {
        return $this->failedTests;
    }

    public function skippedTests(): int
    {
        return $this->skippedTests;
    }

    public function incompleteTests(): int
    {
        return $this->incompleteTests;
    }

    public function riskyTests(): int
    {
        return $this->riskyTests;
    }

    public function issuesTriggeredByTests(): IssueCounts
    {
        return $this->issuesTriggeredByTests;
    }

    public function issuesTriggeredByTestRunner(): IssueCounts
    {
        return $this->issuesTriggeredByTestRunner;
    }

    /**
     * The number of issues triggered by tests and by the test runner.
     */
    public function issues(): int
    {
        return $this->issuesTriggeredByTests->total() + $this->issuesTriggeredByTestRunner->total();
    }

    /**
     * The number of deprecations triggered by tests and by the test runner.
     */
    public function deprecations(): int
    {
        return $this->issuesTriggeredByTests->totalDeprecations() + $this->issuesTriggeredByTestRunner->totalDeprecations();
    }

    /**
     * @return non-empty-string
     */
    public function description(): string
    {
        $description = $this->status->description();

        if ($this->stoppedBy !== null) {
            $description .= ' by --stop-on-' . $this->stoppedBy;
        }

        if ($this->reason !== null) {
            $description .= ': ' . $this->reason;
        }

        return $description;
    }
}
