<?php

namespace Wexample\SymfonyMonitoring\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonyCheck\Enum\Severity;
use Wexample\SymfonyMonitoring\Class\IncidentSource;
use Wexample\SymfonyMonitoring\Enum\IncidentStatus;
use Wexample\SymfonyMonitoring\Service\IncidentPurgeService;
use Wexample\SymfonyMonitoring\Service\IncidentRetentionPolicy;
use Wexample\SymfonyMonitoring\Service\IncidentService;
use Wexample\SymfonyMonitoring\Tests\Fixtures\App\RetentionAppKernel;
use Wexample\SymfonyRetention\Service\RetentionRunner;

/**
 * With symfony-retention in the application, the closed incidents expire in
 * its pass, as long after as this bundle's own setting says.
 */
class IncidentRetentionTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return RetentionAppKernel::class;
    }

    public function testClosedIncidentsExpireInThePassOfEveryRetention(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        /** @var IncidentService $incidents */
        $incidents = self::getContainer()->get('test.incident_service');
        $incidents->raise(IncidentSource::remote('old'), 'down', Severity::Error, 'Down.');
        $incidents->recover(IncidentSource::remote('old'), 'down');
        $incidents->raise(IncidentSource::remote('still'), 'down', Severity::Error, 'Down.');
        $entityManager->getConnection()->executeStatement("UPDATE monitoring_incident SET status_changed_at = '2020-01-01 00:00:00', first_seen_at = '2020-01-01 00:00:00'");

        $result = self::getContainer()->get(RetentionRunner::class)->apply(IncidentRetentionPolicy::KEY);

        $this->assertSame(1, $result->expired);
        $this->assertSame(180, $result->retention->d);
        $this->assertSame(1, self::getContainer()->get('test.incident_repository')->countByStatuses([IncidentStatus::Open]));
    }

    public function testKeepingThemForGoodIsSaidWithZero(): void
    {
        $purge = new IncidentPurgeService(self::getContainer()->get(EntityManagerInterface::class), 0);

        $this->assertNull($purge->getRetentionDays());
        $this->assertNull($purge->purge());
        $this->assertNull(new IncidentRetentionPolicy($purge)->getRetention());
    }
}
