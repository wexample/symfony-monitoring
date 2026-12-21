<?php

namespace Wexample\SymfonyMonitoring\Repository;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyMonitoring\Entity\PendingSignal;
use Wexample\SymfonyMonitoring\Entity\Traits\Manipulator\PendingSignalEntityManipulatorTrait;

/**
 * The signals waiting, written by another process; read and deleted by
 * PendingSignalConsumer.
 *
 * @method PendingSignal|null find($id, $lockMode = null, $lockVersion = null)
 */
class PendingSignalRepository extends AbstractRepository
{
    use PendingSignalEntityManipulatorTrait;

    /**
     * The oldest first: a recovery is read after the failure it closes.
     *
     * @return list<PendingSignal>
     */
    public function findOldest(int $limit): array
    {
        return $this->createQueryBuilder('signal')
            ->orderBy('signal.occurredAt', 'ASC')
            ->addOrderBy('signal.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
