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

#[CoversClass(UnsupportedSchemaVersionException::class)]
#[TestDox('UnsupportedSchemaVersionException')]
#[Small]
final class UnsupportedSchemaVersionExceptionTest extends TestCase
{
    public function testNamesTheFileTheVersionAndTheVersionsThatAreSupported(): void
    {
        $exception = new UnsupportedSchemaVersionException('/path/to/logfile.xml', '9.9.9');

        $this->assertSame(
            '/path/to/logfile.xml uses version 9.9.9 of the schema for OTR XML logfiles written by PHPUnit, which is not supported (supported: 0.2.0, 0.6.0)',
            $exception->getMessage(),
        );
    }
}
