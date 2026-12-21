<?php

namespace Wexample\SymfonyMonitoring\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\UuidV7;
use Wexample\SymfonyCheck\Enum\Severity;
use Wexample\SymfonyMonitoring\Class\IncidentSource;
use Wexample\SymfonyMonitoring\Entity\Incident;
use Wexample\SymfonyMonitoring\Entity\PendingSignal;
use Wexample\SymfonyMonitoring\Enum\IncidentStatus;
use Wexample\SymfonyMonitoring\Tests\Fixtures\App\Entity\Member;

/**
 * Signals another process left in the table, as wexample-remote-orm writes
 * them — rows, not entities of this application —, turned into incidents.
 */
class PendingSignalTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->entityManager->persist(new Member('admin@app.test', ['ROLE_ADMIN']));
        $this->entityManager->flush();
    }

    private function leave(
        string $kind,
        string $code,
        string $message,
        string $at,
        array $context = [],
        ?string $fingerprint = null
    ): void {
        $occurredAt = new DateTimeImmutable($at, new DateTimeZone('UTC'));

        // As a Python process writes it: through the connection, in UTC.
        $this->entityManager->getConnection()->insert('monitoring_pending_signal', [
            'id' => (new UuidV7(UuidV7::generate($occurredAt)))->toBinary(),
            'remote_key' => 'tabpfn',
            'kind' => $kind,
            'code' => $code,
            'message' => $message,
            'context' => json_encode($context),
            'fingerprint' => $fingerprint,
            'occurred_at' => $occurredAt->format('Y-m-d H:i:s.u'),
        ]);
    }

    private function consume(): string
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('monitoring:signals:consume'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        return $tester->getDisplay();
    }

    private function incident(string $code): ?Incident
    {
        return $this->entityManager->getRepository(Incident::class)->findOneBy([
            'fingerprint' => IncidentSource::remote('tabpfn')->fingerprint($code),
        ]);
    }

    public function testASignalLeftByAnotherProcessIsAnIncidentLikeAnyOther(): void
    {
        $this->leave('failure', 'call_failed', 'HTTP 503 returned by api.priorlabs.ai.', '-2 minutes', ['exception' => 'GatewayError']);
        $this->leave('anomaly', 'model_unknown', 'A model of no known family.', '-1 minute');

        $this->assertStringContainsString('2 signals handed over.', $this->consume());

        $failure = $this->incident('call_failed');
        $this->assertSame(IncidentStatus::Open, $failure->getStatus());
        $this->assertSame(Severity::Error, $failure->getSeverity());
        $this->assertSame('HTTP 503 returned by api.priorlabs.ai.', $failure->getMessage());
        $this->assertSame(Severity::Warning, $this->incident('model_unknown')->getSeverity());
        // Read once: nothing is left waiting.
        $this->assertSame(0, $this->entityManager->getRepository(PendingSignal::class)->count([]));
        $this->assertStringContainsString('0 signals handed over.', $this->consume());
    }

    public function testARecoveryIsReadAfterTheFailureItCloses(): void
    {
        // Written in the other order: read by when they happened.
        $this->leave('recovery', 'call_failed', '', '-1 minute');
        $this->leave('failure', 'call_failed', 'Timeout.', '-3 minutes');

        $this->consume();

        $this->assertSame(IncidentStatus::Resolved, $this->incident('call_failed')->getStatus());
    }

    public function testASignalNoKindNamesIsDroppedWithoutHoldingTheOthersBack(): void
    {
        $this->leave('panic', 'call_failed', 'Unknown kind.', '-2 minutes');
        $this->leave('failure', 'down', 'No answer.', '-1 minute');

        $this->assertStringContainsString('1 signals handed over.', $this->consume());

        $this->assertNull($this->incident('call_failed'));
        $this->assertNotNull($this->incident('down'));
        $this->assertSame(0, $this->entityManager->getRepository(PendingSignal::class)->count([]));
    }
}
