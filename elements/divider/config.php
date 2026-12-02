<?php
/**
 * Trennlinie Element - Konfiguration mit zentraler Config
 */

// Zentrale Konfigurationsklasse
$config = \FriendsOfREDAXO\Builder\Starter\StarterConfig::class;
$hasThemeBuilder = $config::hasThemeBuilder();

// Dynamische Farboptionen
$colorOptions = [
    'default' => 'Standard (Grau)',
    'primary' => 'Primary',
    'secondary' => 'Secondary',
    'success' => 'Success',
    'warning' => 'Warning',
    'danger' => 'Danger',
];

// Theme-Provider Farben nur als Strings hinzufügen
if ($hasThemeBuilder) {
    $themeColors = \FriendsOfREDAXO\Builder\Config\ThemeProviderBridge::getTextColorOptions('uikit');
    if (is_array($themeColors)) {
        foreach ($themeColors as $key => $value) {
            // Nur hinzufügen wenn Wert ein String ist, nicht array
            if (is_string($value)) {
                $colorOptions[$key] = $value;
            }
        }
    }
}

// Abstände: Schlüssel unverändert (bestehende Elemente sehen gleich aus), Namen nach der UIkit-Skala
$spacingChoices = [
    'none' => 'Keine',
    'small' => 'Klein (uk-margin-small)',
    'medium' => 'Standard (uk-margin)',
    'uk_medium' => 'Mittel (uk-margin-medium)',
    'large' => 'Groß (uk-margin-large)',
    'xlarge' => 'Sehr groß (uk-margin-xlarge)',
];

return [
    'label' => 'Trennelement',
    'icon' => 'fa fa-minus',
    'description' => 'Trennelement oder Abstandselement mit verschiedenen Styles',
    'version' => '1.14.0',
    'category' => 'layout',
    'settings_modal' => [
        'label' => 'Section-Einstellungen',
        'icon' => 'fa-cog',
        'fields' => $config::getOptionalSectionFieldNames()
    ],
    'fields' => array_merge(
        // Element-spezifische Felder
        [
        'style' => [
            'type' => 'choice',
            'label' => 'Style',
            'choices' => [
                'none' => 'Keine Linie (nur Abstand)',
                'simple' => 'Einfache Linie (uk-hr)',
                'double' => 'Doppelte Linie',
                'dotted' => 'Gepunktet',
                'dashed' => 'Gestrichelt',
                'thick' => 'Dicke Linie',
                'gradient' => 'Farbverlauf',
                'icon' => 'Linie mit Icon (uk-divider-icon)',
                'text' => 'Linie mit Text',
                'scroll' => 'Scroll-Animation (Chevron)',
                'uk_divider_small' => 'Kurze Linie (uk-divider-small)',
                'uk_divider_vertical' => 'Senkrechte Linie (uk-divider-vertical)',
                'uk_heading_line' => 'Text zwischen Linien (uk-heading-line)',
            ],
            'default' => 'simple'
        ],
        'icon' => [
            'type' => 'text',
            'label' => 'Icon Klasse',
            'notice' => 'z. B. fa fa-star (UIkit zeigt das eigene Trenner-Symbol)',
            'default' => 'fa fa-star',
            'visible_if' => ['style' => ['icon']],
        ],
        'text' => [
            'type' => 'text',
            'label' => 'Text',
            'visible_if' => ['style' => ['text', 'uk_heading_line']],
        ],
        'text_position' => [
            'type' => 'choice',
            'label' => 'Ausrichtung',
            'choices' => [
                'center' => 'Mitte',
                'left' => 'Links',
                'right' => 'Rechts',
            ],
            'default' => 'center',
            'visible_if' => ['style' => ['text', 'uk_heading_line', 'uk_divider_small', 'uk_divider_vertical']],
        ],
        'color' => [
            'type' => 'choice',
            'label' => 'Farbe',
            'choices' => $colorOptions,
            'default' => 'default',
            'visible_if' => ['style' => ['simple', 'double', 'dotted', 'dashed', 'thick', 'gradient', 'text']],
        ],
        'width' => [
            'type' => 'choice',
            'label' => 'Breite',
            'choices' => [
                'full' => '100%',
                'wide' => '80%',
                'medium' => '60%',
                'narrow' => '40%'
            ],
            'default' => 'full',
            'visible_if' => ['style' => ['simple', 'double', 'dotted', 'dashed', 'thick', 'gradient', 'icon', 'text', 'uk_heading_line']],
        ],
        'spacing_top' => [
            'type' => 'choice',
            'label' => 'Abstand oben',
            'choices' => $spacingChoices,
            'default' => 'medium'
        ],
        'spacing_bottom' => [
            'type' => 'choice',
            'label' => 'Abstand unten',
            'choices' => $spacingChoices,
            'default' => 'medium'
        ],
        'scroll_anchor' => [
            'type' => 'text',
            'label' => 'Scroll Ziel-ID',
            'notice' => 'ID des Elements, zu dem gescrollt werden soll, z. B. #mein-element',
            'default' => '#',
            'visible_if' => ['style' => ['scroll']],
        ]
        ],
        
        // Section-Felder aus zentraler Config
        $config::getOptionalSectionFields()
    ),
];
