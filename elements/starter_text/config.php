<?php
/**
 * Starter Text - sehr einfaches Textelement
 */

use FriendsOfREDAXO\Builder\Starter\StarterConfig;

$elementConfig = StarterConfig::class;

return [
    'label' => 'Text',
    'icon' => 'fa fa-align-left',
    'description' => 'Einfacher Textblock mit TinyMCE (Profil: default).',
    'version' => '1.13.0',
    'category' => 'standards',
    'field_groups' => [
        'content_tab' => [
            'label' => 'Inhalt',
            'icon' => 'fa-file-text-o',
            'fields' => ['headline', 'headline_level', 'text', 'downloads', 'media', 'margin_top'],
        ],
        'section_settings_tab' => [
            'label' => 'Sektion',
            'icon' => 'fa-columns',
            'fields' => $elementConfig::getOptionalSectionFieldNames(),
        ],
    ],
    'fields' => array_merge([
        'headline' => [
            'type' => 'text',
            'label' => 'Überschrift (optional)',
            'col' => 9,
        ],
        'headline_level' => [
            'type' => 'choice',
            'label' => 'Ebene',
            'choices' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'],
            'default' => 'h2',
            'col' => 3,
        ],
        'text' => [
            'type' => 'tinymce',
            'profile' => 'default',
            'label' => 'Text',
        ],
        'downloads' => [
            'type' => 'be_media_list',
            'label' => 'Downloads (optional)',
            'notice' => 'Titel und Dateigröße kommen aus dem Medienpool.',
        ],
        'media' => [
            'type' => 'be_media_list',
            'label' => 'Bilder und Videos (optional)',
        ],
        'margin_top' => [
            'type' => 'choice',
            'label' => 'Abstand davor',
            'choices' => ['' => 'keiner', 'uk-margin-top' => 'normal', 'uk-margin-medium-top' => 'mittel', 'uk-margin-large-top' => 'groß'],
            'default' => '',
        ],
    ], $elementConfig::getOptionalSectionFields()),
];
