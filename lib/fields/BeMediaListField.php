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
 *
 * Dateien ohne Titel im Medienpool werden markiert: Der Titel ist in der Ausgabe meist der Linktext.
 * Über das Auge öffnet sich die Datei in MediaPlace (oder im Medienpool), um Titel und Beschreibung zu ergänzen.
 */
class BeMediaListField extends FieldAbstract
{
    private const THUMB = '__FILE__';

    /** Media-Manager-Typ von MediaPlace für die erste Seite einer PDF */
    private const PDF_THUMB_CLASS = '\FriendsOfRedaxo\Mediaplace\PdfoutIntegration';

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
        $info = [];
        foreach ($files as $file) {
            $info[$file] = self::info($file);
        }

        $this->openFormGroup();
        $this->renderLabel($fieldConfig['label'] ?? $fieldName);
        echo '<div class="cb-media-list" data-cb-media-list data-types="' . rex_escape(implode(',', $types)) . '" data-max="' . (int) ($fieldConfig['max'] ?? 0) . '" data-thumb="' . rex_escape(self::thumb(self::THUMB)) . '"'
            . ' data-info="' . rex_escape((string) json_encode((object) $info)) . '"'
            . ' data-info-url="' . rex_escape(rex_url::backendController(['rex-api-call' => 'content_builder', 'action' => 'media_list_info'], false)) . '"'
            . ' data-text-remove="' . rex_escape(rex_i18n::rawMsg('var_media_remove')) . '" data-text-up="' . rex_escape(rex_i18n::rawMsg('builder_media_list_up')) . '" data-text-down="' . rex_escape(rex_i18n::rawMsg('builder_media_list_down')) . '"'
            . ' data-text-view="' . rex_escape(rex_i18n::rawMsg('builder_media_list_view')) . '" data-text-no-title="' . rex_escape(rex_i18n::rawMsg('builder_media_list_no_title')) . '"'
            . ' data-text-no-title-notice="' . rex_escape(rex_i18n::rawMsg('builder_media_list_no_title_notice')) . '">';
        echo '<input type="text" class="cb-media-list__value" tabindex="-1" aria-hidden="true" name="' . rex_escape($fieldName) . '" value="' . rex_escape(implode(',', $files)) . '">';
        // Inhalt zeichnet media-list.js; ohne JavaScript bleibt wenigstens die Liste der Dateien sichtbar
        echo '<ol class="cb-media-list__items">';
        foreach ($files as $file) {
            echo '<li class="cb-media-list__item" data-file="' . rex_escape($file) . '"><span class="cb-media-list__name">' . rex_escape($file) . '</span></li>';
        }
        echo '</ol><div class="cb-media-list__notice" role="status" aria-live="polite"></div>';
        echo '<button type="button" class="btn btn-default btn-sm" data-cb-media-list-add><i class="rex-icon fa fa-plus"></i> ' . rex_escape(rex_i18n::rawMsg('builder_media_list_add')) . '</button></div>';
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

    /**
     * Titel und Vorschaubild einer Datei für das Widget, null wenn es die Datei nicht gibt.
     *
     * @return array{title: string, preview: string}|null
     */
    public static function info(string $file): ?array
    {
        $media = rex_media::get($file);
        if (null === $media) {
            return null;
        }

        return ['title' => trim((string) $media->getTitle()), 'preview' => self::preview($file)];
    }

    /** URL des Vorschaubilds: Bilder über den Media Manager, PDFs über MediaPlace, sonst leer (Symbol) */
    private static function preview(string $file): string
    {
        if (Helper::isImage($file)) {
            return self::thumb($file);
        }
        if ('pdf' === strtolower(pathinfo($file, PATHINFO_EXTENSION)) && rex_addon::get('media_manager')->isAvailable() && class_exists(self::PDF_THUMB_CLASS)) {
            $type = (self::PDF_THUMB_CLASS)::getActiveThumbType();
            if (null !== $type) {
                return rex_media_manager::getUrl($type, $file);
            }
        }

        return '';
    }

    private static function thumb(string $file): string
    {
        return rex_addon::get('media_manager')->isAvailable() ? rex_media_manager::getUrl('builder_preview', $file) : rex_url::media($file);
    }
}
