<?php

namespace FriendsOfREDAXO\Builder\Content;

use FriendsOfREDAXO\Builder\Core\Platform;

use function in_array;
use function is_array;
use function is_string;

/**
 * Tunes = settings of a block that are not content: section, container, background, spacing.
 *
 * Like fluid they are stored next to `data` in `tunes`. Templates do not need to care: they receive all values
 * merged in `$elementData`.
 */
final class Tunes
{
    /** Standard tune fields (section/container fields of builder and klxm_elements, spacing) */
    public const NAMES = [
        'enable_section',
        'enable_container',
        'section_bg',
        'section_bg_image',
        'section_padding',
        'section_light',
        'container_width',
        'margin_top',
        'margin_bottom',
        'spacing_top',
        'spacing_bottom',
    ];

    /**
     * Tune field names of an element definition: the explicit list `tunes`, otherwise the standard names
     * (EP BUILDER_TUNES) that exist in its fields.
     *
     * @param array<string, mixed> $config
     * @return list<string>
     */
    public static function of(array $config): array
    {
        $fields = is_array($config['fields'] ?? null) ? $config['fields'] : [];

        if (is_array($config['tunes'] ?? null)) {
            $names = [];
            foreach ($config['tunes'] as $name) {
                if (is_string($name) && '' !== $name) {
                    $names[] = $name;
                }
            }

            return array_values(array_unique($names));
        }

        $standard = (array) Platform::extension('BUILDER_TUNES', self::NAMES);
        $names = [];
        foreach (array_keys($fields) as $name) {
            if (in_array((string) $name, $standard, true)) {
                $names[] = (string) $name;
            }
        }

        return $names;
    }
}
