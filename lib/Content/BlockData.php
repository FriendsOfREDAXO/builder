<?php

namespace FriendsOfREDAXO\Builder\Content;

use FriendsOfREDAXO\Builder\Element\Catalog;

use function array_key_exists;
use function in_array;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Blocks as data – the stored format of a builder field, close to fluid's BlockData:
 *
 *     [{"uid":"k3h9x2m1qa","module":"starter_text","online":true,"data":{"headline":"…","text":"…"},"tunes":{"enable_section":"1"}}]
 *
 * - `module` = element key, `data` = content fields, `tunes` = section/container/spacing (see Tunes)
 * - nested blocks (element „Spalten“) stay in `data.columns` as list of block lists
 * - the format of builder 1.x (`{id, type, online, data}`) is still read; `builder:migrate` rewrites it
 *
 * The editor keeps working with the flat 1.x shape (toEditor()/fromEditor()), templates receive data and tunes merged.
 */
final class BlockData
{
    private const UID_PATTERN = '~^[A-Za-z0-9_-]{1,64}$~';

    /** elements whose `data.columns` holds nested block lists (one list per column) */
    public const NESTING_ELEMENTS = ['columns'];

    /**
     * Nested block lists in `data.columns` (one list per column) – only for nesting elements and only when every
     * column is a list of blocks; null otherwise (a field `columns` of another element stays untouched).
     *
     * @param array<mixed> $data
     * @return list<list<array<mixed>>>|null
     */
    public static function nestedColumns(mixed $module, array $data): ?array
    {
        if (!is_string($module) || !in_array($module, self::NESTING_ELEMENTS, true) || !isset($data['columns']) || !is_array($data['columns'])) {
            return null;
        }
        $columns = [];
        foreach ($data['columns'] as $column) {
            if (!is_array($column) || !array_is_list($column)) {
                return null;
            }
            $blocks = [];
            foreach ($column as $block) {
                if (!is_array($block) || !(isset($block['module']) || isset($block['type']))) {
                    return null;
                }
                $blocks[] = $block;
            }
            $columns[] = $blocks;
        }

        return $columns;
    }

    /**
     * Normalized list of blocks (format 2) from a stored value (format 1 or 2, JSON string or array).
     *
     * @return list<array{uid: string, module: string, online: bool, data: array<string, mixed>, tunes: array<string, mixed>}>
     */
    public static function decode(mixed $value): array
    {
        $list = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($list) || !array_is_list($list)) {
            return [];
        }

        $blocks = [];
        foreach ($list as $item) {
            $block = is_array($item) ? self::block($item) : null;
            if (null !== $block) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * JSON of a block list in format 2.
     *
     * @param list<array<string, mixed>> $blocks
     */
    public static function encode(array $blocks): string
    {
        return (string) json_encode(self::export($blocks), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** true if the value holds at least one block in the format of builder 1.x */
    public static function isLegacy(mixed $value): bool
    {
        $list = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($list)) {
            return false;
        }
        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!array_key_exists('module', $item) && array_key_exists('type', $item)) {
                return true;
            }
            $itemData = is_array($item['data'] ?? null) ? $item['data'] : [];
            foreach (self::nestedColumns($item['module'] ?? $item['type'] ?? null, $itemData) ?? [] as $column) {
                if (self::isLegacy($column)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Rewrites a stored value to format 2 (unchanged if it is no block list) */
    public static function migrate(string $value): string
    {
        $trimmed = trim($value);
        if ('' === $trimmed || !str_starts_with($trimmed, '[')) {
            return $value;
        }
        $list = json_decode($trimmed, true);
        if (!is_array($list)) {
            return $value;
        }

        return self::encode(self::decode($list));
    }

    /**
     * Flat shape for the editor and for code written for builder 1.x: `{id, type, online, data}` with tunes merged into data.
     *
     * @return list<array{id: string, type: string, online: bool, data: array<string, mixed>}>
     */
    public static function toEditor(mixed $value): array
    {
        $out = [];
        foreach (self::decode($value) as $block) {
            $data = self::values($block);
            $columns = self::nestedColumns($block['module'], $data);
            if (null !== $columns) {
                $data['columns'] = array_map(static fn (array $column): array => self::toEditor($column), $columns);
            }
            $out[] = ['id' => $block['uid'], 'type' => $block['module'], 'online' => $block['online'], 'data' => $data];
        }

        return $out;
    }

    /**
     * Block list (format 2) from what the editor posts (flat shape) – splits tunes from content per element.
     *
     * @return list<array{uid: string, module: string, online: bool, data: array<string, mixed>, tunes: array<string, mixed>}>
     */
    public static function fromEditor(mixed $value): array
    {
        return self::decode($value);
    }

    /**
     * All values of a block for templates: content and tunes merged.
     *
     * @param array<string, mixed> $block
     * @return array<string, mixed>
     */
    public static function values(array $block): array
    {
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        $tunes = is_array($block['tunes'] ?? null) ? $block['tunes'] : [];

        return [] === $tunes ? $data : array_replace($data, $tunes);
    }

    /** New block id like in fluid: 10 characters a–z/0–9 */
    public static function uid(): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $uid = '';
        for ($i = 0; $i < 10; ++$i) {
            $uid .= $chars[random_int(0, 35)];
        }

        return $uid;
    }

    /**
     * @param array<mixed> $item
     * @return array{uid: string, module: string, online: bool, data: array<string, mixed>, tunes: array<string, mixed>}|null
     */
    private static function block(array $item): ?array
    {
        $module = $item['module'] ?? $item['type'] ?? null;
        if (!is_string($module) || '' === $module) {
            return null;
        }

        $uid = $item['uid'] ?? $item['id'] ?? null;
        if (!is_string($uid) || 1 !== preg_match(self::UID_PATTERN, $uid)) {
            $uid = is_int($uid) ? (string) $uid : self::uid();
        }

        $online = $item['online'] ?? true;
        $online = !(false === $online || 0 === $online || '0' === $online || 'false' === $online);

        $data = is_array($item['data'] ?? null) ? $item['data'] : [];
        $tunes = is_array($item['tunes'] ?? null) ? $item['tunes'] : [];

        // Split tunes from content (format 1 and editor posts store them in data)
        $names = Catalog::tunes($module);
        foreach ($names as $name) {
            if (array_key_exists($name, $data)) {
                if (!array_key_exists($name, $tunes)) {
                    $tunes[$name] = $data[$name];
                }
                unset($data[$name]);
            }
        }

        $columns = self::nestedColumns($module, $data);
        if (null !== $columns) {
            $data['columns'] = array_map(static fn (array $column): array => self::decode($column), $columns);
        }

        return ['uid' => $uid, 'module' => $module, 'online' => $online, 'data' => $data, 'tunes' => $tunes];
    }

    /**
     * Blocks prepared for json_encode (empty data/tunes as objects, nested columns exported).
     *
     * @param array<mixed> $blocks
     * @return list<array<string, mixed>>
     */
    private static function export(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $columns = self::nestedColumns($block['module'] ?? null, $data);
            if (null !== $columns) {
                $data['columns'] = array_map(static fn (array $column): array => self::export($column), $columns);
            }
            $tunes = is_array($block['tunes'] ?? null) ? $block['tunes'] : [];
            $out[] = [
                'uid' => is_string($block['uid'] ?? null) && '' !== $block['uid'] ? $block['uid'] : self::uid(),
                'module' => is_string($block['module'] ?? null) ? $block['module'] : '',
                'online' => is_bool($block['online'] ?? null) ? $block['online'] : true,
                'data' => [] === $data ? new \stdClass() : $data,
                'tunes' => [] === $tunes ? new \stdClass() : $tunes,
            ];
        }

        return $out;
    }

    /**
     * Visible text of all online blocks (headlines and running text, through repeaters) – for search and teasers.
     */
    public static function text(mixed $value): string
    {
        $parts = [];
        $walk = static function (array $blocks) use (&$walk, &$parts): void {
            foreach ($blocks as $block) {
                if (!$block['online']) {
                    continue;
                }
                $columns = self::nestedColumns($block['module'], $block['data']);
                $nested = null !== $columns;
                $collect = static function (mixed $v) use (&$collect, &$parts, $nested): void {
                    if (is_string($v)) {
                        if (str_contains($v, '<') || preg_match('~\s~u', $v)) {
                            $plain = trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</li>', '</h'], [' <br', ' </p>', ' </li>', ' </h'], $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                            if ('' !== $plain) {
                                $parts[] = $plain;
                            }
                        }

                        return;
                    }
                    if (is_array($v)) {
                        foreach ($v as $k => $item) {
                            if (!$nested || 'columns' !== $k) {
                                $collect($item);
                            }
                        }
                    }
                };
                $collect($block['data']);
                foreach ($columns ?? [] as $column) {
                    $walk(self::decode($column));
                }
            }
        };
        $walk(self::decode($value));

        return implode(' ', $parts);
    }
}
