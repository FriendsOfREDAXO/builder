<?php

namespace FriendsOfREDAXO\Builder;

/**
 * Builder module: all elements in one REDAXO module (one slice holds a list of blocks).
 *
 * Input:  echo Module::createWithValue(1, null, ['framework' => 'uikit'])->getEditor();
 * Output: echo Module::createWithValue(1, $this->getCurrentSlice()->getValue(1), ['framework' => 'uikit'])->renderOutput();
 *
 * Since 2.0 there are no single modules per element any more. Elements are used in YForm (value content_builder),
 * in the builder module, and in columns (fluid_columns) through the builder module.
 * Old single module slices are converted with `builder:migrate --modules`.
 */
final class Module
{
    /**
     * Builder editor/output for a REDAXO module.
     *
     * @param int $valueId REX_VALUE slot (1-20)
     * @param mixed $rawValue stored value (JSON) or null to read it from the current slice
     * @param array<string, mixed> $options framework, label, description, allowed_elements, …
     */
    public static function createWithValue(int $valueId = 1, mixed $rawValue = null, array $options = []): ModuleBuilder
    {
        return ModuleBuilder::create($valueId, $rawValue, $options);
    }
}
