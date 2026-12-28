<?php

namespace FriendsOfREDAXO\Builder\Core;

use rex;
use rex_addon;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_logger;
use rex_path;
use Throwable;

/**
 * Thin layer between builder and the REDAXO core.
 *
 * The element catalog, the block data and the renderer only talk to REDAXO through this class. A port to
 * REDAXO 6 replaces the bodies of these methods (Addon, Extension, I18n, Path …) – the callers stay as they are.
 */
final class Platform
{
    public const ADDON = 'builder';

    public static function isBackend(): bool
    {
        return rex::isBackend();
    }

    public static function addonAvailable(string $addon): bool
    {
        return rex_addon::exists($addon) && rex_addon::get($addon)->isAvailable();
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        return rex_addon::get(self::ADDON)->getConfig($key, $default);
    }

    public static function setConfig(string $key, mixed $value): void
    {
        rex_addon::get(self::ADDON)->setConfig($key, $value);
    }

    /**
     * Path inside an addon (default: builder).
     *
     * @param non-empty-string $addon
     */
    public static function addonPath(string $path = '', string $addon = self::ADDON): string
    {
        return rex_path::addon($addon, $path);
    }

    /** Path inside the data folder of builder */
    public static function dataPath(string $path = ''): string
    {
        return rex_path::addonData(self::ADDON, $path);
    }

    public static function assetsUrl(string $path, string $addon = self::ADDON): string
    {
        return rex_addon::get($addon)->getAssetsUrl($path);
    }

    /**
     * Runs an extension point and returns the (possibly changed) subject.
     *
     * Extensions may return anything – callers check the type of the result.
     *
     * @param array<string, mixed> $params
     */
    public static function extension(string $name, mixed $subject, array $params = []): mixed
    {
        return rex_extension::registerPoint(new rex_extension_point($name, $subject, $params));
    }

    public static function msg(string $key, string $fallback = ''): string
    {
        $msg = rex_i18n::rawMsg($key);
        if ($msg !== $key && $msg !== '[translate:' . $key . ']') {
            return $msg;
        }

        return '' !== $fallback ? $fallback : $key;
    }

    public static function addI18nDir(string $dir): void
    {
        rex_i18n::addDirectory($dir);
    }

    public static function logException(Throwable $e): void
    {
        rex_logger::logException($e);
    }

    public static function escape(string $value): string
    {
        return rex_escape($value);
    }

    /** Addon key for a path below src/addons/<key>/ (empty if the path is not inside an addon) */
    public static function addonOfPath(string $path): string
    {
        $base = rtrim(str_replace('\\', '/', rex_path::src('addons')), '/') . '/';
        $path = str_replace('\\', '/', $path);
        if (str_starts_with($path, $base)) {
            $rest = substr($path, strlen($base));
            $key = explode('/', $rest)[0] ?? '';

            return $key;
        }

        return '';
    }
}
