<?php

/**
 * YForm Content Builder - Einstellungen
 */

$addon = rex_addon::get('builder');

$themeProviderChoices = \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::getThemeChoices();
$hasThemeProvider = \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::isProviderAvailable() || $themeProviderChoices !== [];

$availableYformTables = [];
if (rex_addon::get('yform')->isAvailable() && class_exists(rex_yform_manager_table::class)) {
    try {
        foreach (rex_yform_manager_table::getAll() as $table) {
            $tableName = (string) $table->getTableName();
            if ($tableName === '') {
                continue;
            }

            $availableYformTables[$tableName] = (string) $table->getName();
        }
    } catch (Throwable) {
        // ignore
    }
}

ksort($availableYformTables, SORT_NATURAL | SORT_FLAG_CASE);

$currentMode = \FriendsOfREDAXO\Builder\Config\ElementModeResolver::getElementMode();

// Formular verarbeiten
if (rex_post('save', 'bool')) {
    $addon->setConfig('theme', rex_post('theme', 'string', ''));

    $postedTableThemes = rex_post('table_themes', 'array', []);
    $tableThemes = [];
    if (is_array($postedTableThemes)) {
        foreach ($postedTableThemes as $tableName => $themeName) {
            $tableName = trim((string) $tableName);
            if ($tableName === '' || !array_key_exists($tableName, $availableYformTables)) {
                continue;
            }

            $themeName = trim((string) $themeName);
            if ($themeName !== '') {
                $tableThemes[$tableName] = $themeName;
            }
        }
    }
    $addon->setConfig('table_themes', $tableThemes);

    $addon->setConfig('compact_mode', rex_post('compact_mode', 'bool', false));
    $addon->setConfig('enable_online_toggle', rex_post('enable_online_toggle', 'bool', false));
    $addon->setConfig('enable_copy_paste', rex_post('enable_copy_paste', 'bool', false));
    $addon->setConfig('enable_element_search', rex_post('enable_element_search', 'bool', false));
    $addon->setConfig('enable_favorites', rex_post('enable_favorites', 'bool', false));
    $addon->setConfig('default_favorites', \FriendsOfREDAXO\Builder\Favorites::normalize(rex_post('default_favorites', 'array', [])));
    $addon->setConfig('enable_demo_elements', rex_post('enable_demo_elements', 'bool', true));

    $enabledElementAddons = rex_post('enabled_element_addons', 'array', []);
    $enabledElementAddons = array_values(array_unique(array_filter(array_map(
        static fn ($value): string => trim((string) $value),
        is_array($enabledElementAddons) ? $enabledElementAddons : []
    ), static fn (string $value): bool => $value !== '')));

    if ($currentMode === 'replace') {
        $enabledElementAddons = array_values(array_filter(
            $enabledElementAddons,
            static fn (string $addonKey): bool => $addonKey !== 'builder'
        ));
    }

    $addon->setConfig('enabled_element_addons', $enabledElementAddons);

    if ($currentMode === 'replace') {
        $replaceKeepCoreElements = rex_post('replace_keep_core_elements', 'array', []);
        $replaceKeepCoreElements = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => trim((string) $value),
            is_array($replaceKeepCoreElements) ? $replaceKeepCoreElements : []
        ), static fn (string $value): bool => $value !== '')));
        $addon->setConfig('replace_keep_core_elements', $replaceKeepCoreElements);
    }

    echo rex_view::success(rex_i18n::msg('builder_settings_saved'));
    
    // Theme-Provider Kontext aktualisieren
    if ($hasThemeProvider) {
        \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::resetThemeContext();
        \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::setTheme((string) $addon->getConfig('theme', ''));
    }
}

// Verfügbare Themes laden
$themes = ['' => '-- Kein Theme (Domain-Context verwenden) --'];
if ($themeProviderChoices !== []) {
    $themes = array_merge($themes, $themeProviderChoices);
}

$currentTheme = $addon->getConfig('theme', '');
$tableThemes = $addon->getConfig('table_themes', []);
if (!is_array($tableThemes)) {
    $tableThemes = [];
}

$compactMode = $addon->getConfig('compact_mode', false);
$enableOnlineToggle = $addon->getConfig('enable_online_toggle', false);
$enableCopyPaste = $addon->getConfig('enable_copy_paste', false);
$enableElementSearch = $addon->getConfig('enable_element_search', false);
$enableDemoElements = $addon->getConfig('enable_demo_elements', true);
$enabledElementAddons = $addon->getConfig('enabled_element_addons', []);
if (!is_array($enabledElementAddons)) {
    $enabledElementAddons = [];
}

$replaceKeepCoreElements = $addon->getConfig('replace_keep_core_elements', []);
if (!is_array($replaceKeepCoreElements)) {
    $replaceKeepCoreElements = [];
}

$enabledElementAddons = array_values(array_unique(array_filter(array_map(
    static fn ($value): string => trim((string) $value),
    $enabledElementAddons
), static fn (string $value): bool => $value !== '')));

$replaceKeepCoreElements = array_values(array_unique(array_filter(array_map(
    static fn ($value): string => trim((string) $value),
    $replaceKeepCoreElements
), static fn (string $value): bool => $value !== '')));

$customElementPaths = \FriendsOfREDAXO\Builder\Config\ElementModeResolver::getCustomPaths();
$addonChoices = \FriendsOfREDAXO\Builder\Config\ElementModeResolver::getAddonChoices($customElementPaths);

$totalThemeChoices = max(0, count($themes) - 1);
$totalAddonSources = count($addonChoices);
$activeAddonSources = $enabledElementAddons === [] ? $totalAddonSources : count($enabledElementAddons);

$hero = '';
$hero .= '<section class="builder-hero">';
$hero .= '<div class="builder-hero__bg" aria-hidden="true">';
$hero .= '<span class="builder-hero__block builder-hero__block--a"></span>';
$hero .= '<span class="builder-hero__block builder-hero__block--b"></span>';
$hero .= '<span class="builder-hero__block builder-hero__block--c"></span>';
$hero .= '<span class="builder-hero__block builder-hero__block--d"></span>';
$hero .= '</div>';
$hero .= '<div class="builder-hero__content">';
$hero .= '<div class="builder-hero__logo" aria-hidden="true"></div>';
$hero .= '<div class="builder-hero__copy">';
$hero .= '<p class="builder-hero__kicker">Builder · Einstellungen</p>';
$hero .= '<h2 class="builder-hero__title">Globale Builder-Konfiguration</h2>';
$hero .= '<p class="builder-hero__lead">Steuere Theme, Elementquellen und Editor-Funktionen zentral für alle Builder-Instanzen. Änderungen wirken sofort auf neue und bestehende Integrationen.</p>';
$hero .= '<div class="builder-hero__chips">';
$hero .= '<span class="builder-chip">Theme Provider</span>';
$hero .= '<span class="builder-chip">Elementquellen</span>';
$hero .= '<span class="builder-chip">Merge / Replace</span>';
$hero .= '<span class="builder-chip">Editor Features</span>';
$hero .= '</div>';
$hero .= '</div>';
$hero .= '<div class="builder-hero__stats">';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) $activeAddonSources) . '/' . rex_escape((string) $totalAddonSources) . '</strong><span>Aktive Quellen</span></div>';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) $totalThemeChoices) . '</strong><span>Themes</span></div>';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) count($availableYformTables)) . '</strong><span>YForm Tabellen</span></div>';
$hero .= '</div>';
$hero .= '</div>';
$hero .= '</section>';

echo '<div style="margin-bottom:16px;">' . $hero . '</div>';

$ownAddonChoices = [];
$otherAddonChoices = [];
foreach ($addonChoices as $addonKey => $addonLabel) {
    if ($addonKey === 'builder') {
        $ownAddonChoices[$addonKey] = $addonLabel;
    } else {
        $otherAddonChoices[$addonKey] = $addonLabel;
    }
}
asort($otherAddonChoices, SORT_NATURAL | SORT_FLAG_CASE);

$coreElementOptions = [];
$coreElementsPath = rex_path::addon('builder', 'elements/');
if (is_dir($coreElementsPath)) {
    $dirs = scandir($coreElementsPath);
    if (is_array($dirs)) {
        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }

            $elementPath = $coreElementsPath . $dir;
            $configPath = $elementPath . '/config.php';
            if (!is_dir($elementPath) || !is_file($configPath)) {
                continue;
            }

            \FriendsOfREDAXO\Builder\Helper::loadElementI18n($elementPath);
            $config = include $configPath;
            $label = is_array($config) ? trim((string) ($config['label'] ?? '')) : '';
            if ($label === '') {
                $label = $dir;
            }

            $coreElementOptions[$dir] = $label;
        }
    }
}
asort($coreElementOptions, SORT_NATURAL | SORT_FLAG_CASE);

// Formular bauen
$content = '';
$content .= '<fieldset>';
$content .= '<legend>' . rex_i18n::msg('builder_general_settings') . '</legend>';

$formElements = [];

// Aktiver Modus anzeigen (merge oder replace)
$modeLabel = $currentMode === 'merge' ? rex_i18n::msg('builder_mode_merge', 'Merge (Demo + Custom)') : rex_i18n::msg('builder_mode_replace', 'Replace (nur Custom)');

if ($currentMode === 'replace') {
    $ownAddonChoices = [];
}

$n = [];
$n['label'] = '<label>' . rex_i18n::msg('builder_mode') . '</label>';
$n['field'] = '<p class="form-control-static"><span class="label label-' . ($currentMode === 'merge' ? 'info' : 'warning') . '">' . rex_escape($modeLabel) . '</span></p>';
$n['note'] = 'Wird per Extension Point BUILDER_ELEMENT_MODE definiert. Aktuell: <code>' . rex_escape($currentMode) . '</code>. Bei Konflikten hat <code>replace</code> Vorrang vor <code>merge</code>.';
$formElements[] = $n;

$themeFormElements = [];
if ($hasThemeProvider) {
    $n = [];
    $n['label'] = '<label for="theme">' . rex_i18n::msg('builder_theme') . '</label>';
    $n['field'] = '<select class="form-control" id="theme" name="theme">';
    foreach ($themes as $value => $label) {
        $selected = ($value === $currentTheme) ? ' selected' : '';
        $n['field'] .= '<option value="' . rex_escape($value) . '"' . $selected . '>' . rex_escape($label) . '</option>';
    }
    $n['field'] .= '</select>';
    $n['note'] = rex_i18n::msg('builder_theme_notice');
    $themeFormElements[] = $n;

    if ($availableYformTables !== []) {
        $tableThemeField = '<div class="table-responsive">';
        $tableThemeField .= '<table class="table table-striped table-hover" style="margin-bottom:0;">';
        $tableThemeField .= '<thead><tr>';
        $tableThemeField .= '<th>' . rex_i18n::msg('builder_theme_table_column') . '</th>';
        $tableThemeField .= '<th>' . rex_i18n::msg('builder_theme_theme_column') . '</th>';
        $tableThemeField .= '</tr></thead><tbody>';

        foreach ($availableYformTables as $tableName => $tableLabel) {
            $currentTableTheme = trim((string) ($tableThemes[$tableName] ?? ''));
            $tableThemeField .= '<tr>';
            $tableThemeField .= '<td><strong>' . rex_escape($tableLabel) . '</strong><br><code>' . rex_escape($tableName) . '</code></td>';
            $tableThemeField .= '<td><select class="form-control" name="table_themes[' . rex_escape($tableName) . ']">';
            foreach ($themes as $value => $label) {
                $selected = ($value === $currentTableTheme) ? ' selected' : '';
                $tableThemeField .= '<option value="' . rex_escape($value) . '"' . $selected . '>' . rex_escape($label) . '</option>';
            }
            $tableThemeField .= '</select></td>';
            $tableThemeField .= '</tr>';
        }

        $tableThemeField .= '</tbody></table></div>';

        $n = [];
        $n['label'] = '<label>' . rex_i18n::msg('builder_theme_per_table') . '</label>';
        $n['field'] = $tableThemeField;
        $n['note'] = rex_i18n::msg('builder_theme_per_table_notice');
        $themeFormElements[] = $n;
    }
}

// Kompaktmodus-Toggle
$n = [];
$n['label'] = '<label for="compact_mode">' . rex_i18n::msg('builder_compact_mode') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="compact_mode" value="0"><input type="checkbox" id="compact_mode" name="compact_mode" value="1"' . ($compactMode ? ' checked' : '') . '> ' . rex_i18n::msg('builder_compact_mode_label') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_compact_mode_notice');
$formElements[] = $n;

// Online/Offline-Toggle
$n = [];
$n['label'] = '<label for="enable_online_toggle">' . rex_i18n::msg('builder_enable_online_toggle') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="enable_online_toggle" value="0"><input type="checkbox" id="enable_online_toggle" name="enable_online_toggle" value="1"' . ($enableOnlineToggle ? ' checked' : '') . '> ' . rex_i18n::msg('builder_enable_online_toggle_label') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_enable_online_toggle_notice');
$formElements[] = $n;

// Copy & Paste Toggle
$n = [];
$n['label'] = '<label for="enable_copy_paste">' . rex_i18n::msg('builder_enable_copy_paste') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="enable_copy_paste" value="0"><input type="checkbox" id="enable_copy_paste" name="enable_copy_paste" value="1"' . ($enableCopyPaste ? ' checked' : '') . '> ' . rex_i18n::msg('builder_enable_copy_paste_label') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_enable_copy_paste_notice');
$formElements[] = $n;

// Element Search Toggle
$n = [];
$n['label'] = '<label for="enable_element_search">' . rex_i18n::msg('builder_enable_element_search') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="enable_element_search" value="0"><input type="checkbox" id="enable_element_search" name="enable_element_search" value="1"' . ($enableElementSearch ? ' checked' : '') . '> ' . rex_i18n::msg('builder_enable_element_search_label') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_enable_element_search_notice');
$formElements[] = $n;

// Lieblingselemente
$enableFavorites = \FriendsOfREDAXO\Builder\Favorites::isEnabled();
$n = [];
$n['label'] = '<label for="enable_favorites">' . rex_i18n::msg('builder_favorites') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="enable_favorites" value="0"><input type="checkbox" id="enable_favorites" name="enable_favorites" value="1"' . ($enableFavorites ? ' checked' : '') . '> ' . rex_i18n::msg('builder_favorites_enable') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_favorites_enable_notice');
$formElements[] = $n;

$defaultFavorites = \FriendsOfREDAXO\Builder\Favorites::getDefaults();
$favoriteChoices = \FriendsOfREDAXO\Builder\Favorites::choices();
$n = [];
$n['label'] = '<label for="default_favorites">' . rex_i18n::msg('builder_favorites_default') . '</label>';
$n['field'] = '<select class="form-control selectpicker" data-live-search="true" id="default_favorites" name="default_favorites[]" multiple size="8">';
foreach ($favoriteChoices as $elementKey => $elementLabel) {
    $n['field'] .= '<option value="' . rex_escape($elementKey) . '"' . (in_array($elementKey, $defaultFavorites, true) ? ' selected' : '') . '>' . rex_escape($elementLabel . ' (' . $elementKey . ')') . '</option>';
}
$n['field'] .= '</select>';
$n['note'] = rex_i18n::msg('builder_favorites_default_notice');
$formElements[] = $n;

// Demo-Elemente Toggle
$n = [];
$n['label'] = '<label for="enable_demo_elements">' . rex_i18n::msg('builder_enable_demo_elements') . '</label>';
$n['field'] = '<div class="checkbox"><label><input type="hidden" name="enable_demo_elements" value="0"><input type="checkbox" id="enable_demo_elements" name="enable_demo_elements" value="1"' . ($enableDemoElements ? ' checked' : '') . '> ' . rex_i18n::msg('builder_enable_demo_elements_label') . '</label></div>';
$n['note'] = rex_i18n::msg('builder_enable_demo_elements_notice');
$formElements[] = $n;

// AddOn-Auswahl: Welche Elementquellen sind global aktiviert?
$n = [];
$n['label'] = '<label for="enabled_element_addons">' . rex_i18n::msg('builder_enabled_element_addons') . '</label>';
$n['field'] = '<input type="hidden" name="enabled_element_addons[]" value="">';
$n['field'] .= '<select class="form-control" id="enabled_element_addons" name="enabled_element_addons[]" multiple size="10">';

if ($ownAddonChoices !== []) {
    $n['field'] .= '<optgroup label="' . rex_escape(rex_i18n::msg('builder_enabled_element_addons_group_own')) . '">';
    foreach ($ownAddonChoices as $addonKey => $addonLabel) {
        $selected = $enabledElementAddons === [] || in_array($addonKey, $enabledElementAddons, true) ? ' selected' : '';
        $n['field'] .= '<option value="' . rex_escape($addonKey) . '"' . $selected . '>' . rex_escape($addonLabel) . '</option>';
    }
    $n['field'] .= '</optgroup>';
}

if ($otherAddonChoices !== []) {
    $n['field'] .= '<optgroup label="' . rex_escape(rex_i18n::msg('builder_enabled_element_addons_group_other')) . '">';
    foreach ($otherAddonChoices as $addonKey => $addonLabel) {
        $selected = $enabledElementAddons === [] || in_array($addonKey, $enabledElementAddons, true) ? ' selected' : '';
        $n['field'] .= '<option value="' . rex_escape($addonKey) . '"' . $selected . '>' . rex_escape($addonLabel) . '</option>';
    }
    $n['field'] .= '</optgroup>';
}

$n['field'] .= '</select>';
$n['note'] = rex_i18n::msg('builder_enabled_element_addons_notice');
$formElements[] = $n;

// Ausnahmen: einzelne Haupt-Addon-Elemente auch im Replace-Modus erlauben
if ($currentMode === 'replace') {
    $n = [];
    $n['label'] = '<label for="replace_keep_core_elements">' . rex_i18n::msg('builder_replace_keep_core_elements') . '</label>';
    $n['field'] = '<input type="hidden" name="replace_keep_core_elements[]" value="">';
    $n['field'] .= '<select class="form-control" id="replace_keep_core_elements" name="replace_keep_core_elements[]" multiple size="8">';
    foreach ($coreElementOptions as $elementKey => $elementLabel) {
        $selected = in_array($elementKey, $replaceKeepCoreElements, true) ? ' selected' : '';
        $n['field'] .= '<option value="' . rex_escape($elementKey) . '"' . $selected . '>'
            . rex_escape($elementLabel . ' (' . $elementKey . ')')
            . '</option>';
    }
    $n['field'] .= '</select>';
    $n['note'] = rex_i18n::msg('builder_replace_keep_core_elements_notice');
    $formElements[] = $n;
}

foreach ($themeFormElements as $themeFormElement) {
    $formElements[] = $themeFormElement;
}

$fragment = new rex_fragment();
$fragment->setVar('elements', $formElements, false);
$content .= $fragment->parse('core/form/form.php');

$content .= '</fieldset>';

// Submit-Button
$formElements = [];
$n = [];
$n['field'] = '<button class="btn btn-save rex-form-aligned" type="submit" name="save" value="1">' . rex_i18n::msg('builder_save') . '</button>';
$formElements[] = $n;

$fragment = new rex_fragment();
$fragment->setVar('elements', $formElements, false);
$content .= $fragment->parse('core/form/submit.php');

// Formular ausgeben
$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', rex_i18n::msg('builder_settings'), false);
$fragment->setVar('body', '<form action="' . rex_url::currentBackendPage() . '" method="post">' . $content . '</form>', false);
echo $fragment->parse('core/page/section.php');

// Info-Box für Theme-Provider
if ($hasThemeProvider) {
    $infoContent = '<p><i class="fa fa-info-circle"></i> ' . rex_i18n::msg('builder_theme_info') . '</p>';
    
    $fragment = new rex_fragment();
    $fragment->setVar('class', 'info', false);
    $fragment->setVar('title', rex_i18n::msg('builder_theme_settings'), false);
    $fragment->setVar('body', $infoContent, false);
    echo $fragment->parse('core/page/section.php');
}

$yformProfilesBody = '<p>' . rex_i18n::msg('builder_yform_list_profiles_notice') . '</p>';
$yformProfilesBody .= '<p><a class="btn btn-default" href="'
    . rex_url::backendPage('builder/settings_yform_list_profiles')
    . '"><i class="rex-icon fa-table"></i> '
    . rex_i18n::msg('builder_yform_list_profiles')
    . '</a></p>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'info', false);
$fragment->setVar('title', rex_i18n::msg('builder_yform_list_profiles'), false);
$fragment->setVar('body', $yformProfilesBody, false);
echo $fragment->parse('core/page/section.php');
