/**
 * Lieblingselemente im Menü „Element hinzufügen“.
 *
 * Arbeitet auf dem fertigen Menü beim Öffnen und gilt damit für alle Stellen
 * (unten, zwischen Elementen, in Spalten, in Modulen). Es erscheinen nur
 * Elemente, die das jeweilige Menü ohnehin anbietet.
 */
(function ($) {
    'use strict';

    var LINKS = '.btn-add-slice, .btn-insert-slice, .btn-add-nested-slice';
    var cfg = null;
    var queue = $.Deferred().resolve().promise();

    function config() {
        if (cfg === null && window.rex && window.rex.BUILDER_FAVORITES) {
            cfg = window.rex.BUILDER_FAVORITES;
        }
        return cfg;
    }

    function isFavorite(type) {
        return cfg.elements.indexOf(type) !== -1;
    }

    function links($menu) {
        return $menu.find(LINKS).filter(function () {
            return $(this).closest('.builder-fav-item').length === 0;
        });
    }

    function typeOf($link) {
        return String($link.attr('data-element-type') || '');
    }

    function labelOf($link) {
        return $.trim($link.attr('data-element-label') || $link.text());
    }

    function star($link) {
        var type = typeOf($link);
        var label = cfg.i18n.star.replace('%s', labelOf($link));
        return $('<button type="button" class="builder-fav-star"><i class="fa" aria-hidden="true"></i></button>')
            .attr({ 'data-fav-type': type, 'aria-label': label, title: label })
            .on('click', function (e) {
                // Menü bleibt offen
                e.preventDefault();
                e.stopPropagation();
                toggle($(this).closest('.dropdown-menu'), type, $(this));
            })
            .on('keydown', function (e) {
                // Bootstrap verschluckt sonst die Leertaste
                if (e.which === 32 || e.which === 13) {
                    e.stopPropagation();
                }
            });
    }

    function paintStar() {
        var on = isFavorite(this.getAttribute('data-fav-type'));
        $(this).attr('aria-pressed', on ? 'true' : 'false').find('i').toggleClass('fa-star', on).toggleClass('fa-star-o', !on);
    }

    /** Sterne und Gruppe neu aufbauen, Einträge bleiben unter dem Mauszeiger stehen */
    function render($menu) {
        if (!config() || $menu.length === 0) {
            return;
        }
        var $links = links($menu);
        if ($links.length === 0) {
            return;
        }

        if (window.ContentBuilder && typeof window.ContentBuilder.cleanupElementMenuTooltips === 'function') {
            window.ContentBuilder.cleanupElementMenuTooltips($menu.find('.builder-fav-item'));
        }
        $menu.find('.builder-fav-item').remove();

        var byType = {};
        $links.each(function () {
            var $link = $(this);
            var $li = $link.closest('li').addClass('builder-fav-row');
            byType[typeOf($link)] = $link;
            $li.find('.builder-fav-star').remove();
            $li.append(star($link));
        });

        var group = [];
        cfg.elements.forEach(function (type) {
            if (!byType[type]) {
                return;
            }
            var $copy = byType[type].clone(false).removeAttr('aria-describedby');
            if ($copy.attr('data-original-title')) {
                $copy.attr('title', $copy.attr('data-original-title')).removeAttr('data-original-title');
            }
            group.push($('<li class="builder-fav-item builder-fav-row"></li>').append($copy, star($copy)));
        });

        if (group.length > 0 || (cfg.own && cfg.defaults)) {
            var $header = $('<li class="builder-fav-item builder-fav-header"></li>')
                .append($('<span></span>').text(cfg.i18n.title));
            if (cfg.own && cfg.defaults) {
                $header.append($('<button type="button" class="builder-fav-reset"></button>')
                    .text(cfg.i18n.reset)
                    .on('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        send({ reset: 1 }, $menu);
                        $menu.find('.builder-fav-star').first().trigger('focus');
                    })
                    .on('keydown', function (e) {
                        if (e.which === 32 || e.which === 13) {
                            e.stopPropagation();
                        }
                    }));
            }
            var $items = $('<ul></ul>').append($header);
            $items.append(group);
            $items.append('<li class="builder-fav-item divider" role="separator"></li>');

            // hinter „Element einfügen“ und Suche, vor der ersten Kategorie
            var $first = $links.first().closest('li');
            var $anchor = $first.prevAll('.dropdown-header').last();
            $items.children().insertBefore($anchor.length ? $anchor : $first);
        }

        $menu.find('.builder-fav-star').each(paintStar);
        filter($menu);
    }

    /** Während der Suche nur die normale Liste zeigen, sonst stünde alles doppelt */
    function filter($menu) {
        var text = $.trim(String($menu.find('.yform-cb-element-search-input').val() || ''));
        $menu.find('.builder-fav-item').toggle(text === '');
    }

    function rerender($menu, focusType, inGroup) {
        var node = $menu.get(0);
        var before = node ? node.scrollHeight : 0;
        var top = node ? node.scrollTop : 0;
        render($menu);
        if (!node) {
            return;
        }
        if (!inGroup && top > 0) {
            node.scrollTop = top + node.scrollHeight - before;
        }
        if (focusType) {
            var $stars = $menu.find('.builder-fav-star').filter(function () {
                return this.getAttribute('data-fav-type') === focusType;
            });
            var $target = inGroup
                ? $stars.filter(function () { return $(this).closest('.builder-fav-item').length > 0; })
                : $stars.filter(function () { return $(this).closest('.builder-fav-item').length === 0; });
            if ($target.length === 0) {
                $target = $menu.find('.builder-fav-item .builder-fav-star');
            }
            if ($target.length === 0) {
                $target = $stars;
            }
            if ($target.length > 0) {
                $target.get(0).focus({ preventScroll: true });
            }
        }
    }

    function toggle($menu, type, $star) {
        var inGroup = $star.closest('.builder-fav-item').length > 0;
        var active = !isFavorite(type);
        cfg.elements = cfg.elements.filter(function (key) { return key !== type; });
        if (active) {
            cfg.elements.push(type);
        }
        cfg.own = true;
        rerender($menu, type, inGroup);
        send({ element: type, active: active ? 1 : 0 });
    }

    /** Nacheinander senden, damit schnelle Klicks sich nicht überholen */
    function send(data, $menu) {
        queue = queue.then(function () {
            var done = $.Deferred();
            $.ajax({ url: cfg.url, method: 'POST', dataType: 'json', data: $.extend({}, cfg.csrf, data) })
                .done(function (res) {
                    if (res && Array.isArray(res.elements)) {
                        cfg.defaults = !!res.defaults;
                        if (data.reset) {
                            cfg.elements = res.elements;
                            cfg.own = !!res.own;
                        }
                        if ($menu) {
                            rerender($menu);
                        }
                    } else {
                        fail();
                    }
                })
                .fail(fail)
                .always(function () { done.resolve(); });
            return done.promise();
        });
    }

    function fail() {
        window.alert(cfg.i18n.error);
    }

    $(document)
        // ohne Delegation: läuft nach den Handlern des Builders, die das Menü neu aufbauen
        .on('show.bs.dropdown.builderFavorites', function (e) {
            var $menu = $(e.target).children('.dropdown-menu').first();
            if ($menu.length && $menu.closest('.yform-content-builder, .content-builder-add, .slice-toolbar').length) {
                render($menu);
            }
        })
        .on('input.builderFavorites keyup.builderFavorites', function (e) {
            var $input = $(e.target);
            if ($input.is('.yform-cb-element-search-input')) {
                filter($input.closest('.dropdown-menu'));
            }
        });
})(jQuery);
