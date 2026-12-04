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
use PHPUnit\Framework\TestCase;

#[CoversClass(RunStatus::class)]
#[TestDox('RunStatus')]
#[Small]
final class RunStatusTest extends TestCase
{
    public function testReportsCompletedOnlyForCompleted(): void
    {
        $this->assertTrue(RunStatus::Completed->isCompleted());
        $this->assertFalse(RunStatus::Stopped->isCompleted());
        $this->assertFalse(RunStatus::Interrupted->isCompleted());
        $this->assertFalse(RunStatus::TimeLimitExceeded->isCompleted());
        $this->assertFalse(RunStatus::EndedPrematurely->isCompleted());
        $this->assertFalse(RunStatus::Crashed->isCompleted());
        $this->assertFalse(RunStatus::NotStarted->isCompleted());
    }

    public function testDescribesHowTheTestRunEnded(): void
    {
        $this->assertSame('The test run completed', RunStatus::Completed->description());
        $this->assertSame('The test run was stopped', RunStatus::Stopped->description());
        $this->assertSame('The test run was interrupted', RunStatus::Interrupted->description());
        $this->assertSame('The time limit for the test run was exceeded', RunStatus::TimeLimitExceeded->description());
        $this->assertSame('The PHP process ended before the test run did', RunStatus::EndedPrematurely->description());
        $this->assertSame('The test runner crashed', RunStatus::Crashed->description());
        $this->assertSame('The test run was not started', RunStatus::NotStarted->description());
    }
}
