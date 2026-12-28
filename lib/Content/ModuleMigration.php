<?php

namespace FriendsOfREDAXO\Builder\Content;

use rex;
use rex_article_cache;
use rex_extension_point;
use rex_sql;
use Throwable;

use function html_entity_decode;
use function is_array;
use function is_numeric;
use function is_string;
use function json_decode;
use function preg_match;
use function str_starts_with;
use function substr;
use function trim;

/**
 * Builder content in article slices.
 *
 * - builder modules: modules whose input calls Module::createWithValue()/ModuleBuilder::create(); the block list is
 *   stored in one REX_VALUE slot, since 2.0 always in format 2 ({uid, module, online, data, tunes})
 * - single modules (builder 1.x, one module per element): no longer supported, their slices are converted into
 *   builder module slices with one block
 */
final class ModuleMigration
{
    /** module code that refers to the builder class (generated code: `use FriendsOfREDAXO\Builder\Module;`) */
    private const BUILDER_NAMESPACE = '~FriendsOfREDAXO\\\\+Builder\\\\+(?:Module|ModuleBuilder)\\b~i';

    /** @var array<int, int>|null module id => slot */
    private static ?array $builderModules = null;

    /**
     * Builder modules with their REX_VALUE slot.
     *
     * @return array<int, int> module id => slot
     */
    public static function builderModules(): array
    {
        if (null !== self::$builderModules) {
            return self::$builderModules;
        }
        self::$builderModules = [];
        try {
            $rows = rex_sql::factory()->getArray('SELECT `id`, `input` FROM ' . rex::getTable('module') . ' WHERE `input` LIKE ? OR `input` LIKE ?', ['%createWithValue(%', '%ModuleBuilder::create(%']);
        } catch (Throwable) {
            return self::$builderModules;
        }
        foreach ($rows as $row) {
            $input = (string) $row['input'];
            if (!preg_match(self::BUILDER_NAMESPACE, $input) || !preg_match('/(?<![A-Za-z0-9_])(?:Module::createWithValue|ModuleBuilder::create)\(\s*(\d+)/', $input, $m)) {
                continue;
            }
            $slot = (int) $m[1];
            self::$builderModules[(int) $row['id']] = $slot >= 1 && $slot <= 20 ? $slot : 1;
        }

        return self::$builderModules;
    }

    /**
     * Single modules of builder 1.x.
     *
     * @return list<array{id: int, key: string, name: string, element: string, slot: int, framework: string, slices: int}>
     */
    public static function singleModules(): array
    {
        try {
            $rows = rex_sql::factory()->getArray(
                'SELECT m.`id`, m.`key`, m.`name`, m.`input`, m.`output`, (SELECT COUNT(*) FROM ' . rex::getTable('article_slice') . ' s WHERE s.module_id = m.id) AS slices
                 FROM ' . rex::getTable('module') . ' m WHERE m.`input` LIKE ? OR m.`input` LIKE ?',
                ['%Module::createByValueId(%', '%Module::create(%'],
            );
        } catch (Throwable) {
            return [];
        }
        $modules = [];
        foreach ($rows as $row) {
            $input = (string) $row['input'];
            $code = $input . "\n" . (string) $row['output'];
            // only modules of builder 1.x: builder namespace and a call of Module::create…() (not SomethingModule::create())
            if (!preg_match(self::BUILDER_NAMESPACE, $code)) {
                continue;
            }
            $key = (string) $row['key'];
            $element = '';
            $slot = 1;
            if (preg_match('/(?<![A-Za-z0-9_])Module::createByValueId\(\s*[\'"]([A-Za-z0-9_-]+)[\'"]\s*(?:,\s*(\d+))?/', $input, $m)) {
                $element = $m[1];
                $slot = (int) ($m[2] ?? 1);
            } elseif (preg_match('/(?<![A-Za-z0-9_])Module::create\(\s*[\'"]([A-Za-z0-9_-]+)[\'"]/', $input, $m)) {
                $element = $m[1];
                if (preg_match('/(?<![A-Za-z0-9_])Module::create\(\s*[\'"][A-Za-z0-9_-]+[\'"]\s*,[^,]*,\s*[\'"][a-z0-9]+[\'"]\s*,\s*(\d+)/i', $input, $s2)) {
                    $slot = (int) $s2[1];
                }
            }
            if ('' === $element) {
                continue;
            }
            $framework = preg_match('/(?<![A-Za-z0-9_])Module::create(?:ByValueId)?\([^;]*?[\'"](uikit3?|bootstrap5?|plain)[\'"]/i', $code, $f) ? strtolower($f[1]) : 'uikit';
            $modules[] = [
                'id' => (int) $row['id'],
                'key' => $key,
                'name' => (string) $row['name'],
                'element' => $element,
                'slot' => $slot >= 1 && $slot <= 20 ? $slot : 1,
                'framework' => $framework,
                'slices' => (int) $row['slices'],
            ];
        }

        return $modules;
    }

    /**
     * EP SLICE_ADDED / SLICE_UPDATED: the editor posts format 1, store format 2.
     *
     * @param rex_extension_point<mixed> $ep
     */
    public static function onSliceSaved(rex_extension_point $ep): mixed
    {
        $sliceId = $ep->getParam('slice_id');
        $moduleId = $ep->getParam('module_id');
        $sliceId = is_numeric($sliceId) ? (int) $sliceId : 0;
        $moduleId = is_numeric($moduleId) ? (int) $moduleId : 0;
        $slot = self::builderModules()[$moduleId] ?? 0;
        if ($sliceId > 0 && $slot > 0) {
            self::normalizeSlice($sliceId, $slot);
        }

        return $ep->getSubject();
    }

    /**
     * Rewrites the block list of one slice to format 2. Returns true when the value was changed.
     */
    public static function normalizeSlice(int $sliceId, int $slot, bool $dryRun = false): bool
    {
        $column = 'value' . $slot;
        $sql = rex_sql::factory();
        $sql->setQuery('SELECT ' . $sql->escapeIdentifier($column) . ' AS v FROM ' . rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId]);
        if (1 !== $sql->getRows()) {
            return false;
        }
        $value = (string) $sql->getValue('v');
        if (!str_starts_with(trim($value), '[')) {
            return false;
        }
        $migrated = BlockData::encode(BlockData::decode($value));
        if ($migrated === $value || '[]' === $migrated && '[]' !== trim($value)) {
            return false;
        }
        if (!$dryRun) {
            $update = rex_sql::factory();
            $update->setTable(rex::getTable('article_slice'));
            $update->setWhere(['id' => $sliceId]);
            $update->setValue($column, $migrated);
            $update->update();
        }

        return true;
    }

    /**
     * Format 2 for all builder module slices.
     *
     * @return array{slices: int, changed: int}
     */
    public static function migrateBuilderSlices(bool $dryRun = false): array
    {
        $report = ['slices' => 0, 'changed' => 0];
        foreach (self::builderModules() as $moduleId => $slot) {
            $ids = rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ?', [$moduleId]);
            foreach ($ids as $row) {
                ++$report['slices'];
                if (self::normalizeSlice((int) $row['id'], $slot, $dryRun)) {
                    ++$report['changed'];
                }
            }
        }

        return $report;
    }

    /**
     * Converts the slices of single modules (builder 1.x) into slices of the builder module $targetModuleId:
     * the flat element data becomes a list with one block, stored in the slot of the builder module.
     *
     * @return list<array{module: string, element: string, slices: int, changed: int, errors: int}>
     */
    public static function migrateSingleModules(int $targetModuleId, bool $dryRun = false): array
    {
        $targetSlot = self::builderModules()[$targetModuleId] ?? 0;
        if ($targetSlot < 1) {
            return [];
        }
        $report = [];
        foreach (self::singleModules() as $module) {
            $entry = ['module' => $module['key'] ?: $module['name'], 'element' => $module['element'], 'slices' => 0, 'changed' => 0, 'errors' => 0];
            $column = 'value' . $module['slot'];
            $rows = rex_sql::factory()->getArray('SELECT id, article_id, clang_id, ' . $column . ' AS v FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ?', [$module['id']]);
            foreach ($rows as $row) {
                ++$entry['slices'];
                $raw = is_string($row['v']) ? $row['v'] : '';
                $data = json_decode(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
                if ('' !== trim($raw) && !is_array($data)) {
                    ++$entry['errors'];
                    continue;
                }
                $blocks = BlockData::decode([['type' => $module['element'], 'online' => true, 'data' => is_array($data) ? $data : []]]);
                $value = BlockData::encode($blocks);
                ++$entry['changed'];
                if ($dryRun) {
                    continue;
                }
                try {
                    $update = rex_sql::factory();
                    $update->setTable(rex::getTable('article_slice'));
                    $update->setWhere(['id' => (int) $row['id']]);
                    $update->setValue('module_id', $targetModuleId);
                    if ($column !== 'value' . $targetSlot) {
                        $update->setValue($column, '');
                    }
                    $update->setValue('value' . $targetSlot, $value);
                    $update->update();
                    rex_article_cache::delete((int) $row['article_id'], (int) $row['clang_id']);
                } catch (Throwable) {
                    ++$entry['errors'];
                    --$entry['changed'];
                }
            }
            $report[] = $entry;
        }

        return $report;
    }

    /**
     * Finds or creates the builder module with this key. Returns its id.
     */
    public static function ensureBuilderModule(string $key = 'yfcb_builder', string $name = 'Builder', string $framework = 'uikit', int $slot = 1): int
    {
        $sql = rex_sql::factory();
        $sql->setQuery('SELECT id FROM ' . rex::getTable('module') . ' WHERE `key` = ?', [$key]);
        if (1 === $sql->getRows()) {
            return (int) $sql->getValue('id');
        }
        $insert = rex_sql::factory();
        $insert->setTable(rex::getTable('module'));
        $insert->setValue('key', $key);
        $insert->setValue('name', $name);
        $insert->setValue('input', ModuleCode::input($framework, $slot));
        $insert->setValue('output', ModuleCode::output($framework, $slot));
        $insert->addGlobalCreateFields();
        $insert->addGlobalUpdateFields();
        $insert->insert();
        self::$builderModules = null;

        return (int) $insert->getLastId();
    }
}
