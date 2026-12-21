<?php

namespace Wexample\SymfonyMonitoring\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\Pseudocode\Attribute\PseudocodeExport;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyMonitoring\Repository\PendingSignalRepository;

/**
 * What a remote told about itself in another process — a Python one —,
 * waiting for this application to read it: php-remote's RemoteSignal, a row.
 * PendingSignalConsumer hands each to the application as if it had been told
 * here, then deletes it: opening, reopening and alerting an incident stay
 * written once, in IncidentService.
 *
 * Exported with its table and columns (assets/data/entity/pending_signal.json):
 * wexample-remote-orm writes it through the entity it generates from it.
 */
#[ORM\Entity(repositoryClass: PendingSignalRepository::class)]
#[ORM\Table(name: 'monitoring_pending_signal')]
#[ORM\Index(name: 'monitoring_pending_signal_occurred', columns: ['occurred_at'])]
#[PseudocodeExport(inherited: true)]
class PendingSignal extends AbstractEntity
{
    #[ORM\Column(name: 'remote_key', type: Types::STRING, length: 128)]
    private string $remoteKey;

    /**
     * failure, anomaly or recovery (php-remote's RemoteSignalKind).
     */
    #[ORM\Column(type: Types::STRING, length: 16)]
    private string $kind;

    #[ORM\Column(type: Types::STRING, length: 128)]
    private string $code;

    #[ORM\Column(type: Types::TEXT)]
    private string $message = '';

    /**
     * @var array<string, scalar|null>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $context = [];

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $fingerprint = null;

    /**
     * UTC.
     */
    #[ORM\Column(name: 'occurred_at', type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $occurredAt;

    public function getRemoteKey(): string
    {
        return $this->remoteKey;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function getContext(): array
    {
        return $this->context;
    }

    public function getFingerprint(): ?string
    {
        return $this->fingerprint;
    }

    public function getOccurredAt(): DateTimeImmutable
    {
        // Written in UTC, read back by Doctrine in the server's own zone: the same wall time, said in UTC again.
        return new DateTimeImmutable($this->occurredAt->format('Y-m-d H:i:s.u'), new DateTimeZone('UTC'));
    }
}
