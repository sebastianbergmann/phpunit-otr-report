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
 * The receipt of a test run that PHPUnit 13.5 and newer record: what was run
 * and how the test run ended.
 */
final readonly class Receipt
{
    private ?int $randomSeed;
    private Invocation $invocation;
    private Outcome $outcome;

    public function __construct(?int $randomSeed, Invocation $invocation, Outcome $outcome)
    {
        $this->randomSeed = $randomSeed;
        $this->invocation = $invocation;
        $this->outcome    = $outcome;
    }

    public function randomSeed(): ?int
    {
        return $this->randomSeed;
    }

    public function invocation(): Invocation
    {
        return $this->invocation;
    }

    public function outcome(): Outcome
    {
        return $this->outcome;
    }
}
