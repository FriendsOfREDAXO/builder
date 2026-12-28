<?php

/**
 * Builder - Modul-Generator
 * Erstelle automatisch REDAXO-Module für deine Builder-Elemente
 */

$addon = rex_addon::get('builder');

/**
 * Definition of an element (classes and folders, also elements the editor does not offer).
 *
 * @return array<string, mixed>|null
 */
function builderElementConfig(string $elementKey): ?array
{
    return \FriendsOfREDAXO\Builder\Element\Catalog::everything()[trim($elementKey)] ?? null;
}

/**
 * Loads the lang folders of all elements.
 */
function loadElementLanguageDirectories(): void
{
    foreach (\FriendsOfREDAXO\Builder\Element\Catalog::paths() as $elementPath) {
        \FriendsOfREDAXO\Builder\Element\Catalog::loadLang($elementPath);
    }
}

// WICHTIG: Lang-Dateien aller Elemente am Anfang laden damit Übersetzungen verfügbar sind
loadElementLanguageDirectories();

function normalizeFramework(string $framework): string
{
    $framework = trim($framework);

    return $framework !== '' ? $framework : 'uikit';
}

function isValidBuilderModuleKey(string $moduleKey): bool
{
    $moduleKey = trim($moduleKey);

    return (bool) preg_match('/^(?:yfcb_|cb_)[a-z0-9_]+$/i', $moduleKey);
}

// Bestehende Module aktualisieren (alle yfcb_* Module neu generieren)
$csrfToken = rex_csrf_token::factory('builder_modules');
$csrfValid = (rex_post('update_all_modules', 'bool') || rex_post('create_modules', 'bool')) && $csrfToken->isValid();
if ((rex_post('update_all_modules', 'bool') || rex_post('create_modules', 'bool')) && !$csrfValid) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
}

if ($csrfValid && rex_post('update_all_modules', 'bool')) {
    $framework = normalizeFramework(rex_post('framework', 'string', 'uikit'));
    $valueId = rex_post('value_id', 'int', 1);
    $selectedElements = rex_post('elements', 'array', []);
    $fullModuleKey = trim(rex_post('full_module_key', 'string', 'yfcb_builder'));
    $fullModuleName = trim(rex_post('full_module_name', 'string', 'Builder'));
    if ($valueId < 1 || $valueId > 20) {
        $valueId = 1;
    }

    if ($fullModuleKey === '') {
        $fullModuleKey = 'yfcb_builder';
    }

    if ($fullModuleName === '') {
        $fullModuleName = 'Builder';
    }

    if (!isValidBuilderModuleKey($fullModuleKey)) {
        echo rex_view::error('Ungültiger Modul-Key "' . rex_escape($fullModuleKey) . '": Erlaubt sind nur Keys im Format <code>yfcb_...</code> oder <code>cb_...</code> mit Buchstaben, Zahlen und Unterstrich.');
    } else {

    $updatedModules = [];
    $skippedModules = [];

    try {
        {
            $existingSql = rex_sql::factory();
            $existingSql->setQuery('SELECT id FROM ' . rex::getTable('module') . ' WHERE `key` = :key', [':key' => $fullModuleKey]);

            if ($existingSql->getRows() === 0) {
                $skippedModules[] = $fullModuleName . ' (Modul nicht gefunden)';
            } else {
                $inputCode = \FriendsOfREDAXO\Builder\Content\ModuleCode::input($framework, $valueId, $selectedElements);
                $outputCode = \FriendsOfREDAXO\Builder\Content\ModuleCode::output($framework, $valueId, $selectedElements);

                $updateSql = rex_sql::factory();
                $updateSql->setQuery(
                    'UPDATE ' . rex::getTable('module') . ' SET `name` = :name, `input` = :input, `output` = :output WHERE `key` = :key',
                    [
                        ':name' => $fullModuleName,
                        ':input' => $inputCode,
                        ':output' => $outputCode,
                        ':key' => $fullModuleKey,
                    ]
                );
                $updatedModules[] = $fullModuleName;
            }
        }
    } catch (Exception $e) {
        echo rex_view::error('Fehler beim Aktualisieren: ' . $e->getMessage());
    }

    if (!empty($updatedModules)) {
        $message = '<ul>';
        foreach ($updatedModules as $name) {
            $message .= '<li>' . rex_escape($name) . '</li>';
        }
        $message .= '</ul>';
        echo rex_view::success('Module aktualisiert: ' . $message);
    }
    if (!empty($skippedModules)) {
        $message = '<ul>';
        foreach ($skippedModules as $name) {
            $message .= '<li>' . rex_escape($name) . '</li>';
        }
        $message .= '</ul>';
        echo rex_view::warning('Übersprungen: ' . $message);
    }
    }
}

// Module erstellen
if ($csrfValid && rex_post('create_modules', 'bool')) {
    $selectedElements = rex_post('elements', 'array', []);
    $framework = normalizeFramework(rex_post('framework', 'string', 'uikit'));
    $valueId = rex_post('value_id', 'int', 1);
    $fullModuleKey = trim(rex_post('full_module_key', 'string', 'yfcb_builder'));
    $fullModuleName = trim(rex_post('full_module_name', 'string', 'Builder'));
    if ($valueId < 1 || $valueId > 20) {
        $valueId = 1;
    }

    if ($fullModuleKey === '') {
        $fullModuleKey = 'yfcb_builder';
    }

    if ($fullModuleName === '') {
        $fullModuleName = 'Builder';
    }

    if (!isValidBuilderModuleKey($fullModuleKey)) {
        echo rex_view::error('Ungültiger Modul-Key "' . rex_escape($fullModuleKey) . '": Erlaubt sind nur Keys im Format <code>yfcb_...</code> oder <code>cb_...</code> mit Buchstaben, Zahlen und Unterstrich.');
    } else {
    
        $inputCode = \FriendsOfREDAXO\Builder\Content\ModuleCode::input($framework, $valueId, $selectedElements);
        $outputCode = \FriendsOfREDAXO\Builder\Content\ModuleCode::output($framework, $valueId, $selectedElements);

        try {
            $existingSql = rex_sql::factory();
            $existingSql->setQuery('SELECT id FROM ' . rex::getTable('module') . ' WHERE `key` = :key', [':key' => $fullModuleKey]);

            if ($existingSql->getRows() > 0) {
                $updateSql = rex_sql::factory();
                $updateSql->setQuery(
                    'UPDATE ' . rex::getTable('module') . ' SET `name` = :name, `input` = :input, `output` = :output WHERE `key` = :key',
                    [
                        ':name' => $fullModuleName,
                        ':input' => $inputCode,
                        ':output' => $outputCode,
                        ':key' => $fullModuleKey,
                    ]
                );
            } else {
                $insertSql = rex_sql::factory();
                $insertSql->setQuery(
                    'INSERT INTO ' . rex::getTable('module') . ' (`key`, `name`, `input`, `output`) VALUES (:key, :name, :input, :output)',
                    [
                        ':key' => $fullModuleKey,
                        ':name' => $fullModuleName,
                        ':input' => $inputCode,
                        ':output' => $outputCode,
                    ]
                );
            }

            echo rex_view::success('Buildermodul erstellt/aktualisiert: ' . rex_escape($fullModuleName));
        } catch (Exception $e) {
            echo rex_view::error('Fehler beim Erstellen des Buildermoduls: ' . $e->getMessage());
        }
    }
}


// Alle verfügbaren Elemente laden (zentral über registrierte Element-Pfade)
$elements = [];
$elementsByCategory = [];
$elementSourceMeta = [];
$elementDescriptionMeta = [];
$elementVersionMeta = [];
foreach (\FriendsOfREDAXO\Builder\Element\Catalog::everything() as $dir => $config) {
    if (!isset($config['label'])) {
        continue;
    }

    $label = (string) $config['label'];
    $description = isset($config['description']) ? trim((string) $config['description']) : '';
    $version = isset($config['version']) ? trim((string) $config['version']) : '';
    $category = isset($config['category']) ? trim((string) $config['category']) : 'allgemein';
    if ($category === '' || $category === '-') {
        $category = 'allgemein';
    }

    $addonKey = (string) ($config['_addon'] ?? '');
    $elements[$dir] = $label;
    $elementDescriptionMeta[$dir] = $description;
    $elementVersionMeta[$dir] = $version;
    $elementSourceMeta[$dir] = [
        'is_external' => $addonKey !== 'builder',
        'source' => $addonKey === 'builder' ? 'core' : $addonKey,
    ];

    if (!isset($elementsByCategory[$category])) {
        $elementsByCategory[$category] = [];
    }
    $elementsByCategory[$category][$dir] = $label;
}

// Sortiere Elemente
asort($elements);

$totalElements = count($elements);
$totalCategories = count($elementsByCategory);
$totalExternalElements = 0;
foreach ($elementSourceMeta as $sourceMeta) {
    if ((bool) ($sourceMeta['is_external'] ?? false)) {
        ++$totalExternalElements;
    }
}

// Sortiere Kategorien und Elemente in Kategorien
if (!empty($elementsByCategory)) {
    foreach ($elementsByCategory as $category => $categoryElements) {
        asort($categoryElements);
        $elementsByCategory[$category] = $categoryElements;
    }

    uksort($elementsByCategory, static function ($a, $b) {
        if ($a === 'allgemein') {
            return -1;
        }
        if ($b === 'allgemein') {
            return 1;
        }

        return strcasecmp((string) $a, (string) $b);
    });
}


// Old single modules (builder 1.x) – only a hint, conversion via console
$legacyModulesNotice = '';
$legacyModules = \FriendsOfREDAXO\Builder\Content\ModuleMigration::singleModules();
if ($legacyModules !== []) {
    $legacyList = '';
    foreach ($legacyModules as $legacyModule) {
        $legacyList .= '<li>' . rex_escape($legacyModule['name']) . ' <code>' . rex_escape($legacyModule['key']) . '</code> – ' . (int) $legacyModule['slices'] . ' Blöcke</li>';
    }
    $legacyModulesNotice = rex_view::warning(
        '<strong>Einzelmodule aus Builder 1.x gefunden.</strong> Sie funktionieren in 2.0 nicht mehr. '
        . 'Umstellen auf das Buildermodul: <code>php bin/console builder:migrate --modules</code> (vorher mit <code>--dry-run</code> prüfen).'
        . '<ul>' . $legacyList . '</ul>'
    );
}

// UI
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
$hero .= '<p class="builder-hero__kicker">Builder · Module</p>';
$hero .= '<h2 class="builder-hero__title">Buildermodul für Artikel</h2>';
$hero .= '<p class="builder-hero__lead">Alle Elemente in einem REDAXO-Modul – auch in Spalten (fluid_columns). In YForm stehen dieselben Elemente über das Feld content_builder bereit.</p>';
$hero .= '<div class="builder-hero__chips">';
$hero .= '<span class="builder-chip">Buildermodul</span>';
$hero .= '<span class="builder-chip">UIkit / Bootstrap</span>';
$hero .= '<span class="builder-chip">fluid_columns</span>';
$hero .= '</div>';
$hero .= '</div>';
$hero .= '<div class="builder-hero__stats">';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) $totalElements) . '</strong><span>Elemente</span></div>';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) $totalCategories) . '</strong><span>Kategorien</span></div>';
$hero .= '<div class="builder-stat"><strong>' . rex_escape((string) $totalExternalElements) . '</strong><span>Externe Quellen</span></div>';
$hero .= '</div>';
$hero .= '</div>';
$hero .= '</section>';

echo '<div style="margin-bottom:16px;">' . $hero . '</div>';
echo '<div style="margin:-4px 0 14px; text-align:right;"><button type="button" class="btn btn-default" data-toggle="modal" data-target="#builder-elements-overview-modal"><i class="fa fa-th-list"></i> Aktuell verfügbare Elemente und Infos</button></div>';

$currentFramework = normalizeFramework(rex_request('framework', 'string', 'uikit'));
$currentValueId = rex_request('value_id', 'int', 1);
if ($currentValueId < 1 || $currentValueId > 20) {
    $currentValueId = 1;
}

$currentFullModuleName = trim(rex_request('full_module_name', 'string', 'Builder'));
if ($currentFullModuleName === '') {
    $currentFullModuleName = 'Builder';
}

$currentFullModuleKey = trim(rex_request('full_module_key', 'string', 'yfcb_builder'));
if ($currentFullModuleKey === '') {
    $currentFullModuleKey = 'yfcb_builder';
}

$selectedElementsRaw = rex_request('elements', 'array', []);
$selectedElementsLookup = [];
foreach ($selectedElementsRaw as $selectedElementRaw) {
    $selectedElement = trim((string) $selectedElementRaw);
    if ($selectedElement !== '') {
        $selectedElementsLookup[$selectedElement] = true;
    }
}



$updatableModules = [];
$builderModuleIds = array_keys(\FriendsOfREDAXO\Builder\Content\ModuleMigration::builderModules());
if ($builderModuleIds !== []) {
    foreach (rex_sql::factory()->getArray('SELECT `key`, `name` FROM ' . rex::getTable('module') . ' WHERE id IN (' . implode(',', array_map('intval', $builderModuleIds)) . ') AND `key` IS NOT NULL AND `key` <> "" ORDER BY `name`') as $moduleRow) {
        $updatableModules[] = ['key' => (string) $moduleRow['key'], 'name' => (string) $moduleRow['name']];
    }
}

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);

$buildElementPicker = static function (string $checkboxClass, string $scopeSelector, array $selectedLookup) use ($elementsByCategory, $elementSourceMeta): string {
    $html = '';
    $html .= '<div class="builder-modules-picker">';

    if ($elementsByCategory === []) {
        $html .= '<p class="builder-modules-picker__empty">Keine Elemente gefunden.</p>';
        $html .= '</div>';

        return $html;
    }

    $html .= '<div class="form-group builder-modules-picker__actions">';
    $html .= '<button type="button" class="btn btn-xs btn-default" data-builder-checkbox-toggle="check" data-builder-checkbox-target=".' . rex_escape($checkboxClass) . '" data-builder-checkbox-scope="' . rex_escape($scopeSelector) . '">Alle auswählen</button>';
    $html .= ' ';
    $html .= '<button type="button" class="btn btn-xs btn-default" data-builder-checkbox-toggle="uncheck" data-builder-checkbox-target=".' . rex_escape($checkboxClass) . '" data-builder-checkbox-scope="' . rex_escape($scopeSelector) . '">Alle abwählen</button>';
    $html .= '</div>';

    foreach ($elementsByCategory as $category => $categoryElements) {
        $html .= '<div class="builder-modules-picker__category">';
        $html .= '<strong class="builder-modules-picker__category-title">' . rex_escape((string) $category) . '</strong> ';
        $html .= '<span class="label label-default">' . count($categoryElements) . '</span>';
        $html .= '</div>';

        foreach ($categoryElements as $elementKey => $elementLabel) {
            $sourceInfo = $elementSourceMeta[$elementKey] ?? ['is_external' => false, 'source' => 'core'];
            $isExternal = (bool) ($sourceInfo['is_external'] ?? false);
            $source = (string) ($sourceInfo['source'] ?? 'core');
            $badgeClass = $isExternal ? 'label-info' : 'label-success';
            $badgeText = $isExternal ? 'extern' : 'intern';
            $isSelected = isset($selectedLookup[$elementKey]);

            $html .= '<div class="checkbox builder-modules-picker__item">';
            $html .= '<label>';
            $html .= '<input type="checkbox" class="' . rex_escape($checkboxClass) . '" name="elements[]" value="' . rex_escape($elementKey) . '"' . ($isSelected ? ' checked="checked"' : '') . '>';
            $html .= ' <strong>' . rex_escape((string) $elementLabel) . '</strong> ';
            $html .= '<span class="label ' . $badgeClass . '">' . $badgeText . '</span> ';
            $html .= '<small class="builder-modules-picker__source">(' . rex_escape($source) . ')</small> ';
            $html .= '<small class="builder-modules-picker__key">(' . rex_escape($elementKey) . ')</small>';
            $html .= '</label>';
            $html .= '</div>';
        }
    }

    $html .= '</div>';

    return $html;
};

$fragment->setVar('title', 'Buildermodul', false);

$content = '';
$content .= $legacyModulesNotice;

{
$content .= '<div class="panel panel-primary">';
$content .= '<div class="panel-heading"><strong>Buildermodul anlegen oder aktualisieren</strong></div>';
$content .= '<div class="panel-body">';
$content .= '<p class="help-block">Ein Modul für alle Elemente: Redakteure kombinieren darin beliebig viele Elemente. In Spalten (fluid_columns) wird dasselbe Modul in die Spalte gesetzt.</p>';
$content .= '<form action="' . rex_url::currentBackendPage() . '" method="post" id="builder-modules-form-full">';
$content .= $csrfToken->getHiddenField();
$content .= '<input type="hidden" name="module_mode" value="full">';

$content .= '<div class="row" id="full-builder-fields">';
$content .= '<div class="col-sm-6">';
$content .= '<div class="form-group">';
$content .= '<label for="full_module_name"><strong>Modulname</strong></label>';
$content .= '<input class="form-control" id="full_module_name" name="full_module_name" value="' . rex_escape($currentFullModuleName) . '">';
$content .= '</div>';
$content .= '</div>';
$content .= '<div class="col-sm-6">';
$content .= '<div class="form-group">';
$content .= '<label for="full_module_key"><strong>Modul-Key</strong></label>';
$content .= '<input class="form-control" id="full_module_key" name="full_module_key" value="' . rex_escape($currentFullModuleKey) . '" pattern="^(yfcb_|cb_).+" required="required">';
$content .= '<small class="help-block">Muss mit <code>yfcb_</code> oder <code>cb_</code> beginnen.</small>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';

$content .= '<div id="full-builder-existing-module" class="form-group">';
$content .= '<label for="builder-full-existing-module-preset"><strong>Vorhandenes Buildermodul übernehmen (optional)</strong></label>';
if ($updatableModules === []) {
    $content .= '<select class="form-control" id="builder-full-existing-module-preset" disabled="disabled">';
    $content .= '<option value="">Noch kein Buildermodul vorhanden</option>';
    $content .= '</select>';
    $content .= '<small class="help-block">Sobald ein Buildermodul existiert, kannst du hier Key und Name übernehmen.</small>';
} else {
    $content .= '<select class="form-control" id="builder-full-existing-module-preset">';
    $content .= '<option value="">Bitte vorhandenes Modul auswählen …</option>';
    foreach ($updatableModules as $updatableModule) {
        $moduleName = $updatableModule['name'];
        $moduleKey = $updatableModule['key'];
        $content .= '<option value="' . rex_escape($moduleKey) . '" data-module-key="' . rex_escape($moduleKey) . '" data-module-name="' . rex_escape($moduleName) . '">';
        $content .= rex_escape($moduleName . ' (' . $moduleKey . ')');
        $content .= '</option>';
    }
    $content .= '</select>';
    $content .= '<small class="help-block">Auswahl übernimmt Modul-Key und Modulname in die beiden Felder oben.</small>';
}
$content .= '</div>';

// Framework-Auswahl
$content .= '<div class="form-group">';
$content .= '<label for="framework"><strong>Framework</strong></label>';
$content .= '<input class="form-control" id="framework" name="framework" list="builder-framework-options" value="' . rex_escape($currentFramework) . '">';
$content .= '<datalist id="builder-framework-options">';
$content .= '<option value="uikit">';
$content .= '<option value="bootstrap">';
$content .= '<option value="plain">';
$content .= '</datalist>';
$content .= '<small class="help-block">Vorschläge: uikit, bootstrap, plain. Du kannst hier auch einen freien Template-Key eintragen.</small>';
$content .= '</div>';

// REX_VALUE Slot Auswahl
$content .= '<div class="form-group">';
$content .= '<label for="value_id"><strong>REX_VALUE Slot</strong></label>';
$content .= '<select class="form-control" id="value_id" name="value_id">';
for ($i = 1; $i <= 20; ++$i) {
    $selected = ($currentValueId === $i) ? ' selected="selected"' : '';
    $content .= '<option value="' . $i . '"' . $selected . '>REX_VALUE[' . $i . ']</option>';
}
$content .= '</select>';
$content .= '<small class="help-block">Legt fest, in welchem VALUE-Feld das Modul seine JSON-Daten speichert und lädt.</small>';
$content .= '</div>';

$content .= '<div class="form-group">';
$content .= '<label><strong>Erlaubte Elemente</strong></label>';
$content .= '<p class="help-block">Nur diese Elemente sind später im Buildermodul auswählbar. Keine Auswahl = alle Elemente.</p>';
$content .= '<p class="help-block"><span class="label label-success">intern</span> aus builder · <span class="label label-info">extern</span> aus registrierten Addons/Pfaden</p>';
$content .= $buildElementPicker('builder-element-checkbox-full', '#builder-modules-form-full', $selectedElementsLookup);
$content .= '</div>';

$content .= '<div class="form-group">';
$content .= '<button type="submit" name="create_modules" value="1" class="btn btn-primary">';
$content .= '<i class="fa fa-plus"></i> Buildermodul erstellen/aktualisieren';
$content .= '</button>';
$content .= ' ';
$content .= '<button type="submit" name="update_all_modules" value="1" class="btn btn-default">';
$content .= '<i class="fa fa-refresh"></i> Bestehendes Buildermodul aktualisieren';
$content .= '</button>';
$content .= '<p class="help-block">Aktualisieren schreibt Eingabe und Ausgabe des Moduls mit dem angegebenen Key neu.</p>';
$content .= '</div>';

$content .= '</form>';
$content .= '</div>';
$content .= '</div>';
}

$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');

$overviewModalBody = '';
$overviewModalBody .= '<div class="builder-overview-modal">';
$overviewModalBody .= '<p class="help-block">Übersicht der aktuell registrierten Builder-Elemente inklusive Quelle und Element-Key.</p>';

if ($elements === []) {
    $overviewModalBody .= '<p class="text-muted">Keine Elemente gefunden.</p>';
} else {
    $overviewModalBody .= '<p style="margin:0 0 12px;">';
    $overviewModalBody .= '<strong>Elemente:</strong> ' . rex_escape((string) $totalElements) . ' · ';
    $overviewModalBody .= '<strong>Kategorien:</strong> ' . rex_escape((string) $totalCategories) . ' · ';
    $overviewModalBody .= '<strong>Externe Quellen:</strong> ' . rex_escape((string) $totalExternalElements);
    $overviewModalBody .= '</p>';

    foreach ($elementsByCategory as $category => $categoryElements) {
        $overviewModalBody .= '<div class="panel panel-default" style="margin-bottom:10px;">';
        $overviewModalBody .= '<div class="panel-heading" style="padding:8px 12px;">';
        $overviewModalBody .= '<strong>' . rex_escape((string) $category) . '</strong> ';
        $overviewModalBody .= '<span class="label label-default">' . rex_escape((string) count($categoryElements)) . '</span>';
        $overviewModalBody .= '</div>';
        $overviewModalBody .= '<div class="panel-body" style="padding:10px 12px;">';

        foreach ($categoryElements as $elementKey => $elementLabel) {
            $elementDescription = trim((string) ($elementDescriptionMeta[$elementKey] ?? ''));
            $elementVersion = trim((string) ($elementVersionMeta[$elementKey] ?? ''));
            $sourceInfo = $elementSourceMeta[$elementKey] ?? ['is_external' => false, 'source' => 'core'];
            $isExternal = (bool) ($sourceInfo['is_external'] ?? false);
            $source = (string) ($sourceInfo['source'] ?? 'core');
            $sourceTypeText = $isExternal ? 'extern' : 'intern';
            $sourceTypeBadgeClass = $isExternal ? 'label-info' : 'label-success';

            $overviewModalBody .= '<div style="display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px solid #eef2f5;">';
            $overviewModalBody .= '<div style="flex:1 1 auto;min-width:0;"><strong>' . rex_escape((string) $elementLabel) . '</strong>';
            if ($elementDescription !== '') {
                $overviewModalBody .= '<div class="text-muted" style="font-size:12px;line-height:1.4;margin-top:2px;">' . rex_escape($elementDescription) . '</div>';
            }
            $overviewModalBody .= '<div class="text-muted" style="font-size:12px;line-height:1.5;margin-top:3px;">';
            $overviewModalBody .= '<strong>Version:</strong> ' . rex_escape($elementVersion !== '' ? $elementVersion : '-') . '<br>';
            $overviewModalBody .= '<strong>Element-Key:</strong> <code>' . rex_escape($elementKey) . '</code>';
            $overviewModalBody .= '</div>';
            $overviewModalBody .= '</div>';
            $overviewModalBody .= '<div style="flex:0 0 auto;white-space:nowrap;text-align:right;align-self:flex-start;">';
            $overviewModalBody .= '<span class="label ' . $sourceTypeBadgeClass . '" style="margin-right:4px;">' . rex_escape($sourceTypeText) . '</span>';
            $overviewModalBody .= '<span class="label label-default">' . rex_escape($source) . '</span>';
            $overviewModalBody .= '</div>';
            $overviewModalBody .= '</div>';
        }

        $overviewModalBody .= '</div>';
        $overviewModalBody .= '</div>';
    }
}

$overviewModalBody .= '</div>';

$overviewModal = '';
$overviewModal .= '<div class="modal fade" id="builder-elements-overview-modal" tabindex="-1" role="dialog" aria-labelledby="builder-elements-overview-modal-label">';
$overviewModal .= '<div class="modal-dialog modal-lg" role="document">';
$overviewModal .= '<div class="modal-content">';
$overviewModal .= '<div class="modal-header">';
$overviewModal .= '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>';
$overviewModal .= '<h4 class="modal-title" id="builder-elements-overview-modal-label">Aktuell verfügbare Elemente und Infos</h4>';
$overviewModal .= '</div>';
$overviewModal .= '<div class="modal-body" style="max-height:70vh;overflow:auto;">' . $overviewModalBody . '</div>';
$overviewModal .= '<div class="modal-footer">';
$overviewModal .= '<button type="button" class="btn btn-default" data-dismiss="modal">Schließen</button>';
$overviewModal .= '</div>';
$overviewModal .= '</div>';
$overviewModal .= '</div>';
$overviewModal .= '</div>';

echo $overviewModal;

// Info-Box
$infoContent = '<p><i class="fa fa-info-circle"></i> ';
$infoContent .= '<strong>So funktioniert es:</strong><br>';
$infoContent .= '1. Name, Key, Framework, Value-Slot und erlaubte Elemente festlegen<br>';
$infoContent .= '2. „Buildermodul erstellen/aktualisieren“ legt das Modul in REDAXO an<br>';
$infoContent .= '3. In Artikeln das Modul einsetzen – in Spalten von fluid_columns genauso<br>';
$infoContent .= '<br>';
$infoContent .= 'Einzelmodule pro Element gibt es seit Builder 2.0 nicht mehr. Vorhandene Blöcke solcher Module stellt <code>builder:migrate --modules</code> auf das Buildermodul um.';
$infoContent .= '</p>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'info', false);
$fragment->setVar('title', 'Info', false);
$fragment->setVar('body', $infoContent, false);
echo $fragment->parse('core/page/section.php');
