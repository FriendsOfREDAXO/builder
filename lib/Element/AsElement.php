<?php

namespace FriendsOfREDAXO\Builder\Element;

use Attribute;

/**
 * Marks a class as builder element – the counterpart of fluid's #[AsFluidBlock].
 *
 *     #[AsElement('teaser', 'Teaser', icon: 'fa fa-newspaper-o', category: 'content')]
 *     final class Teaser extends Element
 *     {
 *         public static function fields(): array { return ['title' => ['type' => 'text', 'label' => 'Titel']]; }
 *     }
 *
 * Register the class in the boot.php of your addon with `Catalog::register(Teaser::class)` (REDAXO 5 has no
 * class discovery; on REDAXO 6 the attribute alone will be enough).
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class AsElement
{
    /**
     * @param string $key unique element key; stored as `module` in the block data
     * @param string $label name in the element menu
     * @param string $icon icon classes (Font Awesome)
     * @param string $category group in the element menu (`10:Inhalt` sorts by the number)
     * @param string $description short help text
     * @param string $version version of the element (shown in the module overview)
     * @param string $addon addon that ships the element (for the addon filter in the settings); empty = detected from the class file
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $icon = 'fa fa-cube',
        public string $category = '',
        public string $description = '',
        public string $version = '',
        public string $addon = '',
    ) {}
}
