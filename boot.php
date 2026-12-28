<?php

/**
 * YForm Content Builder
 * Slice-based Content Builder for YForm
 */

// === PHASE 1: Config-Klassen registrieren ===
require_once rex_path::addon('builder', 'lib/config/FrameworkConfig.php');
require_once rex_path::addon('builder', 'lib/config/EditorConfig.php');
require_once rex_path::addon('builder', 'lib/config/ElementModeResolver.php');
require_once rex_path::addon('builder', 'lib/config/MediaTypeRegistry.php');
require_once rex_path::addon('builder', 'lib/config/ThemeProviderBridge.php');
require_once rex_path::addon('builder', 'lib/MediaNegotiatorBridge.php');

// API-Klassen registrieren (namespaced, via rex_api_function::register)
rex_api_function::register('content_builder', \FriendsOfREDAXO\Builder\Api\ContentBuilderApi::class);
rex_api_function::register('yform_list_columns', \FriendsOfREDAXO\Builder\Api\ListColumnsApi::class);

if (rex_addon::get('yform')->isAvailable()) {
    rex_extension::register('MEDIA_IS_IN_USE', static function (rex_extension_point $ep) {
        return \FriendsOfREDAXO\Builder\MediaInUse::isMediaInUse($ep);
    });
}

if (rex_addon::get('media_manager')->isAvailable()) {
    rex_media_manager::addEffect(rex_effect_content_builder::class);
    rex_extension::register('MEDIA_MANAGER_FILTERSET', static function (rex_extension_point $ep): array {
        return \FriendsOfREDAXO\Builder\MediaManagerFilterset::apply($ep);
    }, rex_extension::EARLY);
    rex_extension::register('MEDIA_MANAGER_INIT', static function (rex_extension_point $ep): void {
        \FriendsOfREDAXO\Builder\MediaNegotiatorBridge::adjustCachePath($ep);
    }, rex_extension::EARLY);
}

// Theme-Provider Integration: konfiguriertes Backend-Theme anwenden
if (rex::isBackend()) {
    $addon = rex_addon::get('builder');
    $assetUrl = static function (string $assetPath) use ($addon): string {
        $url = $addon->getAssetsUrl($assetPath);
        $file = $addon->getAssetsPath($assetPath);
        if (is_file($file)) {
            $mtime = filemtime($file);
            if (false !== $mtime) {
                $url .= '?v=' . $mtime;
            }
        }

        return $url;
    };
    
    $configuredTheme = (string) $addon->getConfig('theme', '');
    if ($configuredTheme !== '') {
        \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::resetThemeContext();
        \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::setTheme($configuredTheme);
    }
    
    // Fieldset Akkordeon Assets laden
    rex_view::addCssFile($assetUrl('fieldset-accordion.css'));
    rex_view::addJsFile($assetUrl('fieldset-accordion.js'));
}

if (rex::isBackend() && rex_addon::get('focuspoint')->isAvailable()) {
    rex_extension::register('FOCUSPOINT_PREVIEW_SELECT', static function (rex_extension_point $ep): array {
        $subject = $ep->getSubject();
        if (!is_array($subject)) {
            return $subject;
        }

        $labelMap = rex_addon::get('builder')->getConfig('focuspoint_ratio_type_labels', []);
        if (!is_array($labelMap) || $labelMap === []) {
            return $subject;
        }

        foreach ($subject as $typeName => $typeData) {
            if (!isset($labelMap[$typeName]) || !is_array($typeData)) {
                continue;
            }

            $entry = $labelMap[$typeName];
            if (is_array($entry)) {
                $title = trim((string) ($entry['title'] ?? ''));
                $description = trim((string) ($entry['description'] ?? ''));
                if ($title !== '') {
                    $typeData['label'] = $description !== '' ? $title . ' - ' . $description : $title;
                    $subject[$typeName] = $typeData;
                }
            } elseif (is_string($entry) && trim($entry) !== '') {
                $typeData['label'] = trim($entry);
                $subject[$typeName] = $typeData;
            }
        }

        return $subject;
    });
}

// Block format 2 (uid, module, data, tunes): rewrite content of builder 1.x once, after all addons
// have registered their elements (tunes are split per element). Format 1 is still read in the meantime.
if (rex::isBackend() && null !== rex::getUser() && (int) rex_addon::get('builder')->getConfig('data_format', 1) < \FriendsOfREDAXO\Builder\Builder::DATA_FORMAT) {
    rex_extension::register('PACKAGES_INCLUDED', static function (): void {
        try {
            \FriendsOfREDAXO\Builder\Content\Migration::run();
            \FriendsOfREDAXO\Builder\Content\ModuleMigration::migrateBuilderSlices();
            rex_addon::get('builder')->setConfig('data_format', \FriendsOfREDAXO\Builder\Builder::DATA_FORMAT);
        } catch (Throwable $e) {
            rex_logger::logException($e);
        }
    }, rex_extension::LATE);
}

// Builder module slices: the editor posts format 1, store format 2
if (rex::isBackend()) {
    rex_extension::register(['SLICE_ADDED', 'SLICE_UPDATED'], [\FriendsOfREDAXO\Builder\Content\ModuleMigration::class, 'onSliceSaved']);
}

// Extension Points registrieren
rex_extension::register('PACKAGES_INCLUDED', function() {
    if (rex_addon::get('yform')->isAvailable() && class_exists('rex_yform')) {
        // Templates nur registrieren, wenn YForm vorhanden ist.
        rex_yform::addTemplatePath(rex_path::addon('builder', 'ytemplates'));
    }
});

// Assets für Backend einbinden
if (rex::isBackend()) {
    $addon = rex_addon::get('builder');
    $assetUrl = static function (string $assetPath) use ($addon): string {
        $url = $addon->getAssetsUrl($assetPath);
        $file = $addon->getAssetsPath($assetPath);
        if (is_file($file)) {
            $mtime = filemtime($file);
            if (false !== $mtime) {
                $url .= '?v=' . $mtime;
            }
        }

        return $url;
    };

    $backendApiUrl = static function (array $params): string {
        return rex_url::backendController($params, false);
    };

    if (rex_be_controller::getCurrentPagePart(1) === 'builder') {
        rex_extension::register('PAGE_TITLE', static function (rex_extension_point $ep) {
            return '<i class="builder-icon-logo"></i> ' . $ep->getSubject();
        }, rex_extension::EARLY);
    }

    rex_view::addCssFile($assetUrl('css/builder-brand.css'));
    rex_view::addCssFile($assetUrl('content-builder.css'));
    rex_view::addCssFile($assetUrl('css/media-list.css'));
    rex_view::addCssFile($assetUrl('content-builder-dark.css'));
    rex_view::addCssFile($assetUrl('css/builder-panel.css'));
    rex_view::setJsProperty('builder_i18n', [
        'edit' => rex_i18n::msg('edit'),
        'delete' => rex_i18n::msg('delete'),
        'online' => rex_i18n::msg('status_online'),
        'offline' => rex_i18n::msg('status_offline'),
    ]);
    rex_view::addCssFile($assetUrl('divider.css'));
    rex_view::addCssFile($assetUrl('cards.css'));
    rex_view::addCssFile($backendApiUrl([
        'rex-api-call' => 'content_builder',
        'action' => 'get_element_css',
        'framework' => 'uikit',
    ]));
    rex_view::addCssFile($backendApiUrl([
        'rex-api-call' => 'content_builder',
        'action' => 'get_element_css',
        'framework' => 'bootstrap',
    ]));
    rex_view::addJsFile($assetUrl('js/mediaplace-bridge.js'));
    rex_view::addJsFile($assetUrl('content-builder.js'));
    rex_view::addJsFile($assetUrl('js/repeater-groups.js'));
    rex_view::addJsFile($assetUrl('js/element-favorites.js'));
    rex_view::addJsFile($assetUrl('js/media-list.js'));
    rex_view::addJsFile($assetUrl('js/selection-actions.js'));
    rex_view::addJsFile($assetUrl('media-browser.js'));
    rex_view::addJsFile($assetUrl('field-widgets.js'));
    rex_view::setJsProperty('BUILDER_I18N', [
        'sliceGuardMustApplyFirst' => rex_i18n::msg('builder_slice_guard_save_after_apply'),
        'sliceCancelConfirm' => rex_i18n::msg('builder_slice_cancel_confirm'),
    ]);

    // Lieblingselemente des angemeldeten Benutzers
    if (null !== rex::getUser() && \FriendsOfREDAXO\Builder\Favorites::isEnabled()) {
        rex_view::setJsProperty('BUILDER_FAVORITES', \FriendsOfREDAXO\Builder\Favorites::state(rex::getUser()) + [
            'url' => $backendApiUrl(['rex-api-call' => 'content_builder', 'action' => 'favorites']),
            'csrf' => [rex_csrf_token::PARAM => \FriendsOfREDAXO\Builder\Favorites::csrf()->getValue()],
            'i18n' => [
                'title' => rex_i18n::msg('builder_favorites'),
                'star' => rex_i18n::rawMsg('builder_favorites_star', '%s'),
                'reset' => rex_i18n::msg('builder_favorites_reset'),
                'error' => rex_i18n::msg('builder_favorites_error'),
            ],
        ]);
    }
    rex_extension::register('USER_DELETED', static function (rex_extension_point $ep): void {
        \FriendsOfREDAXO\Builder\Favorites::reset((int) $ep->getParam('id'));
    });

    // YForm Manager Assets laden (für YFormPickerField)
    if (rex_addon::get('yform')->isAvailable()) {
        rex_view::addJsFile(rex_addon::get('yform')->getAssetsUrl('widget.js'));
        rex_view::addJsFile(rex_addon::get('yform')->getAssetsUrl('manager.js'));
    }

    // YForm-Listen-Profile: AJAX-Spaltenlader nur auf den relevanten Subseiten laden.
    if (in_array(rex_be_controller::getCurrentPage(), ['builder/settings', 'builder/settings_yform_list_profiles'], true)) {
        rex_view::addCssFile($assetUrl('yform_list_profiles.css'));
        rex_view::addJsFile($assetUrl('yform_list_profiles.js'));
        rex_view::setJsProperty('YFL_API_URL', rex_url::backendController([
            'rex-api-call' => 'yform_list_columns',
        ]));
    }

    if ('builder/demo' === rex_be_controller::getCurrentPage()) {
        rex_view::addJsFile($assetUrl('demo.js'));
    }

    if (in_array(rex_be_controller::getCurrentPage(), ['builder/modules'], true)) {
        rex_view::addJsFile($assetUrl('js/modules-page.js'));
    }
}

// Assets für Frontend einbinden (CSS für Elemente)
if (!rex::isBackend()) {
    rex_view::addCssFile(rex_addon::get('builder')->getAssetsUrl('divider.css'));
    rex_view::addCssFile(rex_addon::get('builder')->getAssetsUrl('cards.css'));
}

