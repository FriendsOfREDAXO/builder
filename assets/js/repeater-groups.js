/**
 * Repeater mit Registern: auf-/zuklappen, Register wechseln, Titel und Anzahl aktuell halten.
 * Ohne IDs, damit geklonte Einträge unabhängig bleiben.
 */
(function ($) {
    'use strict';

    function setOpen($item, open) {
        $item.toggleClass('is-collapsed', !open);
        $item.children('.repeater-head').find('.repeater-toggle').attr('aria-expanded', open ? 'true' : 'false');
        if (open) {
            // Editoren, die unsichtbar gestartet sind, brauchen einen Anstoß für ihre Höhe
            $(window).trigger('resize');
        }
    }

    function items($container) {
        return $container.children('.repeater-item-grouped:not(.repeater-item-template)');
    }

    function updateCount($container) {
        var count = items($container).length;
        var $toolbar = $container.closest('.repeater-wrapper').children('.repeater-toolbar');
        $toolbar.find('.repeater-toggle-all').prop('hidden', count < 2);
        $toolbar.prop('hidden', count < 2 && $toolbar.find('.repeater-label').length === 0);
    }

    function selectTab($tab, focus) {
        var $body = $tab.closest('.repeater-body');
        var key = String($tab.attr('data-repeater-tab'));
        $body.children('.repeater-tabs').find('[data-repeater-tab]').each(function () {
            var on = this === $tab.get(0);
            $(this).attr({ 'aria-selected': on ? 'true' : 'false', tabindex: on ? '0' : '-1' }).parent().toggleClass('active', on);
        });
        $body.children('.repeater-panel').each(function () {
            $(this).toggleClass('active', String($(this).attr('data-repeater-panel')) === key);
        });
        $(window).trigger('resize');
        if (focus) {
            $tab.trigger('focus');
        }
    }

    $(document)
        .on('click', '.repeater-toggle', function () {
            var $item = $(this).closest('.repeater-item-grouped');
            setOpen($item, $item.hasClass('is-collapsed'));
        })
        .on('click', '.repeater-toggle-all', function () {
            var $items = items($(this).closest('.repeater-wrapper').children('.repeater-container'));
            var open = $items.filter('.is-collapsed').length > 0;
            $items.each(function () { setOpen($(this), open); });
        })
        .on('click', '[data-repeater-tab]', function (e) {
            e.preventDefault();
            selectTab($(this), false);
        })
        .on('keydown', '[data-repeater-tab]', function (e) {
            var $tabs = $(this).closest('.repeater-tabs').find('[data-repeater-tab]');
            var i = $tabs.index(this);
            var next = { 37: i - 1, 39: i + 1, 36: 0, 35: $tabs.length - 1 }[e.which];
            if (e.which === 32) {
                e.preventDefault();
                selectTab($(this), true);
            } else if (next !== undefined) {
                e.preventDefault();
                selectTab($tabs.eq((next + $tabs.length) % $tabs.length), true);
            }
        })
        .on('input change', '.repeater-item-grouped input, .repeater-item-grouped textarea', function () {
            var $item = $(this).closest('.repeater-item-grouped');
            var field = $item.attr('data-title-field');
            if (field && String(this.name || '').slice(-(field.length + 2)) === '[' + field + ']') {
                var text = $.trim(String($(this).val()).replace(/<[^>]*>/g, ''));
                $item.children('.repeater-head').find('.repeater-title').text(text || $item.attr('data-item-label'));
            }
        })
        .on('click', '.btn-add-repeater', function () {
            var $container = $(this).siblings('.repeater-container.repeater-grouped');
            // erst nach dem Einfügen durch den Builder
            window.setTimeout(function () { updateCount($container); }, 0);
        })
        .on('click', '.repeater-grouped .btn-remove-repeater', function () {
            var $container = $(this).closest('.repeater-container');
            window.setTimeout(function () { updateCount($container); }, 400);
        });
})(jQuery);
