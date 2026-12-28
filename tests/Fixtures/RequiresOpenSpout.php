<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Tests\Fixtures;

use function class_exists;

/**
 * XLSX tests need openspout/openspout, which the PHP 8.2 CI cell leaves out: every openspout release that allows
 * PHP 8.2 is affected by GHSA-84qc-g7hh-cwgg, and the patched ones need PHP 8.3+.
 */
trait RequiresOpenSpout
{
    private static function requireOpenSpout(): void
    {
        if (!class_exists('OpenSpout\Writer\XLSX\Writer')) {
            self::markTestSkipped('openspout/openspout is not installed (XLSX export needs PHP 8.3+ since the GHSA-84qc-g7hh-cwgg fix)');
        }
    }
}
