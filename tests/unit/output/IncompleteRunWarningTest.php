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

use const PHP_EOL;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IncompleteRunWarning::class)]
#[UsesClass(Invocation::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(Outcome::class)]
#[UsesClass(Receipt::class)]
#[UsesClass(RunStatus::class)]
#[UsesClass(TestRun::class)]
#[TestDox('IncompleteRunWarning')]
#[Small]
final class IncompleteRunWarningTest extends TestCase
{
    public function testIsEmptyForATestRunWithoutReceipt(): void
    {
        $this->assertSame('', (new IncompleteRunWarning)->render($this->createTestRun(null)));
    }

    public function testIsEmptyForATestRunThatCompleted(): void
    {
        $this->assertSame('', (new IncompleteRunWarning)->render($this->createTestRun(RunStatus::Completed)));
    }

    public function testSaysHowATestRunThatDidNotCompleteEnded(): void
    {
        $this->assertSame(
            'Warning: The test run was stopped by --stop-on-failure' . PHP_EOL . PHP_EOL,
            (new IncompleteRunWarning)->render($this->createTestRun(RunStatus::Stopped, 'failure')),
        );
    }

    /**
     * @param ?non-empty-string $stoppedBy
     */
    private function createTestRun(?RunStatus $status, ?string $stoppedBy = null): TestRun
    {
        $receipt = null;

        if ($status !== null) {
            $receipt = new Receipt(
                12345,
                new Invocation('13.5.1', '8.5.12', '/path/to/project', [], null, null, [], [], null, null),
                new Outcome($status, $stoppedBy, null, 0, 1.5, 1, 1, 0, 0, 0, 0, 0, new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0)),
            );
        }

        return new TestRun('/path/to/run.xml', new DateTimeImmutable('2026-12-04T10:00:00.000000Z'), 1.5, [], [], [], [], $receipt);
    }
}
