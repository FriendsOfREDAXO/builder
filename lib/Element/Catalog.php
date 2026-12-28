<?php

namespace FriendsOfREDAXO\Builder\Element;

use FriendsOfREDAXO\Builder\Config\ElementModeResolver;
use FriendsOfREDAXO\Builder\Core\Platform;
use InvalidArgumentException;

use function in_array;
use function is_array;
use function is_dir;
use function is_file;

/**
 * The one place that knows which elements exist – for the editor, the output, the API and the module pages.
 *
 * Sources, in this order (the first source wins for a key):
 *   1. element classes (#[AsElement], registered with register() or via EP BUILDER_ELEMENTS)
 *   2. folders from EP BUILDER_ELEMENT_PATHS (`<path>/<key>/config.php`); without registered paths: project/elements
 *   3. the bundled elements of builder (only in mode „merge“ or as kept core elements)
 *
 * Elements that are not offered in the editor (e.g. bundled elements in mode „replace“) are still found by
 * path()/template(), so existing content keeps its output.
 */
final class Catalog
{
    /** Order in which the templates of an element are tried after the requested framework */
    public const TEMPLATE_FALLBACKS = ['plain', 'uikit', 'bootstrap'];

    /** @var list<class-string<Element>> */
    private static array $classes = [];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $all = null;

    /** @var array<string, string|null> */
    private static array $paths = [];

    /** @var array<string, bool> */
    private static array $loadedLangDirs = [];

    /**
     * Registers an element class (boot.php of the addon that ships it).
     *
     * @param class-string<Element> ...$classes
     */
    public static function register(string ...$classes): void
    {
        foreach ($classes as $class) {
            if (!is_subclass_of($class, Element::class)) {
                throw new InvalidArgumentException($class . ' must extend ' . Element::class . '.');
            }
            if (!in_array($class, self::$classes, true)) {
                self::$classes[] = $class;
            }
        }
        self::clear();
    }

    /**
     * All element classes: registered ones and those added by EP BUILDER_ELEMENTS.
     *
     * @return list<class-string<Element>>
     */
    public static function classes(): array
    {
        $classes = Platform::extension('BUILDER_ELEMENTS', self::$classes);
        $valid = [];
        foreach ((array) $classes as $class) {
            if (is_string($class) && is_subclass_of($class, Element::class) && !in_array($class, $valid, true)) {
                $valid[] = $class;
            }
        }

        return $valid;
    }

    /**
     * Every element the editor may offer, keyed by element key, as definition array
     * (label, icon, category, fields, field_groups, tunes … plus _source, _path, _addon, _class, key, type).
     * Filtered by the addon selection in the settings; not filtered by `hidden` or allowed_elements.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        if (null !== self::$all) {
            return self::$all;
        }

        $elements = [];

        foreach (self::classes() as $class) {
            $key = $class::key();
            if (isset($elements[$key])) {
                continue;
            }
            $path = $class::path();
            self::loadLang($path);
            if (!$class::available()) {
                continue;
            }
            $meta = $class::meta();
            $config = $class::config();
            $config['_source'] = 'class';
            $config['_class'] = $class;
            $config['_path'] = $path;
            $config['_addon'] = '' !== $meta->addon ? $meta->addon : ElementModeResolver::resolveAddonKeyByPath($path, 'custom');
            $elements[$key] = self::finish($config, $key);
        }

        foreach (ElementModeResolver::getCustomPaths() as $basePath) {
            foreach (self::folderKeys($basePath) as $key) {
                if (isset($elements[$key])) {
                    continue;
                }
                $config = self::folderConfig($basePath, $key, 'custom');
                if (null !== $config) {
                    $elements[$key] = $config;
                }
            }
        }

        $corePath = Platform::addonPath('elements/');
        $coreKeys = [];
        if (ElementModeResolver::shouldLoadBundledElements() && (bool) Platform::config('enable_demo_elements', true)) {
            $coreKeys = self::bundled();
        }
        foreach (array_unique([...$coreKeys, ...ElementModeResolver::getReplaceKeepCoreElements()]) as $key) {
            if (isset($elements[$key])) {
                continue;
            }
            $config = self::folderConfig($corePath, $key, 'demo');
            if (null !== $config) {
                $elements[$key] = $config;
            }
        }

        return self::$all = ElementModeResolver::filterElementsByEnabledAddons($elements);
    }

    /**
     * Definition of one element (also elements the editor does not offer, e.g. bundled ones in mode „replace“).
     *
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        $all = self::all();
        if (isset($all[$key])) {
            return $all[$key];
        }

        $path = self::path($key);
        if (null === $path) {
            return null;
        }

        return self::folderConfig(dirname($path) . '/', $key, 'fallback');
    }

    public static function has(string $key): bool
    {
        return null !== self::path($key);
    }

    /** Folder of an element (templates/, lang/), also for elements the editor does not offer */
    public static function path(string $key): ?string
    {
        if ('' === $key || str_contains($key, '/') || str_contains($key, '\\') || str_contains($key, '..')) {
            return null;
        }
        if (array_key_exists($key, self::$paths)) {
            return self::$paths[$key];
        }

        foreach (self::classes() as $class) {
            if ($class::key() === $key) {
                return self::$paths[$key] = $class::path();
            }
        }

        $candidates = [];
        foreach ((array) Platform::extension('BUILDER_ELEMENT_PATHS', []) as $customPath) {
            if (is_string($customPath) && '' !== $customPath) {
                $candidates[] = rtrim($customPath, '/\\') . '/' . $key;
            }
        }
        if (Platform::addonAvailable('project')) {
            $candidates[] = Platform::addonPath('elements/' . $key, 'project');
        }
        $candidates[] = Platform::dataPath('elements/' . $key);
        $candidates[] = Platform::addonPath('elements/' . $key);

        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                return self::$paths[$key] = $candidate;
            }
        }

        return self::$paths[$key] = null;
    }

    /**
     * Folders of every element that can be found (classes, registered paths, project, data, builder), keyed by element key –
     * also elements the editor does not offer. Used for element CSS.
     *
     * @return array<string, string>
     */
    public static function paths(): array
    {
        $resolved = [];
        foreach (self::classes() as $class) {
            $resolved[$class::key()] ??= $class::path();
        }

        $sources = [];
        foreach ((array) Platform::extension('BUILDER_ELEMENT_PATHS', []) as $customPath) {
            if (is_string($customPath) && '' !== $customPath) {
                $sources[] = rtrim($customPath, '/\\');
            }
        }
        if (Platform::addonAvailable('project')) {
            $sources[] = rtrim(Platform::addonPath('elements', 'project'), '/\\');
        }
        $sources[] = rtrim(Platform::dataPath('elements'), '/\\');
        $sources[] = rtrim(Platform::addonPath('elements'), '/\\');

        foreach ($sources as $source) {
            if (!is_dir($source)) {
                continue;
            }
            foreach (scandir($source) ?: [] as $entry) {
                if ('.' !== $entry[0] && is_dir($source . '/' . $entry)) {
                    $resolved[$entry] ??= $source . '/' . $entry;
                }
            }
        }
        ksort($resolved);

        return $resolved;
    }

    /**
     * Every element that can be found, offered in the editor or not (module pages, demo, settings),
     * keyed by element key. `_addon` = shipping addon ('builder' for the bundled ones).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function everything(): array
    {
        $all = self::all();
        $elements = [];
        foreach (self::paths() as $key => $path) {
            if (isset($all[$key])) {
                $elements[$key] = $all[$key];
                continue;
            }
            $config = self::folderConfig(dirname($path) . '/', $key, str_starts_with($path, Platform::addonPath('elements')) ? 'demo' : 'custom');
            if (null !== $config) {
                $elements[$key] = $config;
            }
        }

        return $elements;
    }

    /**
     * Keys of the bundled elements of builder that the editor offers in mode „merge“ (EP BUILDER_BUNDLED_ELEMENTS).
     *
     * @return list<string>
     */
    public static function bundled(): array
    {
        $default = ['section', 'headline', 'divider', 'accordion', 'starter_text', 'starter_headline', 'starter_media_split',
            'starter_cards', 'starter_callout', 'columns', 'yform_list', 'table', 'smart_link_showcase', 'smart_links_multi_showcase'];

        return array_values(array_filter((array) Platform::extension('BUILDER_BUNDLED_ELEMENTS', $default), 'is_string'));
    }

    /** Template file of an element for a framework (falls back to plain, uikit, bootstrap) */
    public static function template(string $key, string $framework, string $name = ''): ?string
    {
        $path = self::path($key);
        if (null === $path) {
            return null;
        }
        if ('' !== $name) {
            $file = $path . '/templates/' . $name . '.php';

            return is_file($file) ? $file : null;
        }

        foreach (array_unique([$framework, ...self::TEMPLATE_FALLBACKS]) as $candidate) {
            $file = $path . '/templates/' . $candidate . '.php';
            if (is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    /**
     * Field names of an element that are stored as tunes.
     *
     * @return list<string>
     */
    public static function tunes(string $key): array
    {
        $config = self::get($key);
        if (null === $config) {
            return [];
        }

        return \FriendsOfREDAXO\Builder\Content\Tunes::of($config);
    }

    /** Loads the lang/ folder of an element once */
    public static function loadLang(string $elementPath): void
    {
        $dir = rtrim($elementPath, '/\\') . '/lang';
        if (isset(self::$loadedLangDirs[$dir]) || !is_dir($dir)) {
            return;
        }
        Platform::addI18nDir($dir);
        self::$loadedLangDirs[$dir] = true;
    }

    /** Forgets everything found so far (after register(), in tests) */
    public static function clear(): void
    {
        self::$all = null;
        self::$paths = [];
    }

    /**
     * Element keys (folder names with a config.php) below a base path.
     *
     * @return list<string>
     */
    public static function folderKeys(string $basePath): array
    {
        if (!is_dir($basePath)) {
            return [];
        }
        $keys = [];
        foreach (scandir($basePath) ?: [] as $dir) {
            if ('.' !== $dir[0] && is_file(rtrim($basePath, '/\\') . '/' . $dir . '/config.php')) {
                $keys[] = $dir;
            }
        }

        return $keys;
    }

    /**
     * Definition of a folder element (config.php returns the array).
     *
     * @return array<string, mixed>|null
     */
    private static function folderConfig(string $basePath, string $key, string $source): ?array
    {
        $elementPath = rtrim($basePath, '/\\') . '/' . $key;
        $configFile = $elementPath . '/config.php';
        if (!is_file($configFile)) {
            return null;
        }

        self::loadLang($elementPath);
        $config = (static fn (string $__file): mixed => include $__file)($configFile);
        if (!is_array($config)) {
            return null;
        }

        $config = array_filter($config, 'is_string', ARRAY_FILTER_USE_KEY);
        $config['_source'] = $source;
        $config['_path'] = $elementPath;
        $config['_addon'] = ElementModeResolver::resolveAddonKeyByPath($basePath, $source);

        return self::finish($config, $key);
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function finish(array $config, string $key): array
    {
        $config['type'] = $key;
        $config['key'] = $key;
        if (!isset($config['fields']) || !is_array($config['fields'])) {
            $config['fields'] = [];
        }

        return $config;
    }

    /**
     * Whether an element may be placed in a column of fluid_columns: not the columns element itself, not the
     * section element, and not elements whose definition says 'in_columns' => false (e.g. full-width heroes).
     *
     * @param array<string, mixed> $config
     */
    public static function allowedInColumn(string $key, array $config): bool
    {
        if (in_array($key, ['columns', 'section'], true)) {
            return false;
        }
        $allowed = $config['in_columns'] ?? true;

        return false !== $allowed && 0 !== $allowed && '0' !== $allowed;
    }
}
