<?php

namespace FriendsOfREDAXO\Builder\Content;

use function is_array;
use function is_string;

/**
 * Removes what Microsoft Word leaves in HTML: Word's conditional comments (with <xml>, o:/w: tags or
 * Word style definitions), StartFragment/EndFragment markers, o:/w:/m:/st1: tags, Mso* classes and
 * mso-* style declarations.
 *
 * TinyMCE's cleanpaste plugin already cleans pastes; this is the safety net for HTML that arrives another
 * way (source code dialog, imports, old content). Rules:
 * - only Word fingerprints are removed: Outlook blocks of e-mail HTML (`<!--[if mso]>…`, VML) stay
 * - attributes are changed only inside real tags (text like `&lt;p class="MsoNormal"&gt;` stays) and
 *   only outside comments; the quote character and all other declarations stay as written
 * - empty paragraphs are removed only when the cleanup emptied them
 * Values without Word markers are returned unchanged.
 */
final class OfficeCleaner
{
    private const MARKERS = ['mso', '<o:', '<w:', '<m:', '<st1:', '<xml', 'Fragment-->', '[if', '[endif'];

    /** a complete start/end tag; quoted attribute values may contain ">" */
    private const TAG = '~<(/?)([a-zA-Z][a-zA-Z0-9:-]*)((?:\s+[^\s"\'>/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+))?|\s*/)*)\s*>~';

    private const EMPTY_P = "\u{E000}cb-p\u{E000}";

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
        $original = $html;

        // empty paragraphs written by the author are kept (restored at the end)
        $html = (string) preg_replace('~<p>(\s*)</p>~i', self::EMPTY_P . '$1' . self::EMPTY_P, $html);

        // Word's conditional comments – only with Word content; Outlook blocks of e-mail HTML stay
        $html = (string) preg_replace_callback(
            '~<!--\s*\[if[^\]]*\]>(.*?)<!\[endif\]\s*-->~is',
            static fn (array $m): string => self::isWordBlock($m[1]) ? '' : $m[0],
            $html,
        );
        // Word's list helpers: <![if !supportLists]>·<![endif]> (fake bullet), comment markers <!--[if !supportLists]-->…<!--[endif]-->
        $html = (string) preg_replace('~<!\[if\s+!support[a-z]+\]>.*?<!\[endif\]>~is', '', $html);
        $html = (string) preg_replace('~<!--\s*\[if\s+!support[a-z]+\]\s*-->(.*?)<!--\s*\[endif\]\s*-->~is', '$1', $html);
        $html = (string) preg_replace('~<!--\s*\[if\s+!support[a-z]+\]\s*-->~i', '', $html);
        $html = (string) preg_replace('~<!--\s*(?:Start|End)Fragment\s*-->~i', '', $html);

        // tags, attributes and Word blocks only outside of the remaining comments
        $parts = preg_split('~(<!--.*?-->)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        foreach ($parts as $i => $part) {
            if (str_starts_with($part, '<!--')) {
                continue;
            }
            $part = (string) preg_replace('~<style\b[^>]*>(?:(?!</style>).)*?mso-style-.*?</style>~is', '', $part);
            $part = (string) preg_replace('~<xml\b[^>]*>.*?</xml>~is', '', $part);
            $parts[$i] = (string) preg_replace_callback(self::TAG, self::cleanTag(...), $part);
        }
        $html = implode('', $parts);

        // paragraphs emptied by the cleanup (the author's own ones are placeholders here)
        $html = (string) preg_replace('~<p>\s*</p>\s*~i', '', $html);
        $html = (string) preg_replace('~' . self::EMPTY_P . '(\s*)' . self::EMPTY_P . '~u', '<p>$1</p>', $html);

        return $html === $original ? $original : $html;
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

    private static function isWordBlock(string $content): bool
    {
        return 1 === preg_match('~<xml\b|</?(?:o|w|m):[a-z]|mso-style-|MsoNormal~i', $content);
    }

    /**
     * @param array<int|string, string> $m
     */
    private static function cleanTag(array $m): string
    {
        // Word's namespaced tags (<o:p>, <w:sdt>, <st1:place> …); VML (v:) stays for e-mail HTML
        if (1 === preg_match('~^(?:o|w|m|st1):~i', $m[2])) {
            return '';
        }
        if ('/' === $m[1] || false === stripos($m[3], 'mso')) {
            return $m[0];
        }

        $attributes = (string) preg_replace_callback(
            '~(\s+)(class|style)(\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))~i',
            static function (array $a): string {
                $single = isset($a[5]) && '' !== $a[5];
                $value = ($a[4] ?? '') . ($a[5] ?? '') . ($a[6] ?? '');
                if (false === stripos($value, 'mso')) {
                    return $a[0];
                }
                if ('class' === strtolower($a[2])) {
                    $tokens = preg_split('~\s+~', trim($value)) ?: [];
                    $value = implode(' ', array_filter($tokens, static fn (string $c): bool => '' !== $c && 0 !== stripos($c, 'mso')));
                } else {
                    $value = self::cleanStyle($value);
                }
                if ('' === $value) {
                    return '';
                }
                $quote = $single || str_contains($value, '"') ? "'" : '"';

                return $a[1] . $a[2] . $a[3] . $quote . $value . $quote;
            },
            $m[3],
        );

        return '<' . $m[1] . $m[2] . $attributes . '>';
    }

    /**
     * Removes mso-* (and Word's tab-stops) declarations, all others stay as written.
     * Splits only at ";" outside quotes, brackets and character references (&quot;).
     */
    private static function cleanStyle(string $style): string
    {
        $declarations = [];
        $current = '';
        $depth = 0;
        $quote = '';
        $length = strlen($style);
        for ($i = 0; $i < $length; ++$i) {
            $char = $style[$i];
            if ('&' === $char && 1 === preg_match('~^&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]*);~i', substr($style, $i, 12), $entity)) {
                $current .= $entity[0];
                $i += strlen($entity[0]) - 1;
                continue;
            }
            if ('' !== $quote) {
                $quote = $char === $quote ? '' : $quote;
            } elseif ('"' === $char || "'" === $char) {
                $quote = $char;
            } elseif ('(' === $char) {
                ++$depth;
            } elseif (')' === $char && $depth > 0) {
                --$depth;
            } elseif (';' === $char && 0 === $depth) {
                $declarations[] = $current;
                $current = '';
                continue;
            }
            $current .= $char;
        }
        $declarations[] = $current;

        $kept = array_filter($declarations, static function (string $declaration): bool {
            $property = strtolower(trim(explode(':', $declaration, 2)[0]));

            return '' !== trim($declaration) && !str_starts_with($property, 'mso-') && 'tab-stops' !== $property;
        });

        return trim(implode(';', $kept));
    }
}
