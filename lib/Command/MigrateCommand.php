<?php

namespace FriendsOfREDAXO\Builder\Command;

use FriendsOfREDAXO\Builder\Content\Migration;
use rex_console_command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * console builder:migrate [--dry-run] – rewrites builder content to block format 2.
 */
final class MigrateCommand extends rex_console_command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Rewrites stored builder content to block format 2 (uid, module, data, tunes)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count, do not write');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        $rows = [];
        $errors = 0;
        foreach (Migration::run($dryRun) as $entry) {
            $rows[] = [$entry['table'], $entry['field'], $entry['rows'], $entry['changed'], $entry['errors']];
            $errors += $entry['errors'];
        }

        $io->table(['Table', 'Field', 'Block lists', $dryRun ? 'Would change' : 'Changed', 'Errors'], $rows);

        if ($errors > 0) {
            $io->warning('Some values could not be migrated; they stay in format 1 and are still read.');

            return 1;
        }

        $io->success($dryRun ? 'Dry run finished.' : 'Builder content migrated.');

        return 0;
    }
}
