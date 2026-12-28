<?php

namespace FriendsOfREDAXO\Builder\Element;

use LogicException;
use ReflectionClass;

/**
 * Base class of an element defined in PHP (instead of a folder with config.php).
 *
 * Metadata comes from the attribute #[AsElement], the form from fields() / fieldGroups(). The output stays a plain
 * PHP template per framework in `path()/templates/{uikit|bootstrap|plain}.php`; it receives `$elementData` (all
 * values of the block, tunes included), `$block` (uid, module, data, tunes) and `$framework`.
 *
 * The field arrays are the same as in config.php (type, label, default, choices, visible_if, col …), so an existing
 * folder element becomes a class by moving the return array into fields().
 */
abstract class Element
{
    /** @var array<class-string, AsElement> */
    private static array $meta = [];

    /**
     * Fields of the form, keyed by field name.
     *
     * @return array<string, array<string, mixed>>
     */
    abstract public static function fields(): array;

    /**
     * Tabs of the form: ['content_tab' => ['label' => 'Inhalt', 'icon' => 'fa-file', 'fields' => ['title', …]], …]
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fieldGroups(): array
    {
        return [];
    }

    /**
     * Field names stored as tunes (section, container, spacing) instead of content – like fluid's `tunes`.
     * null = the standard names of Content\Tunes that exist in fields().
     *
     * @return list<string>|null
     */
    public static function tunes(): ?array
    {
        return null;
    }

    /**
     * Further config keys of the element (settings_modal, auto_close, allow_self_nesting, hidden …).
     *
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        return [];
    }

    /** false hides the element (e.g. a required addon or data source is missing) – like fluid's available() */
    public static function available(): bool
    {
        return true;
    }

    /** Folder of the element: templates/, lang/ and CSS (templates/{framework}.css) live here */
    public static function path(): string
    {
        $file = (new ReflectionClass(static::class))->getFileName();

        return false === $file ? '' : dirname($file);
    }

    final public static function meta(): AsElement
    {
        if (isset(self::$meta[static::class])) {
            return self::$meta[static::class];
        }

        $attributes = (new ReflectionClass(static::class))->getAttributes(AsElement::class);
        if ([] === $attributes) {
            throw new LogicException(static::class . ' needs the attribute #[AsElement].');
        }

        return self::$meta[static::class] = $attributes[0]->newInstance();
    }

    final public static function key(): string
    {
        return static::meta()->key;
    }

    /**
     * Element definition in the array form the editor and the renderer work with.
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        $meta = static::meta();
        $config = static::settings();
        $config['label'] = $meta->label;
        $config['icon'] = $meta->icon;
        $config['description'] = $meta->description;
        $config['version'] = $meta->version;
        $config['category'] = $meta->category;

        $groups = static::fieldGroups();
        if ([] !== $groups) {
            $config['field_groups'] = $groups;
        }
        $config['fields'] = static::fields();

        $tunes = static::tunes();
        if (null !== $tunes) {
            $config['tunes'] = $tunes;
        }

        return $config;
    }
}
