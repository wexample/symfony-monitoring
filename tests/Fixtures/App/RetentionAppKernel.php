<?php

namespace Wexample\SymfonyMonitoring\Tests\Fixtures\App;

use Wexample\SymfonyRetention\WexampleSymfonyRetentionBundle;

/**
 * The fixture app with symfony-retention installed: the closed incidents are
 * one of its policies.
 */
class RetentionAppKernel extends AppKernel
{
    protected function getExtraBundles(): iterable
    {
        yield from parent::getExtraBundles();
        yield new WexampleSymfonyRetentionBundle();
    }
}
