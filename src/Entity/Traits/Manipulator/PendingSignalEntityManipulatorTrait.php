<?php

namespace Wexample\SymfonyMonitoring\Entity\Traits\Manipulator;

use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;
use Wexample\SymfonyMonitoring\Entity\PendingSignal;

trait PendingSignalEntityManipulatorTrait
{
    use EntityManipulatorTrait;

    public static function getEntityClassName(): string
    {
        return PendingSignal::class;
    }
}
