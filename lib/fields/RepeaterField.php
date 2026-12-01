<?php

namespace FriendsOfREDAXO\Builder\Fields;

use rex_i18n;

/**
 * Repeater-Feld für wiederholbare Feldgruppen
 */
class RepeaterField extends FieldAbstract
{
    public static function getType(): string
    {
        return 'repeater';
    }

    public function render(string $fieldName, array $fieldConfig, mixed $value, array $sliceData = []): void
    {
        // Berechtigungsprüfung: Feld nicht rendern wenn Berechtigung fehlt
        if (!$this->hasPermission($fieldConfig)) {
            return;
        }

        $label = $fieldConfig['label'] ?? $fieldName;
        $notice = $fieldConfig['notice'] ?? null;

        // Wert aus sliceData extrahieren - nur der erste Teil des Feldnamens
        $baseFieldName = preg_replace('/\[.*$/', '', $fieldName);
        $items = $sliceData[$baseFieldName] ?? [];
        if (!is_array($items)) {
            $items = [];
        }

        // Item Modal Config prüfen
        $hasItemModal = isset($fieldConfig['item_modal']) && is_array($fieldConfig['item_modal']);
        $itemModalFields = $hasItemModal ? $fieldConfig['item_modal']['fields'] : [];

        // Prüfen ob item_modal ein trigger_after hat
        $itemModalHasTrigger = $hasItemModal && isset($fieldConfig['item_modal']['trigger_after']);

        // Alle Modals mit trigger_after sammeln
        $triggerModals = [];
        foreach ($fieldConfig as $configKey => $configValue) {
            if (str_ends_with($configKey, '_modal') && is_array($configValue)) {
                // item_modal nur hinzufügen wenn es trigger_after hat
                if ($configKey === 'item_modal' && !$itemModalHasTrigger) {
                    continue;
                }
                
                if (isset($configValue['trigger_after']) && isset($configValue['fields'])) {
                    $triggerModals[$configValue['trigger_after']][] = $configKey;
                    // Felder nur hinzufügen wenn es nicht item_modal ist (dessen Felder sind schon in itemModalFields)
                    if ($configKey !== 'item_modal') {
                        $itemModalFields = array_merge($itemModalFields, $configValue['fields']);
                    }
                }
            }
        }
        
        // Wenn item_modal trigger_after hat, ist es kein "klassisches" item_modal mehr
        if ($itemModalHasTrigger) {
            $hasItemModal = false;
        }

        // Einträge mit Registern: die Modals entfallen, alle Felder liegen in den Registern
        $isGrouped = $this->isGrouped($fieldConfig);
        if ($isGrouped) {
            $hasItemModal = false;
            $triggerModals = [];
            $itemModalFields = [];
        }

        // View Config
        $view = $fieldConfig['view'] ?? 'list';
        $gridColumns = intval($fieldConfig['grid_columns'] ?? 3);

        // Dynamische Umschaltung
        if (isset($sliceData['view_mode'])) {
            $view = $sliceData['view_mode'];
        }

        $containerClass = 'repeater-container' . ($isGrouped ? ' repeater-grouped' : '');
        if ($view === 'grid') {
            $containerClass .= ' repeater-grid-view';
        }

        $this->openFormGroup();
        if (!$isGrouped) {
            $this->renderLabel($label);
        }

        echo '<div class="repeater-wrapper">';
        if ($isGrouped) {
            $this->renderGroupedToolbar(empty($fieldConfig['hide_label']) ? (string) $label : '', max(1, count($items)));
        }
        echo '<div class="' . $containerClass . '" ';
        echo 'data-field="' . htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') . '" ';
        echo 'data-view="' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8') . '" ';
        echo 'data-grid-columns="' . htmlspecialchars($gridColumns, ENT_QUOTES, 'UTF-8') . '">';

        // Template-Item IMMER erstellen (für JS-Klonen beim Hinzufügen)
        if (empty($items)) {
            // Bei leerem Repeater ein erstes echtes Item rendern, damit Daten beim ersten Speichern vorhanden sind
            $items = [[]]; // Ein leeres Item hinzufügen
        }

        // Vorhandene Items rendern
        $collapsed = count($items) > 1;
        foreach ($items as $index => $item) {
            if ($isGrouped) {
                $this->renderGroupedItem($fieldName, $fieldConfig, $baseFieldName, (int) $index, is_array($item) ? $item : [], $collapsed);
                continue;
            }
            $this->renderItem($fieldName, $fieldConfig, $baseFieldName, $index, $item, $itemModalFields, $triggerModals, $hasItemModal);
        }
        
        // Template-Item für JS-Klonen (versteckt)
        if ($isGrouped) {
            $this->renderGroupedItem($fieldName, $fieldConfig, $baseFieldName, 0, [], false, true);
        } else {
            $this->renderTemplateItem($fieldName, $fieldConfig, $baseFieldName, $itemModalFields, $triggerModals, $hasItemModal);
        }

        echo '</div>'; // .repeater-container
        
        $addLabel = $fieldConfig['add_label'] ?? 'Hinzufügen';
        echo '<button type="button" class="btn btn-sm btn-primary btn-add-repeater">';
        echo '<i class="fa fa-plus"></i> ' . rex_escape($addLabel);
        echo '</button>';
        
        echo '</div>'; // .repeater-wrapper

        $this->closeFormGroup($notice);
    }

    /** Einträge mit Registern? (`field_groups` in der Repeater-Konfiguration) */
    protected function isGrouped(array $fieldConfig): bool
    {
        return isset($fieldConfig['field_groups']) && is_array($fieldConfig['field_groups']) && [] !== $fieldConfig['field_groups'];
    }

    /** Bezeichnung und „Alle auf / zu“ in einer Zeile; ohne Bezeichnung erst ab zwei Einträgen */
    protected function renderGroupedToolbar(string $label, int $count): void
    {
        echo '<div class="repeater-toolbar"' . ('' !== $label || $count > 1 ? '' : ' hidden') . '>'
            . ('' !== $label ? '<span class="repeater-label">' . rex_escape($label) . '</span>' : '')
            . '<button type="button" class="btn btn-xs btn-default repeater-toggle-all"' . ($count > 1 ? '' : ' hidden') . '>' . rex_escape(rex_i18n::msg('builder_repeater_toggle_all')) . '</button>'
            . '</div>';
    }

    /**
     * Eintrag mit Kopfzeile (Titel, auf/zu, verschieben, löschen) und Registern.
     *
     * Die Register kommen ohne IDs aus, damit geklonte Einträge unabhängig bleiben.
     */
    protected function renderGroupedItem(string $fieldName, array $fieldConfig, string $baseFieldName, int $index, array $item, bool $collapsed, bool $isTemplate = false): void
    {
        $fields = $fieldConfig['fields'] ?? [];
        $titleField = (string) ($fieldConfig['item_title'] ?? '');
        $label = (string) ($fieldConfig['item_label'] ?? rex_i18n::rawMsg('builder_repeater_item'));
        $title = '' !== $titleField && is_scalar($item[$titleField] ?? null) ? trim(strip_tags((string) $item[$titleField])) : '';

        // Felder ohne Register kommen in das erste, sonst gingen ihre Werte beim Speichern verloren
        $groups = [];
        $assigned = [];
        foreach ($fieldConfig['field_groups'] as $key => $group) {
            $names = array_values(array_filter((array) ($group['fields'] ?? []), static fn ($name): bool => isset($fields[$name]) && !in_array($name, $assigned, true)));
            if ([] === $names) {
                continue;
            }
            $assigned = array_merge($assigned, $names);
            $groups[$key] = ['label' => (string) ($group['label'] ?? $key), 'icon' => (string) ($group['icon'] ?? ''), 'fields' => $names];
        }
        $rest = array_values(array_diff(array_keys($fields), $assigned));
        if ([] !== $rest) {
            $first = array_key_first($groups);
            if (null === $first) {
                $groups['_'] = ['label' => $label, 'icon' => '', 'fields' => $rest];
            } else {
                $groups[$first]['fields'] = array_merge($groups[$first]['fields'], $rest);
            }
        }

        $itemId = ($isTemplate ? 'repeater_item_template_' : 'repeater_item_') . uniqid();
        $open = !$collapsed || $isTemplate;
        echo '<div class="repeater-item repeater-item-grouped' . ($isTemplate ? ' repeater-item-template' : '') . ($open ? '' : ' is-collapsed') . '"'
            . ' data-index="' . $index . '" id="' . $itemId . '" data-title-field="' . rex_escape($titleField) . '" data-item-label="' . rex_escape($label) . '"'
            . ($isTemplate ? ' style="display:none;"' : '') . '>';

        $up = rex_escape(rex_i18n::msg('builder_repeater_up'));
        $down = rex_escape(rex_i18n::msg('builder_repeater_down'));
        $remove = rex_escape(rex_i18n::msg('builder_repeater_remove'));
        echo '<div class="repeater-head">'
            . '<button type="button" class="repeater-toggle" aria-expanded="' . ($open ? 'true' : 'false') . '">'
            . '<i class="fa fa-chevron-down" aria-hidden="true"></i><span class="repeater-number"></span>'
            . '<span class="repeater-title">' . rex_escape('' !== $title ? $title : $label) . '</span></button>'
            . '<span class="repeater-actions">'
            . '<button type="button" class="btn btn-xs btn-default btn-move-up" title="' . $up . '" aria-label="' . $up . '"><i class="fa fa-arrow-up" aria-hidden="true"></i></button>'
            . '<button type="button" class="btn btn-xs btn-default btn-move-down" title="' . $down . '" aria-label="' . $down . '"><i class="fa fa-arrow-down" aria-hidden="true"></i></button>'
            . '<button type="button" class="btn btn-xs btn-default btn-remove-repeater" title="' . $remove . '" aria-label="' . $remove . '"><i class="fa fa-trash" aria-hidden="true"></i></button>'
            . '</span></div>';

        echo '<div class="repeater-body">';
        if (count($groups) > 1) {
            echo '<ul class="nav nav-tabs repeater-tabs" role="tablist">';
            $active = true;
            foreach ($groups as $key => $group) {
                echo '<li role="presentation"' . ($active ? ' class="active"' : '') . '><a href="#" role="tab" data-repeater-tab="' . rex_escape((string) $key) . '"'
                    . ' aria-selected="' . ($active ? 'true' : 'false') . '" tabindex="' . ($active ? '0' : '-1') . '">'
                    . ('' !== $group['icon'] ? '<i class="fa ' . rex_escape($group['icon']) . '" aria-hidden="true"></i> ' : '') . rex_escape($group['label']) . '</a></li>';
                $active = false;
            }
            echo '</ul>';
        }
        $active = true;
        foreach ($groups as $key => $group) {
            echo '<div class="repeater-panel' . ($active ? ' active' : '') . '" role="tabpanel" data-repeater-panel="' . rex_escape((string) $key) . '" aria-label="' . rex_escape($group['label']) . '">';
            $map = [];
            foreach ($group['fields'] as $name) {
                $map[$name] = $fields[$name];
            }
            FieldRegistry::renderFieldRowsGroup(
                $map,
                [],
                static function (string $subFieldName, array $subFieldConfig) use ($fieldName, $baseFieldName, $index, $item): void {
                    FieldRegistry::renderField($fieldName . '[' . $index . '][' . $subFieldName . ']', $subFieldConfig, [$baseFieldName => [$index => $item]]);
                }
            );
            echo '</div>';
            $active = false;
        }
        echo '</div></div>';
    }

    /**
     * Rendert ein Template-Item (für JS-Klonen)
     */
    protected function renderTemplateItem(string $fieldName, array $fieldConfig, string $baseFieldName, array $itemModalFields, array $triggerModals, bool $hasItemModal): void
    {
        $templateId = 'repeater_item_template_' . uniqid();
        
        // Arrays zum Sammeln der Modals (werden am Ende gerendert)
        $modalsToRender = [];
        
        echo '<div class="repeater-item repeater-item-template" data-index="0" id="' . $templateId . '" style="display:none;">';
        
        $this->renderMoveButtons();

        // Item-Modal Button am Anfang (ohne trigger_after) - nur Button rendern, Modal später
        if ($hasItemModal) {
            $this->renderItemModalButton($templateId, $fieldConfig);
            $modalsToRender['item_modal'] = ['itemId' => $templateId, 'index' => 0, 'item' => []];
        }

        $self = $this;
        FieldRegistry::renderFieldRowsGroup(
            $fieldConfig['fields'],
            $itemModalFields,
            function (string $subFieldName, array $subFieldConfig) use ($self, $fieldName, $fieldConfig, $baseFieldName, $templateId, $triggerModals, &$modalsToRender): void {
                $fullFieldName = $fieldName . '[0][' . $subFieldName . ']';
                $subData = [$baseFieldName => [0 => []]];
                FieldRegistry::renderField($fullFieldName, $subFieldConfig, $subData);

                // Trigger-Modal Button(s) nach diesem Feld
                if (isset($triggerModals[$subFieldName])) {
                    foreach ($triggerModals[$subFieldName] as $modalKey) {
                        $self->renderFieldModalButton($templateId, $fieldConfig, $modalKey);
                        $modalsToRender[$modalKey] = ['itemId' => $templateId, 'index' => 0, 'item' => [], 'modalKey' => $modalKey];
                    }
                }
            }
        );

        echo '<button type="button" class="btn btn-sm btn-danger btn-remove-repeater"><i class="fa fa-trash"></i></button>';
        
        // JETZT alle Modals am Ende rendern (Bootstrap findet sie dann korrekt per data-target)
        foreach ($modalsToRender as $type => $data) {
            if ($type === 'item_modal') {
                $this->renderItemModalDialog($data['itemId'], $data['index'], $fieldName, $fieldConfig, $data['item'], $baseFieldName);
            } else {
                $this->renderFieldModalDialog($data['itemId'], $data['index'], $fieldName, $fieldConfig, $data['item'], $baseFieldName, $data['modalKey']);
            }
        }
        
        echo '</div>';
    }

    /**
     * Rendert ein einzelnes Repeater-Item
     */
    protected function renderItem(string $fieldName, array $fieldConfig, string $baseFieldName, int $index, array $item, array $itemModalFields, array $triggerModals, bool $hasItemModal): void
    {
        $itemId = 'repeater_item_' . uniqid();
        
        // Arrays zum Sammeln der Modals (werden am Ende gerendert)
        $modalsToRender = [];
        
        echo '<div class="repeater-item" data-index="' . $index . '" id="' . $itemId . '">';
        
        $this->renderMoveButtons();

        // Item-Modal Button am Anfang (ohne trigger_after) - nur Button rendern, Modal später
        if ($hasItemModal) {
            $this->renderItemModalButton($itemId, $fieldConfig);
            $modalsToRender['item_modal'] = ['itemId' => $itemId, 'index' => $index, 'item' => $item];
        }

        $self = $this;
        FieldRegistry::renderFieldRowsGroup(
            $fieldConfig['fields'],
            $itemModalFields,
            function (string $subFieldName, array $subFieldConfig) use ($self, $fieldName, $fieldConfig, $baseFieldName, $index, $item, $itemId, $triggerModals, &$modalsToRender): void {
                $fullFieldName = $fieldName . '[' . $index . '][' . $subFieldName . ']';
                $subData = [$baseFieldName => [$index => $item]];
                FieldRegistry::renderField($fullFieldName, $subFieldConfig, $subData);

                // Trigger-Modal Button(s) nach diesem Feld
                if (isset($triggerModals[$subFieldName])) {
                    foreach ($triggerModals[$subFieldName] as $modalKey) {
                        $self->renderFieldModalButton($itemId, $fieldConfig, $modalKey);
                        $modalsToRender[$modalKey] = ['itemId' => $itemId, 'index' => $index, 'item' => $item, 'modalKey' => $modalKey];
                    }
                }
            }
        );

        echo '<button type="button" class="btn btn-sm btn-danger btn-remove-repeater"><i class="fa fa-trash"></i></button>';
        
        // JETZT alle Modals am Ende rendern (Bootstrap findet sie dann korrekt per data-target)
        foreach ($modalsToRender as $type => $data) {
            if ($type === 'item_modal') {
                $this->renderItemModalDialog($data['itemId'], $data['index'], $fieldName, $fieldConfig, $data['item'], $baseFieldName);
            } else {
                $this->renderFieldModalDialog($data['itemId'], $data['index'], $fieldName, $fieldConfig, $data['item'], $baseFieldName, $data['modalKey']);
            }
        }
        
        echo '</div>';
    }

    /**
     * Rendert die Move-Buttons
     */
    protected function renderMoveButtons(): void
    {
        echo '<div class="move-buttons">';
        echo '<button type="button" class="btn-move btn-move-up" title="Nach oben"><i class="fa fa-chevron-up"></i></button>';
        echo '<button type="button" class="btn-move btn-move-down" title="Nach unten"><i class="fa fa-chevron-down"></i></button>';
        echo '</div>';
    }

    /**
     * Rendert nur den Item-Modal Button (Modal-Dialog wird später gerendert)
     */
    protected function renderItemModalButton(string $itemId, array $fieldConfig): void
    {
        $modalId = $itemId . '_item_modal';
        $modalConfig = $fieldConfig['item_modal'];
        $label = $modalConfig['label'] ?? 'Erweiterte Optionen';
        $icon = $modalConfig['icon'] ?? 'fa-ellipsis-h';

        echo '<div class="form-group">';
        echo '<button type="button" class="btn btn-default btn-sm btn-block" data-toggle="modal" data-target="#' . $modalId . '">';
        echo '<i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label);
        echo '</button>';
        echo '</div>';
    }

    /**
     * Rendert den Item-Modal Dialog (ohne Button)
     */
    protected function renderItemModalDialog(string $itemId, int $index, string $fieldName, array $fieldConfig, array $item, string $baseFieldName): void
    {
        $modalId = $itemId . '_item_modal';
        $modalConfig = $fieldConfig['item_modal'];
        $label = $modalConfig['label'] ?? 'Erweiterte Optionen';
        $icon = $modalConfig['icon'] ?? 'fa-ellipsis-h';
        $dialogClass = $this->resolveModalDialogClass($modalConfig);

        echo '<div class="modal fade" id="' . $modalId . '" tabindex="-1" role="dialog">';
        echo '<div class="' . rex_escape($dialogClass) . '" role="document">';
        echo '<div class="modal-content">';
        echo '<div class="modal-header">';
        echo '<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>';
        echo '<h4 class="modal-title"><i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label) . '</h4>';
        echo '</div>';
        echo '<div class="modal-body" style="text-align: left;">';

        if (isset($modalConfig['fields']) && is_array($modalConfig['fields'])) {
            foreach ($modalConfig['fields'] as $subFieldName) {
                if (isset($fieldConfig['fields'][$subFieldName])) {
                    $fullFieldName = $fieldName . '[' . $index . '][' . $subFieldName . ']';
                    $subData = [$baseFieldName => [$index => $item]];
                    FieldRegistry::renderField($fullFieldName, $fieldConfig['fields'][$subFieldName], $subData);
                }
            }
        }

        echo '</div>';
        echo '<div class="modal-footer">';
        echo '<button type="button" class="btn btn-primary" data-dismiss="modal">Übernehmen</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Rendert nur den Field-Modal Button (Modal-Dialog wird später gerendert)
     */
    protected function renderFieldModalButton(string $itemId, array $fieldConfig, string $modalKey): void
    {
        $modalConfig = $fieldConfig[$modalKey];
        $modalId = $itemId . '_' . $modalKey;
        $label = $modalConfig['label'] ?? 'Optionen';
        $icon = $modalConfig['icon'] ?? 'fa-sliders';

        echo '<div class="form-group">';
        echo '<button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#' . $modalId . '">';
        echo '<i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label);
        echo '</button>';
        echo '</div>';
    }

    /**
     * Rendert den Field-Modal Dialog (ohne Button)
     */
    protected function renderFieldModalDialog(string $itemId, int $index, string $fieldName, array $fieldConfig, array $item, string $baseFieldName, string $modalKey): void
    {
        $modalConfig = $fieldConfig[$modalKey];
        $modalId = $itemId . '_' . $modalKey;
        $label = $modalConfig['label'] ?? 'Optionen';
        $icon = $modalConfig['icon'] ?? 'fa-sliders';
        $dialogClass = $this->resolveModalDialogClass($modalConfig);

        echo '<div class="modal fade" id="' . $modalId . '" tabindex="-1" role="dialog">';
        echo '<div class="' . rex_escape($dialogClass) . '" role="document">';
        echo '<div class="modal-content">';
        echo '<div class="modal-header">';
        echo '<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>';
        echo '<h4 class="modal-title"><i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label) . '</h4>';
        echo '</div>';
        echo '<div class="modal-body" style="text-align: left;">';

        if (isset($modalConfig['fields']) && is_array($modalConfig['fields'])) {
            $modalFieldMap = [];
            foreach ($modalConfig['fields'] as $subFieldName) {
                if (isset($fieldConfig['fields'][$subFieldName])) {
                    $modalFieldMap[$subFieldName] = $fieldConfig['fields'][$subFieldName];
                }
            }
            FieldRegistry::renderFieldRowsGroup(
                $modalFieldMap,
                [],
                function (string $subFieldName, array $subFieldConfig) use ($fieldName, $index, $item, $baseFieldName): void {
                    $fullFieldName = $fieldName . '[' . $index . '][' . $subFieldName . ']';
                    $subData = [$baseFieldName => [$index => $item]];
                    FieldRegistry::renderField($fullFieldName, $subFieldConfig, $subData);
                }
            );
        }

        echo '</div>';
        echo '<div class="modal-footer">';
        echo '<button type="button" class="btn btn-primary" data-dismiss="modal">Übernehmen</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @deprecated Alte Methode - wird nicht mehr verwendet (Button und Dialog sind nun getrennt)
     */
    protected function renderItemModal(string $itemId, int $index, string $fieldName, array $fieldConfig, array $item, string $baseFieldName): void
    {
        $modalId = $itemId . '_item_modal';
        $modalConfig = $fieldConfig['item_modal'];
        $label = $modalConfig['label'] ?? 'Erweiterte Optionen';
        $icon = $modalConfig['icon'] ?? 'fa-cog';
        $dialogClass = $this->resolveModalDialogClass($modalConfig);

        echo '<div class="form-group">';
        echo '<button type="button" class="btn btn-default btn-sm btn-block" data-toggle="modal" data-target="#' . $modalId . '">';
        echo '<i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label);
        echo '</button>';
        echo '</div>';

        echo '<div class="modal fade" id="' . $modalId . '" tabindex="-1" role="dialog">';
        echo '<div class="' . rex_escape($dialogClass) . '" role="document">';
        echo '<div class="modal-content">';
        echo '<div class="modal-header">';
        echo '<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>';
        echo '<h4 class="modal-title"><i class="fa ' . rex_escape($icon) . '"></i> ' . rex_escape($label) . '</h4>';
        echo '</div>';
        echo '<div class="modal-body" style="text-align: left;">';

        if (isset($modalConfig['fields']) && is_array($modalConfig['fields'])) {
            $modalFieldMap = [];
            foreach ($modalConfig['fields'] as $subFieldName) {
                if (isset($fieldConfig['fields'][$subFieldName])) {
                    $modalFieldMap[$subFieldName] = $fieldConfig['fields'][$subFieldName];
                }
            }
            FieldRegistry::renderFieldRowsGroup(
                $modalFieldMap,
                [],
                function (string $subFieldName, array $subFieldConfig) use ($fieldName, $index, $item, $baseFieldName): void {
                    $fullFieldName = $fieldName . '[' . $index . '][' . $subFieldName . ']';
                    $subData = [$baseFieldName => [$index => $item]];
                    FieldRegistry::renderField($fullFieldName, $subFieldConfig, $subData);
                }
            );
        }

        echo '</div>';
        echo '<div class="modal-footer">';
        echo '<button type="button" class="btn btn-primary" data-dismiss="modal">Übernehmen</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $modalConfig
     */
    protected function resolveModalDialogClass(array $modalConfig): string
    {
        $size = strtolower(trim((string) ($modalConfig['modal_size'] ?? 'md')));
        $allowed = ['sm', 'md', 'lg', 'xl', 'full'];
        if (!in_array($size, $allowed, true)) {
            $size = 'md';
        }

        if ($size === 'full') {
            return 'modal-dialog modal-lg modal-builder-full';
        }

        if ($size === 'md') {
            return 'modal-dialog';
        }

        return 'modal-dialog modal-' . $size;
    }
}
