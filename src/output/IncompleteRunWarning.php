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

/**
 * The warning that is printed for a test run whose receipt says that not
 * every selected test was run: a report on such a test run only covers the
 * tests that were run.
 */
final readonly class IncompleteRunWarning
{
    public function render(TestRun $run): string
    {
        $receipt = $run->receipt();

        if ($receipt === null || $receipt->outcome()->status()->isCompleted()) {
            return '';
        }

        return 'Warning: ' . $receipt->outcome()->description() . PHP_EOL . PHP_EOL;
    }
}
