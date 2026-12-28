<?php

namespace FriendsOfREDAXO\Builder\Content;

use FriendsOfREDAXO\Builder\Config\ThemeProviderBridge;
use FriendsOfREDAXO\Builder\Helper;
use rex_i18n;
use rex_view;

use function is_array;
use function is_string;

/**
 * Keeps single modules of builder 1.x (one module per element) running after the update to 2.0 until
 * `builder:migrate --modules` has converted them: the output renders the element as before, the input
 * shows a notice and keeps the stored value. New single modules cannot be created any more.
 *
 * @deprecated 2.0 run `builder:migrate --modules`; removed in 3.0
 */
final class LegacySingleModule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(
        private readonly string $type,
        mixed $rawValue,
        private readonly string $framework,
        private readonly int $valueId,
    ) {
        if (is_string($rawValue) && '' !== $rawValue) {
            $decoded = json_decode(html_entity_decode($rawValue, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            $this->data = is_array($decoded) ? self::flat($decoded) : [];
        } elseif (is_array($rawValue)) {
            $this->data = self::flat($rawValue);
        }
    }

    public function renderOutput(): string
    {
        if ([] === $this->data) {
            return '';
        }
        $json = json_encode([['id' => BlockData::uid(), 'type' => $this->type, 'online' => true, 'data' => $this->data]], JSON_UNESCAPED_UNICODE);

        return is_string($json) ? Helper::outputRaw($json, ThemeProviderBridge::normalizeFramework($this->framework)) : '';
    }

    public function renderInput(): string
    {
        $value = json_encode($this->data, JSON_UNESCAPED_UNICODE);

        return rex_view::warning(rex_i18n::msg('builder_legacy_single_module_notice'))
            . '<input type="hidden" name="REX_INPUT_VALUE[' . $this->valueId . ']" value="' . rex_escape(is_string($value) && '[]' !== $value ? $value : '') . '">';
    }

    /**
     * @param array<mixed> $value
     * @return array<string, mixed>
     */
    private static function flat(array $value): array
    {
        // {type, data} or [{type, data}] (as stored by some 1.x versions) or the plain field data
        if (array_is_list($value) && isset($value[0]) && is_array($value[0])) {
            $value = $value[0];
        }
        if (isset($value['data']) && is_array($value['data'])) {
            $value = $value['data'];
        }
        $out = [];
        foreach ($value as $key => $item) {
            $out[(string) $key] = $item;
        }

        return $out;
    }
}
