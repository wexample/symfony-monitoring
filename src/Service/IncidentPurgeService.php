<?php

namespace Wexample\SymfonyMonitoring\Service;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Wexample\SymfonyMonitoring\Entity\Incident;
use Wexample\SymfonyMonitoring\Enum\IncidentStatus;

/**
 * Deletes the incidents closed — resolved or ignored — for longer than the
 * retention (`retention_days`, 0 to keep them for good). An active incident is
 * never deleted, however old.
 */
class IncidentPurgeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%wexample_symfony_monitoring.retention_days%')]
        private readonly ?int $retentionDays,
    ) {
    }

    /**
     * The days a closed incident is kept; null when they are kept for good.
     */
    public function getRetentionDays(): ?int
    {
        return 0 === $this->retentionDays ? null : $this->retentionDays;
    }

    /**
     * @return int|null the incidents deleted; null when nothing expires
     */
    public function purge(): ?int
    {
        $days = $this->getRetentionDays();

        return null === $days ? null : $this->purgeBefore(new DateTimeImmutable(sprintf('-%d days', $days), new DateTimeZone('UTC')));
    }

    /**
     * @return int the incidents deleted: those closed before $before
     */
    public function purgeBefore(DateTimeImmutable $before): int
    {
        $metadata = $this->entityManager->getClassMetadata(Incident::class);
        $column = $metadata->getColumnName(...);

        return (int) $this->entityManager->getConnection()->executeStatement(
            'DELETE FROM '.$metadata->getTableName()
            .' WHERE '.$column('status').' IN (:closed) AND '.$column('statusChangedAt').' < :before',
            [
                'closed' => [IncidentStatus::Resolved->value, IncidentStatus::Ignored->value],
                'before' => $before->setTimezone(new DateTimeZone('UTC')),
            ],
            ['closed' => ArrayParameterType::STRING, 'before' => Types::DATETIME_IMMUTABLE]
        );
    }
}
