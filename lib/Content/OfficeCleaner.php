<?php

namespace FriendsOfREDAXO\Builder\Content;

use function is_array;
use function is_string;

/**
 * Removes markup that Microsoft Office (Word, Outlook) leaves in HTML: conditional comments with <xml>
 * and <style> blocks, StartFragment/EndFragment markers, o:/w:/v:/m: tags, Mso* classes and mso-* styles.
 *
 * TinyMCE's cleanpaste plugin already does this on paste; this is the safety net for HTML that arrives
 * another way (source code dialog, imports, old content). Values without Office markers stay untouched.
 */
final class OfficeCleaner
{
    private const MARKERS = ['mso', '<o:', '<w:', '<v:', '<m:', '<xml', 'Fragment-->', '[if', '[endif'];

    public static function needsCleaning(string $html): bool
    {
        foreach (self::MARKERS as $marker) {
            if (false !== stripos($html, $marker)) {
                return true;
            }
        }

        return false;
    }

    public static function clean(string $html): string
    {
        if (!self::needsCleaning($html)) {
            return $html;
        }

        $patterns = [
            // <!--[if gte mso 9]><xml>…</xml><![endif]-->, also with a space after <!-- (as stored by some editors)
            '~<!--\s*\[if[^\]]*\]>.*?<!\[endif\]\s*-->~is',
            // downlevel-revealed: <![if !supportLists]>·<![endif]> (Word's fake list bullets)
            '~<!\[if[^\]]*\]>.*?<!\[endif\]>~is',
            // left-over single markers
            '~<!--\s*\[(?:if[^\]]*|endif)\]\s*-->~i',
            '~<!--\s*(?:Start|End)Fragment\s*-->~i',
            '~<xml\b[^>]*>.*?</xml>~is',
            '~<style\b[^>]*>(?:(?!</style>).)*?mso-.*?</style>~is',
            '~</?(?:o|w|v|m|st1):[a-z][^>]*>~i',
        ];
        $original = $html;
        $html = (string) preg_replace($patterns, '', $html);

        // Mso* classes and mso-* style declarations inside tags
        $html = (string) preg_replace_callback(
            '~\s(class|style)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))~i',
            static function (array $m): string {
                $name = strtolower($m[1]);
                $value = ($m[2] ?? '') . ($m[3] ?? '') . ($m[4] ?? '');
                if (false === stripos($value, 'mso')) {
                    return $m[0];
                }
                if ('class' === $name) {
                    $tokens = array_filter(preg_split('~\s+~', trim($value)) ?: [], static fn (string $c): bool => '' !== $c && 0 !== stripos($c, 'mso'));
                    $value = implode(' ', $tokens);
                } else {
                    $rules = array_filter(array_map('trim', explode(';', $value)), static function (string $rule): bool {
                        $property = strtolower(trim(explode(':', $rule, 2)[0]));

                        return '' !== $rule && !str_starts_with($property, 'mso-') && 'tab-stops' !== $property;
                    });
                    $value = implode('; ', $rules);
                }

                return '' === $value ? '' : ' ' . $m[1] . '="' . $value . '"';
            },
            $html,
        );

        if ($html === $original) {
            return $html;
        }

        // paragraphs that only held Office markup
        return (string) preg_replace('~<p>\s*</p>\s*~i', '', $html);
    }

    /**
     * Cleans all strings in a (nested) data array.
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function cleanData(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = self::clean($value);
            } elseif (is_array($value)) {
                $data[$key] = self::cleanData($value);
            }
        }

        return $data;
    }
}
