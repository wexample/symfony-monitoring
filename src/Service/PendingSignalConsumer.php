<?php

namespace Wexample\SymfonyMonitoring\Service;

use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Wexample\PhpRemote\Class\RemoteSignal;
use Wexample\PhpRemote\Enum\RemoteSignalKind;
use Wexample\SymfonyMonitoring\Entity\PendingSignal;
use Wexample\SymfonyMonitoring\Repository\PendingSignalRepository;

/**
 * Hands each signal another process left (PendingSignal) to the application,
 * as a RemoteSignal dispatched here — what RemoteSignalSubscriber turns into
 * an incident, as it does the signals of this process —, the oldest first,
 * and deletes it. Not logged again: the process that told it logged it.
 *
 * A signal that cannot be read — a kind no RemoteSignalKind names — or whose
 * handling fails is logged and deleted all the same: one bad row must not
 * hold every other one back, at each run, for good.
 */
final readonly class PendingSignalConsumer
{
    /** What one run reads at most: what is left waits for the next. */
    public const int BATCH_SIZE = 500;

    public function __construct(
        private PendingSignalRepository $signals,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $dispatcher,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return int how many were handed over
     */
    public function consume(int $limit = self::BATCH_SIZE): int
    {
        $handed = 0;

        foreach ($this->signals->findOldest($limit) as $pending) {
            if ($this->handOver($pending)) {
                ++$handed;
            }

            $this->entityManager->remove($pending);
            $this->entityManager->flush();
        }

        return $handed;
    }

    private function handOver(PendingSignal $pending): bool
    {
        $kind = RemoteSignalKind::tryFrom($pending->getKind());

        if (null === $kind) {
            $this->logger->error('A signal of remote "{remote}" has no kind this application knows: {kind}.', [
                'remote' => $pending->getRemoteKey(),
                'kind' => $pending->getKind(),
            ]);

            return false;
        }

        try {
            $this->dispatcher->dispatch(new RemoteSignal(
                $pending->getRemoteKey(),
                $kind,
                $pending->getCode(),
                $pending->getMessage(),
                $pending->getContext(),
                $pending->getFingerprint(),
                $pending->getOccurredAt(),
            ));
        } catch (Throwable $exception) {
            $this->logger->error('A signal of remote "{remote}" could not be handled: {message}', [
                'remote' => $pending->getRemoteKey(),
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            return false;
        }

        return true;
    }
}
