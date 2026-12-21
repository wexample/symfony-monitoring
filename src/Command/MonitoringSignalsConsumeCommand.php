<?php

namespace Wexample\SymfonyMonitoring\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;
use Wexample\SymfonyMonitoring\Service\PendingSignalConsumer;

/**
 * The signals another process left, handed to the application every minute
 * on the Scheduler — or by hand.
 */
#[AsCommand(name: 'monitoring:signals:consume', description: 'Turn the signals another process left into incidents.')]
#[AsPeriodicTask('1 minute')]
class MonitoringSignalsConsumeCommand extends Command
{
    public function __construct(
        private readonly PendingSignalConsumer $consumer,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $output->writeln(sprintf('%d signals handed over.', $this->consumer->consume()));

        return Command::SUCCESS;
    }
}
