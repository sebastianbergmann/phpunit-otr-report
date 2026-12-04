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

use function array_map;
use function implode;
use function sprintf;
use RuntimeException;

final class UnsupportedSchemaVersionException extends RuntimeException implements Exception
{
    public function __construct(string $file, string $version)
    {
        parent::__construct(
            sprintf(
                '%s uses version %s of the schema for OTR XML logfiles written by PHPUnit, which is not supported (supported: %s)',
                $file,
                $version,
                implode(', ', array_map(static fn (SchemaVersion $case): string => $case->value, SchemaVersion::cases())),
            ),
        );
    }
}
