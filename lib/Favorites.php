<?php

namespace FriendsOfREDAXO\Builder;

use FriendsOfREDAXO\Builder\Config\ElementModeResolver;
use rex_addon;
use rex_config;
use rex_csrf_token;
use rex_user;

/**
 * Lieblingselemente: je Benutzer gespeichert, gültig in allen Builder-Feldern.
 *
 * Solange jemand nichts ausgewählt hat, gilt die Vorgabe aus den Einstellungen.
 */
final class Favorites
{
    public const MAX = 40;

    public static function isEnabled(): bool
    {
        return (bool) rex_addon::get('builder')->getConfig('enable_favorites', true);
    }

    /** @return list<string> Vorgabe aus den Einstellungen */
    public static function getDefaults(): array
    {
        return self::normalize(rex_addon::get('builder')->getConfig('default_favorites', []));
    }

    /** Hat der Benutzer eine eigene Auswahl? (auch eine leere) */
    public static function hasOwn(rex_user $user): bool
    {
        return rex_config::has('builder', self::key($user->getId()));
    }

    /** @return list<string> */
    public static function get(rex_user $user): array
    {
        return self::hasOwn($user)
            ? self::normalize(rex_config::get('builder', self::key($user->getId()), []))
            : self::getDefaults();
    }

    /** Einzelnes Element setzen oder entfernen – die Reihenfolge bleibt, Neues kommt ans Ende. */
    public static function set(rex_user $user, string $element, bool $active): bool
    {
        if (self::normalize([$element]) === []) {
            return false;
        }

        $favorites = array_values(array_diff(self::get($user), [$element]));
        if ($active) {
            if (count($favorites) >= self::MAX) {
                return false;
            }
            $favorites = in_array($element, self::get($user), true) ? self::get($user) : [...$favorites, $element];
        }
        rex_config::set('builder', self::key($user->getId()), $favorites);

        return true;
    }

    public static function reset(int $userId): void
    {
        rex_config::remove('builder', self::key($userId));
    }

    public static function csrf(): rex_csrf_token
    {
        return rex_csrf_token::factory('builder_favorites');
    }

    /** @return array{elements: list<string>, own: bool, defaults: bool} Zustand für die Oberfläche */
    public static function state(rex_user $user): array
    {
        return ['elements' => self::get($user), 'own' => self::hasOwn($user), 'defaults' => self::getDefaults() !== []];
    }

    /** @return array<string, string> Elementschlüssel => Bezeichnung, für die Einstellungen */
    public static function choices(): array
    {
        $paths = [];
        if (ElementModeResolver::shouldLoadBundledElements()) {
            $paths['demo'] = [rex_addon::get('builder')->getPath('elements/')];
        }
        $paths['custom'] = ElementModeResolver::getCustomPaths();

        $elements = [];
        foreach ($paths as $source => $basePaths) {
            foreach ($basePaths as $basePath) {
                $basePath = rtrim((string) $basePath, '/\\') . '/';
                foreach (glob($basePath . '*/config.php') ?: [] as $file) {
                    Helper::loadElementI18n(dirname($file));
                    $config = include $file;
                    if (is_array($config)) {
                        $config['_addon'] = ElementModeResolver::resolveAddonKeyByPath($basePath, $source);
                        $config['_source'] = $source;
                        $config['key'] = $config['type'] = basename(dirname($file));
                        $elements[$config['key']] = $config;
                    }
                }
            }
        }

        $choices = [];
        foreach (ElementModeResolver::filterElementsByEnabledAddons($elements) as $key => $config) {
            $label = trim((string) ($config['label'] ?? ''));
            $choices[(string) $key] = $label !== '' ? $label : (string) $key;
        }
        asort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    /** @return list<string> */
    public static function normalize(mixed $value): array
    {
        $keys = array_map(static fn ($key): string => is_scalar($key) ? trim((string) $key) : '', is_array($value) ? $value : []);
        $keys = array_filter($keys, static fn (string $key): bool => 1 === preg_match('/^[\w.:-]{1,80}$/', $key));

        return array_slice(array_values(array_unique($keys)), 0, self::MAX);
    }

    private static function key(int $userId): string
    {
        return 'favorites_user_' . $userId;
    }
}
