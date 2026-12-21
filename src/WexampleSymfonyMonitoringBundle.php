<?php

namespace Wexample\SymfonyMonitoring;

use Wexample\SymfonyHelpers\Class\AbstractBundle;
use Wexample\SymfonyHelpers\Helper\BundleHelper;
use Wexample\SymfonyHelpers\Interface\LoaderBundleInterface;
use Wexample\SymfonyPseudocode\Interface\PseudocodeBundleInterface;

/**
 * What goes wrong in an application and has to be followed until someone deals
 * with it: incidents, opened by what reports them, closed by hand or when the
 * cause goes away; heartbeats, which open one when a task stops running.
 *
 * Its assets hold the texts of its alert, and the export of the signals
 * another process leaves it (PendingSignal), which that process writes through.
 */
class WexampleSymfonyMonitoringBundle extends AbstractBundle implements LoaderBundleInterface, PseudocodeBundleInterface
{
    public static function getPseudocodeSourcePaths(): array
    {
        return [__DIR__.'/'];
    }

    public static function getLoaderFrontPaths(): array
    {
        return [
            BundleHelper::getBundleCssAlias(static::class) => __DIR__.'/../assets/',
        ];
    }
}
