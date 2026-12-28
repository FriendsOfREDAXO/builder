<?php

namespace FriendsOfREDAXO\Builder\Command;

use FriendsOfREDAXO\Builder\Content\Migration;
use FriendsOfREDAXO\Builder\Content\ModuleMigration;
use rex_console_command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * console builder:migrate [--dry-run] [--modules [--target=yfcb_builder] [--framework=uikit]]
 *
 * - rewrites builder content (YForm fields and builder module slices) to block format 2
 * - with --modules: converts slices of single modules (builder 1.x) into builder module slices
 */
final class MigrateCommand extends rex_console_command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Rewrites stored builder content to block format 2 (uid, module, data, tunes)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count, do not write')
            ->addOption('framework', null, InputOption::VALUE_REQUIRED, 'Framework of the builder module created by --modules (default: the one of the single modules)')
            ->addOption('modules', null, InputOption::VALUE_NONE, 'Convert single modules (builder 1.x) into the builder module')
            ->addOption('target', null, InputOption::VALUE_REQUIRED, 'Key of the builder module for --modules (created if missing)', 'yfcb_builder');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $errors = 0;

        $rows = [];
        foreach (Migration::run($dryRun) as $entry) {
            $rows[] = [$entry['table'], $entry['field'], $entry['rows'], $entry['changed'], $entry['errors']];
            $errors += $entry['errors'];
        }
        $slices = ModuleMigration::migrateBuilderSlices($dryRun);
        $rows[] = ['article_slice', 'builder module', $slices['slices'], $slices['changed'], 0];
        $io->table(['Table', 'Field', 'Block lists', $dryRun ? 'Would change' : 'Changed', 'Errors'], $rows);

        if ((bool) $input->getOption('modules')) {
            $singles = ModuleMigration::singleModules();
            if ([] === $singles) {
                $io->note('No single modules found.');
            } else {
                $target = $input->getOption('target');
                $target = is_string($target) && '' !== $target ? $target : 'yfcb_builder';
                $frameworks = array_values(array_unique(array_map(static fn (array $m): string => $m['framework'], $singles)));
                $framework = $input->getOption('framework');
                $framework = is_string($framework) && '' !== $framework ? $framework : (1 === count($frameworks) ? $frameworks[0] : '');
                if ($dryRun) {
                    $io->table(['Module', 'Element', 'Slot', 'Framework', 'Slices'], array_map(static fn (array $m) => [$m['key'] ?: $m['name'], $m['element'], $m['slot'], $m['framework'], $m['slices']], $singles));
                    $io->note('Would convert these slices into the builder module "' . $target . '"' . ('' !== $framework ? ' (framework ' . $framework . ').' : '.'));
                }
                if ('' === $framework) {
                    $io->error('The single modules use different frameworks (' . implode(', ', $frameworks) . '). Choose one with --framework.');

                    return 1;
                }
                if (!$dryRun) {
                    $targetId = ModuleMigration::ensureBuilderModule($target, 'Builder', $framework);
                    $rows = [];
                    foreach (ModuleMigration::migrateSingleModules($targetId, false) as $entry) {
                        $rows[] = [$entry['module'], $entry['element'], $entry['slices'], $entry['changed'], $entry['errors']];
                        $errors += $entry['errors'];
                    }
                    $io->table(['Module', 'Element', 'Slices', 'Converted', 'Errors'], $rows);
                    $io->note('The single modules stay in place (now unused); delete them in the module list when everything looks fine.');
                }
            }
        }

        if ($errors > 0) {
            $io->warning('Some values could not be migrated; they stay unchanged.');

            return 1;
        }

        $io->success($dryRun ? 'Dry run finished.' : 'Builder content migrated.');

        return 0;
    }
}
