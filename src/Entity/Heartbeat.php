<?php

namespace Wexample\SymfonyMonitoring\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyMonitoring\Repository\HeartbeatRepository;

/**
 * The last runs of something that must run — a nightly import —, declared in
 * the configuration under its key. HeartbeatService writes it; a heartbeat
 * without a success for longer than its interval opens an incident.
 */
#[ORM\Entity(repositoryClass: HeartbeatRepository::class)]
#[ORM\Table(name: 'monitoring_heartbeat')]
#[ORM\UniqueConstraint(name: 'monitoring_heartbeat_key', columns: ['heartbeat_key'])]
class Heartbeat extends AbstractEntity
{
    #[ORM\Column(name: 'heartbeat_key', type: Types::STRING, length: 128)]
    private string $key;

    /**
     * UTC; when it was first watched, which a heartbeat never run is measured from.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $watchedSince;

    /**
     * UTC.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $lastSuccessAt = null;

    /**
     * UTC.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $lastFailureAt = null;

    public function getKey(): string
    {
        return $this->key;
    }

    public function getWatchedSince(): DateTimeImmutable
    {
        return self::inUtc($this->watchedSince);
    }

    public function getLastSuccessAt(): ?DateTimeImmutable
    {
        return null === $this->lastSuccessAt ? null : self::inUtc($this->lastSuccessAt);
    }

    public function getLastFailureAt(): ?DateTimeImmutable
    {
        return null === $this->lastFailureAt ? null : self::inUtc($this->lastFailureAt);
    }

    /**
     * Written in UTC, read back by Doctrine in the server's own zone: the same
     * wall time, said in UTC again — a heartbeat is judged late on it.
     */
    private static function inUtc(DateTimeImmutable $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d H:i:s.u'), new DateTimeZone('UTC'));
    }
}
