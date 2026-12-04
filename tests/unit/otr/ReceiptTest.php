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

#[CoversClass(Receipt::class)]
#[UsesClass(Invocation::class)]
#[UsesClass(IssueCounts::class)]
#[UsesClass(Outcome::class)]
#[TestDox('Receipt')]
#[Small]
final class ReceiptTest extends TestCase
{
    public function testExposesTheValuesItWasCreatedFrom(): void
    {
        $invocation = new Invocation('13.5.1', null, '/path/to/project', [], null, null, [], [], null, null);
        $outcome    = new Outcome(RunStatus::Completed, null, null, 0, 1.5, 1, 1, 0, 0, 0, 0, 0, new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0));

        $receipt = new Receipt(12345, $invocation, $outcome);

        $this->assertSame(12345, $receipt->randomSeed());
        $this->assertSame($invocation, $receipt->invocation());
        $this->assertSame($outcome, $receipt->outcome());
    }

    public function testDoesNotRequireARandomSeed(): void
    {
        $receipt = new Receipt(
            null,
            new Invocation('13.5.1', null, '/path/to/project', [], null, null, [], [], null, null),
            new Outcome(RunStatus::Completed, null, null, 0, 1.5, 1, 1, 0, 0, 0, 0, 0, new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0), new IssueCounts(0, 0, 0, 0, 0, 0, 0, 0)),
        );

        $this->assertNull($receipt->randomSeed());
    }
}
