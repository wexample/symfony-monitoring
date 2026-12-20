<?php

namespace Wexample\SymfonyMonitoring\Service;

use DateInterval;
use DateTimeImmutable;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;

/**
 * The closed incidents as a policy of symfony-retention, when the application
 * has it: kept as long as `retention_days` says, unless the application says
 * otherwise under `wexample_symfony_retention.policies`.
 */
class IncidentRetentionPolicy implements RetentionPolicyInterface
{
    public const string KEY = 'monitoring_incidents';

    public function __construct(
        private readonly IncidentPurgeService $purgeService,
    ) {
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Closed incidents';
    }

    public function getRetention(): ?DateInterval
    {
        $days = $this->purgeService->getRetentionDays();

        return null === $days ? null : new DateInterval('P'.$days.'D');
    }

    public function apply(DateTimeImmutable $before): int
    {
        return $this->purgeService->purgeBefore($before);
    }
}
