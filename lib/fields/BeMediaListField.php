<?php

namespace FriendsOfREDAXO\Builder\Fields;

use FriendsOfREDAXO\Builder\Helper;
use rex_addon;
use rex_i18n;
use rex_media;
use rex_media_manager;
use rex_url;

use function is_array;

/**
 * Mehrere Dateien aus dem Medienpool, sortierbar. Gespeichert als Dateinamen, kommasepariert (wie REX_MEDIALIST).
 *
 * Optionen: label, notice, allowed_types (Liste oder kommasepariert), max (größte Anzahl)
 */
class BeMediaListField extends FieldAbstract
{
    private const THUMB = '__FILE__';

    public static function getType(): string
    {
        return 'be_media_list';
    }

    public function render(string $fieldName, array $fieldConfig, mixed $value, array $sliceData = []): void
    {
        if (!$this->hasPermission($fieldConfig)) {
            return;
        }

        $types = $fieldConfig['allowed_types'] ?? [];
        $types = array_filter(array_map('trim', is_array($types) ? $types : explode(',', (string) $types)));
        $files = self::files($value);

        $this->openFormGroup();
        $this->renderLabel($fieldConfig['label'] ?? $fieldName);
        echo '<div class="cb-media-list" data-cb-media-list data-types="' . rex_escape(implode(',', $types)) . '" data-max="' . (int) ($fieldConfig['max'] ?? 0) . '" data-thumb="' . rex_escape(self::thumb(self::THUMB)) . '"'
            . ' data-text-remove="' . rex_escape(rex_i18n::rawMsg('var_media_remove')) . '" data-text-up="' . rex_escape(rex_i18n::rawMsg('builder_media_list_up')) . '" data-text-down="' . rex_escape(rex_i18n::rawMsg('builder_media_list_down')) . '">';
        echo '<input type="text" class="cb-media-list__value" tabindex="-1" aria-hidden="true" name="' . rex_escape($fieldName) . '" value="' . rex_escape(implode(',', $files)) . '">';
        echo '<ol class="cb-media-list__items">';
        foreach ($files as $file) {
            echo '<li class="cb-media-list__item" draggable="true" data-file="' . rex_escape($file) . '">' . $this->preview($file)
                . '<span class="cb-media-list__name">' . rex_escape($file) . '</span></li>';
        }
        echo '</ol><button type="button" class="btn btn-default btn-sm" data-cb-media-list-add><i class="rex-icon fa fa-plus"></i> ' . rex_escape(rex_i18n::rawMsg('builder_media_list_add')) . '</button></div>';
        $this->closeFormGroup($fieldConfig['notice'] ?? null);
    }

    /**
     * Gespeicherten Wert in eine Liste vorhandener Dateien umwandeln – auch für die Ausgabe in Templates.
     *
     * @return list<string>
     */
    public static function files(mixed $value): array
    {
        $files = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_unique(array_filter(array_map(static fn ($file): string => trim((string) $file), $files), static fn (string $file): bool => '' !== $file && null !== rex_media::get($file))));
    }

    private function preview(string $file): string
    {
        if (Helper::isImage($file)) {
            return '<img src="' . rex_escape(self::thumb($file)) . '" alt="" loading="lazy">';
        }

        return '<span class="cb-media-list__icon"><i class="rex-icon fa ' . (Helper::isVideo($file) ? 'fa-film' : 'fa-file') . '"></i></span>';
    }

    private static function thumb(string $file): string
    {
        return rex_addon::get('media_manager')->isAvailable() ? rex_media_manager::getUrl('builder_preview', $file) : rex_url::media($file);
    }
}
