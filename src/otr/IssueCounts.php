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

final readonly class IssueCounts
{
    private int $errors;
    private int $deprecations;
    private int $notices;
    private int $warnings;
    private int $phpunitErrors;
    private int $phpunitDeprecations;
    private int $phpunitNotices;
    private int $phpunitWarnings;

    public function __construct(int $errors, int $deprecations, int $notices, int $warnings, int $phpunitErrors, int $phpunitDeprecations, int $phpunitNotices, int $phpunitWarnings)
    {
        $this->errors              = $errors;
        $this->deprecations        = $deprecations;
        $this->notices             = $notices;
        $this->warnings            = $warnings;
        $this->phpunitErrors       = $phpunitErrors;
        $this->phpunitDeprecations = $phpunitDeprecations;
        $this->phpunitNotices      = $phpunitNotices;
        $this->phpunitWarnings     = $phpunitWarnings;
    }

    public function errors(): int
    {
        return $this->errors;
    }

    public function deprecations(): int
    {
        return $this->deprecations;
    }

    public function notices(): int
    {
        return $this->notices;
    }

    public function warnings(): int
    {
        return $this->warnings;
    }

    public function phpunitErrors(): int
    {
        return $this->phpunitErrors;
    }

    public function phpunitDeprecations(): int
    {
        return $this->phpunitDeprecations;
    }

    public function phpunitNotices(): int
    {
        return $this->phpunitNotices;
    }

    public function phpunitWarnings(): int
    {
        return $this->phpunitWarnings;
    }

    public function total(): int
    {
        return $this->errors +
               $this->deprecations +
               $this->notices +
               $this->warnings +
               $this->phpunitErrors +
               $this->phpunitDeprecations +
               $this->phpunitNotices +
               $this->phpunitWarnings;
    }

    /**
     * The number of deprecations, including PHPUnit deprecations.
     */
    public function totalDeprecations(): int
    {
        return $this->deprecations + $this->phpunitDeprecations;
    }
}
