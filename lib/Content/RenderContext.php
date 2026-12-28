<?php

namespace FriendsOfREDAXO\Builder\Content;

use FriendsOfRedaxo\FluidColumns\Context;
use rex_article_content_base;
use Throwable;

use function class_exists;

/**
 * Where the builder content is rendered. Set by the builder module while it renders its blocks.
 *
 * In a column of fluid_columns the elements drop their own section and container (the column module renders
 * the grid), and templates can use share() to pick image sizes. Data stays the same – it is only output.
 */
final class RenderContext
{
    private static bool $inColumn = false;
    private static float $share = 1.0;

    /**
     * Detects the column context (fluid_columns) of the module output; pass `$this` of the module output.
     * Without fluid_columns nothing changes.
     */
    public static function enter(?object $article = null): void
    {
        self::$inColumn = false;
        self::$share = 1.0;
        if (!class_exists(Context::class)) {
            return;
        }
        try {
            $article = $article instanceof rex_article_content_base ? $article : null;
            if (Context::inColumn($article)) {
                self::$inColumn = true;
                self::$share = (float) Context::share($article);
            }
        } catch (Throwable) {
            // fluid_columns not ready (e.g. during install) – render as usual
        }
    }

    public static function leave(): void
    {
        self::$inColumn = false;
        self::$share = 1.0;
    }

    /** True when the blocks are rendered inside a column of fluid_columns. */
    public static function inColumn(): bool
    {
        return self::$inColumn;
    }

    /** Share of the page width (1.0 outside columns, e.g. 0.5 in a 50/50 column). */
    public static function share(): float
    {
        return self::$share;
    }
}
