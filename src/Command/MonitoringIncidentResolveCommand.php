<?php

namespace Wexample\SymfonyMonitoring\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\SymfonyMonitoring\Entity\Incident;
use Wexample\SymfonyMonitoring\Repository\IncidentRepository;
use Wexample\SymfonyMonitoring\Service\IncidentService;

/**
 * Resolves incidents from the command line, as the screen does — through
 * IncidentService, so their history and the event about them follow —, with
 * no one as their author: those of a heartbeat or a remote renamed or removed,
 * which nothing will ever recover, in a deployment or by hand.
 */
#[AsCommand(name: 'monitoring:incident:resolve', description: 'Resolve incidents, by id or every active one of a source.')]
class MonitoringIncidentResolveCommand extends Command
{
    public function __construct(
        private readonly IncidentService $incidents,
        private readonly IncidentRepository $repository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('ids', InputArgument::OPTIONAL | InputArgument::IS_ARRAY, 'The incidents to resolve')
            ->addOption('source', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Every active incident of this source key (`app:import:portraits`, `wikimedia_commons`)')
            ->addOption('note', null, InputOption::VALUE_REQUIRED, 'Why, kept with the decision');
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);
        /** @var array<string, Incident> $targets */
        $targets = [];

        foreach ($input->getArgument('ids') as $id) {
            $incident = $this->repository->find($id);

            if (null === $incident) {
                $io->error(sprintf('No incident "%s".', $id));

                return Command::FAILURE;
            }

            $targets[(string) $incident->getId()] = $incident;
        }

        foreach ($input->getOption('source') as $sourceKey) {
            foreach ($this->repository->findActiveBySourceKey($sourceKey) as $incident) {
                $targets[(string) $incident->getId()] = $incident;
            }
        }

        if ([] === $targets) {
            $io->note('Nothing to resolve.');

            return Command::SUCCESS;
        }

        foreach ($targets as $incident) {
            $this->incidents->resolve($incident, null, $input->getOption('note'));
            $io->writeln(sprintf('Resolved: %s %s %s.', $incident->getSourceKey(), $incident->getCode(), $incident->getId()));
        }

        return Command::SUCCESS;
    }
}
