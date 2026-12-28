<?php

namespace FriendsOfREDAXO\Builder\Content;

use rex_addon;
use rex_sql;
use rex_yform_manager_field;
use Throwable;

use function is_string;

/**
 * Rewrites stored builder content from format 1 ({id, type, online, data}) to format 2 (fluid-like
 * {uid, module, online, data, tunes}) and removes Office markup (see OfficeCleaner). Runs in update.php and via `console builder:migrate`.
 *
 * Only YForm fields of type content_builder are touched; values that are no block list (legacy HTML, empty)
 * stay as they are. Format 1 is still read everywhere, so an interrupted run does no harm.
 */
final class Migration
{
    /**
     * @return list<array{table: string, field: string, rows: int, changed: int, errors: int}>
     */
    public static function run(bool $dryRun = false): array
    {
        if (!rex_addon::get('yform')->isAvailable() || !class_exists(rex_yform_manager_field::class)) {
            return [];
        }

        $report = [];
        $fields = rex_sql::factory()->getArray(
            'SELECT `table_name`, `name` FROM ' . rex_yform_manager_field::table() . ' WHERE `type_id` = "value" AND `type_name` = "content_builder"',
        );

        foreach ($fields as $field) {
            $table = (string) $field['table_name'];
            $column = (string) $field['name'];
            $entry = ['table' => $table, 'field' => $column, 'rows' => 0, 'changed' => 0, 'errors' => 0];

            try {
                $sql = rex_sql::factory();
                $rows = $sql->getArray(
                    'SELECT `id`, ' . $sql->escapeIdentifier($column) . ' AS v FROM ' . $sql->escapeIdentifier($table) . ' WHERE ' . $sql->escapeIdentifier($column) . ' LIKE ?',
                    ['[%'],
                );
            } catch (Throwable) {
                ++$entry['errors'];
                $report[] = $entry;
                continue;
            }

            foreach ($rows as $row) {
                ++$entry['rows'];
                $value = is_string($row['v']) ? $row['v'] : '';
                $legacy = BlockData::isLegacy($value);
                if (!$legacy && !OfficeCleaner::needsCleaning($value)) {
                    continue;
                }
                $migrated = BlockData::migrate($value);
                if (!$legacy && json_decode($migrated, true) == json_decode($value, true)) {
                    // format 2 without Office markup (the marker was ordinary text)
                    continue;
                }
                if ($migrated === $value || '[]' === $migrated && '[]' !== trim($value)) {
                    // never replace content with an empty list
                    ++$entry['errors'];
                    continue;
                }
                ++$entry['changed'];
                if ($dryRun) {
                    continue;
                }
                try {
                    $update = rex_sql::factory();
                    $update->setTable($table);
                    $update->setWhere(['id' => (int) $row['id']]);
                    $update->setValue($column, $migrated);
                    $update->update();
                } catch (Throwable) {
                    ++$entry['errors'];
                    --$entry['changed'];
                }
            }

            $report[] = $entry;
        }

        return $report;
    }
}
