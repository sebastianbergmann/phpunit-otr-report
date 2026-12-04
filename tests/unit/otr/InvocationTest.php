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

#[CoversClass(Invocation::class)]
#[TestDox('Invocation')]
#[Small]
final class InvocationTest extends TestCase
{
    public function testExposesTheValuesItWasCreatedFrom(): void
    {
        $invocation = new Invocation(
            '13.5.1',
            '8.5.12',
            '/path/to/project',
            ['--configuration', 'phpunit.xml'],
            '/path/to/project/phpunit.xml',
            'configuration-file-checksum',
            ['/path/to/project/vendor/autoload.php'],
            ['Vendor\Extension'],
            '/path/to/phpunit.phar',
            'phar-checksum',
        );

        $this->assertSame('13.5.1', $invocation->phpunitVersion());
        $this->assertSame('8.5.12', $invocation->phpVersion());
        $this->assertSame('/path/to/project', $invocation->workingDirectory());
        $this->assertSame(['--configuration', 'phpunit.xml'], $invocation->arguments());
        $this->assertSame('/path/to/project/phpunit.xml', $invocation->configurationFile());
        $this->assertSame('configuration-file-checksum', $invocation->configurationFileChecksum());
        $this->assertSame(['/path/to/project/vendor/autoload.php'], $invocation->bootstrapScripts());
        $this->assertSame(['Vendor\Extension'], $invocation->extensions());
        $this->assertSame('/path/to/phpunit.phar', $invocation->phar());
        $this->assertSame('phar-checksum', $invocation->pharChecksum());
    }

    public function testDoesNotRequireWhatIsOptional(): void
    {
        $invocation = new Invocation('13.5.1', null, '/path/to/project', [], null, null, [], [], null, null);

        $this->assertNull($invocation->phpVersion());
        $this->assertNull($invocation->configurationFile());
        $this->assertNull($invocation->configurationFileChecksum());
        $this->assertNull($invocation->phar());
        $this->assertNull($invocation->pharChecksum());
    }
}
