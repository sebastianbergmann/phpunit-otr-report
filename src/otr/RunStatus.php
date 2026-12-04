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
 * How a test run ended, as recorded by PHPUnit 13.5 and newer.
 */
enum RunStatus: string
{
    /**
     * Whether every selected test was run.
     */
    public function isCompleted(): bool
    {
        return $this === self::Completed;
    }

    /**
     * @return non-empty-string
     */
    public function description(): string
    {
        return match ($this) {
            self::Completed         => 'The test run completed',
            self::Stopped           => 'The test run was stopped',
            self::Interrupted       => 'The test run was interrupted',
            self::TimeLimitExceeded => 'The time limit for the test run was exceeded',
            self::EndedPrematurely  => 'The PHP process ended before the test run did',
            self::Crashed           => 'The test runner crashed',
            self::NotStarted        => 'The test run was not started',
        };
    }
    case Completed         = 'completed';
    case Stopped           = 'stopped';
    case Interrupted       = 'interrupted';
    case TimeLimitExceeded = 'time-limit-exceeded';
    case EndedPrematurely  = 'ended-prematurely';
    case Crashed           = 'crashed';
    case NotStarted        = 'not-started';
}
