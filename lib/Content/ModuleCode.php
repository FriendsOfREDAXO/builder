<?php

namespace FriendsOfREDAXO\Builder\Content;

use function array_unique;
use function array_values;
use function is_scalar;
use function trim;
use function var_export;

/**
 * Input/output code of the builder module (one REDAXO module for all elements).
 */
final class ModuleCode
{
    /**
     * @param array<mixed> $allowedElements
     */
    public static function input(string $framework, int $valueId, array $allowedElements = []): string
    {
        $allowed = self::export($allowedElements);
        $frameworkCode = var_export(self::framework($framework), true);

        return <<<PHP
            <?php
            use FriendsOfREDAXO\\Builder\\Module;
            /**
             * Modul: Builder
             */
            \$builder = Module::createWithValue({$valueId}, null, [
                'framework' => {$frameworkCode},
                'label' => rex_i18n::msg('builder_title'),
                'description' => rex_i18n::msg('builder_intro'),
                'allowed_elements' => {$allowed},
            ]);

            echo \$builder->getEditor();
            ?>
            PHP;
    }

    /**
     * @param array<mixed> $allowedElements
     */
    public static function output(string $framework, int $valueId, array $allowedElements = []): string
    {
        $allowed = self::export($allowedElements);
        $frameworkCode = var_export(self::framework($framework), true);

        return <<<PHP
            <?php
            use FriendsOfREDAXO\\Builder\\Module;

            \$slice = \$this->getCurrentSlice();
            \$builder = Module::createWithValue({$valueId}, \$slice->getValue({$valueId}), [
                'framework' => {$frameworkCode},
                'allowed_elements' => {$allowed},
                'context' => \$this,
            ]);

            echo \$builder->renderOutput();
            ?>
            PHP;
    }

    private static function framework(string $framework): string
    {
        $framework = trim($framework);

        return '' !== $framework ? $framework : 'uikit';
    }

    /**
     * @param array<mixed> $elements
     */
    private static function export(array $elements): string
    {
        $keys = [];
        foreach ($elements as $element) {
            $element = is_scalar($element) ? trim((string) $element) : '';
            if ('' !== $element) {
                $keys[] = $element;
            }
        }

        return var_export(array_values(array_unique($keys)), true);
    }
}
