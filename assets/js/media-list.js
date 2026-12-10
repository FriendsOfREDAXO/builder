/* Feld be_media_list: mehrere Dateien wählen, sortieren, ansehen, entfernen. Ereignisse liegen auf dem Dokument, damit auch
   nachgeladene und kopierte Felder (Repeater, Modals) ohne Initialisierung funktionieren.
   Titel und Vorschaubild der Dateien stehen in data-info; für neu gewählte oder bearbeitete Dateien holt sie data-info-url. */
(function ($) {
  'use strict';
  var IMAGE = /\.(jpe?g|png|gif|webp|avif|svg)$/i, VIDEO = /\.(mp4|webm|ogv|mov|m4v)$/i, dragged = null;
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var input = function (list) { return list.querySelector('.cb-media-list__value'); };
  var files = function (list) { return input(list).value.split(',').map(function (f) { return f.trim(); }).filter(Boolean); };

  // Titel/Vorschau je Datei; beim ersten Zugriff aus data-info (kopierte Felder bringen ihr Attribut mit)
  function infos(list) {
    if (!list.cbInfo) {
      try { list.cbInfo = JSON.parse(list.dataset.info || '{}') || {}; } catch (e) { list.cbInfo = {}; }
    }
    return list.cbInfo;
  }

  // Titel und Vorschau nachladen (für neue Dateien oder nach dem Bearbeiten), danach neu zeichnen
  function load(list, wanted) {
    if (!wanted.length || !list.dataset.infoUrl) return;
    var url = list.dataset.infoUrl + (list.dataset.infoUrl.indexOf('?') === -1 ? '?' : '&') + 'files=' + encodeURIComponent(wanted.join(',')) + '&_=' + Date.now();
    fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data || !data.info) return;
        var info = infos(list);
        Object.keys(data.info).forEach(function (file) { info[file] = data.info[file]; });
        draw(list, true);
      })
      .catch(function () { /* ohne Antwort bleibt die Anzeige ohne Titel */ });
  }

  function draw(list, loaded) {
    var all = files(list), info = infos(list), missing = [], untitled = [];
    list.querySelector('.cb-media-list__items').innerHTML = all.map(function (file, i) {
      var meta = info[file];
      if (meta === undefined) missing.push(file);
      var title = meta && meta.title ? meta.title : '', known = meta !== undefined && meta !== null;
      if (known && !title) untitled.push(file);
      var thumb = meta && meta.preview ? meta.preview : (IMAGE.test(file) ? list.dataset.thumb.replace('__FILE__', encodeURIComponent(file)) : '');
      var preview = thumb ? '<img src="' + esc(thumb) + '" alt="" loading="lazy">'
        : '<span class="cb-media-list__icon"><i class="rex-icon fa ' + (VIDEO.test(file) ? 'fa-film' : 'fa-file') + '"></i></span>';
      var button = function (act, icon, text, off) { return '<button type="button" data-cb-media-list-act="' + act + '" title="' + esc(text) + '" aria-label="' + esc(file + ': ' + text) + '"' + (off ? ' disabled' : '') + '><i class="rex-icon fa ' + icon + '"></i></button>'; };
      var warn = known && !title ? '<span class="cb-media-list__warn"><i class="rex-icon fa fa-exclamation-triangle" aria-hidden="true"></i> ' + esc(list.dataset.textNoTitle || '') + '</span>' : '';
      return '<li class="cb-media-list__item' + (warn ? ' is-untitled' : '') + '" draggable="true" data-file="' + esc(file) + '">' + preview + warn
        + (title ? '<span class="cb-media-list__title" title="' + esc(title) + '">' + esc(title) + '</span>' : '')
        + '<span class="cb-media-list__name" title="' + esc(file) + '">' + esc(file) + '</span><span class="cb-media-list__acts">'
        + button('up', 'fa-arrow-left', list.dataset.textUp, i === 0) + button('down', 'fa-arrow-right', list.dataset.textDown, i === all.length - 1)
        + button('view', 'fa-eye', list.dataset.textView || '') + button('remove', 'fa-trash', list.dataset.textRemove) + '</span></li>';
    }).join('');
    var notice = list.querySelector('.cb-media-list__notice');
    if (notice) {
      notice.innerHTML = untitled.length ? '<i class="rex-icon fa fa-exclamation-triangle" aria-hidden="true"></i> ' + esc((list.dataset.textNoTitleNotice || '').replace('{0}', untitled.join(', '))) : '';
      notice.hidden = !untitled.length;
    }
    list.dataset.ready = '1';
    if (!loaded) load(list, missing);
  }
  function set(list, all) {
    var max = Number(list.dataset.max) || 0, types = (list.dataset.types || '').toLowerCase().split(',').filter(Boolean);
    all = all.filter(function (f, i) { return all.indexOf(f) === i && (!types.length || types.indexOf(f.split('.').pop().toLowerCase()) !== -1); });
    input(list).value = (max ? all.slice(0, max) : all).join(',');
    draw(list);
    $(input(list)).trigger('input').trigger('change');
  }
  function pick(list) {
    var add = function (result) { set(list, files(list).concat([].concat(result).filter(Boolean))); };
    var bridge = window.rex5MediaplaceBridge;
    if (bridge && bridge.isActive()) { bridge.pick(add, { multiple: true }); return; }
    if (window.MP && typeof window.MP.open === 'function') { window.MP.open(add, { multiple: true }); return; }
    var types = list.dataset.types ? '&args[types]=' + encodeURIComponent(list.dataset.types) : '';
    var win = window.newPoolWindow('index.php?page=mediapool/media&opener_input_field=cb_media_list' + types);
    $(win).on('rex:selectMedia', function (event, file) { event.preventDefault(); win.close(); add(file); });
  }
  // Datei ansehen und bearbeiten; danach Titel und Vorschau neu laden
  function view(list, file) {
    var refresh = function () { load(list, [file]); };
    if (window.MP && typeof window.MP.openFile === 'function') { window.MP.openFile(file, null, { onClose: refresh }); return; }
    var bridge = window.rex5MediaplaceBridge;
    if (bridge && bridge.isActive()) { bridge.show(file); return; }
    if (typeof window.newPoolWindow !== 'function') return;
    var win = window.newPoolWindow('index.php?page=mediapool/media&file_name=' + encodeURIComponent(file));
    var timer = setInterval(function () { if (!win || win.closed) { clearInterval(timer); refresh(); } }, 800);
  }
  var ready = function (root) { $(root || document).find('[data-cb-media-list]').addBack('[data-cb-media-list]').each(function () { if (!this.closest('.repeater-item-template')) draw(this); }); };

  $(document).on('click', '[data-cb-media-list-add]', function (event) { event.preventDefault(); pick(this.closest('[data-cb-media-list]')); });
  $(document).on('click', '[data-cb-media-list-act]', function (event) {
    event.preventDefault();
    var list = this.closest('[data-cb-media-list]'), items = files(list), file = this.closest('[data-file]').dataset.file, i = items.indexOf(file), act = this.dataset.cbMediaListAct;
    if (act === 'view') { view(list, file); return; }
    if (act === 'remove') items.splice(i, 1); else items.splice(act === 'up' ? i - 1 : i + 1, 0, items.splice(i, 1)[0]);
    set(list, items);
    var next = list.querySelector('[data-file="' + CSS.escape(file) + '"] [data-cb-media-list-act="' + act + '"]:not(:disabled)') || list.querySelector('[data-cb-media-list-add]');
    if (next) next.focus();
  });
  $(document).on('dragstart', '.cb-media-list__item', function (event) { dragged = this; event.originalEvent.dataTransfer.effectAllowed = 'move'; event.stopPropagation(); });
  $(document).on('dragover', '.cb-media-list__item', function (event) { if (dragged && dragged.parentNode === this.parentNode) event.preventDefault(); });
  $(document).on('drop', '.cb-media-list__item', function (event) {
    if (!dragged || dragged.parentNode !== this.parentNode) return;
    event.preventDefault(); event.stopPropagation();
    var list = this.closest('[data-cb-media-list]'), items = files(list), from = items.indexOf(dragged.dataset.file), to = items.indexOf(this.dataset.file);
    items.splice(to, 0, items.splice(from, 1)[0]);
    dragged = null;
    set(list, items);
  });
  $(document).on('dragend', '.cb-media-list__item', function () { dragged = null; });
  // nachträglich eingefügte Felder (Repeater-Kopien, Modals) an ihren Wert anpassen
  new MutationObserver(function (records) {
    records.forEach(function (record) {
      record.addedNodes.forEach(function (node) { if (node.nodeType === 1 && (node.matches('[data-cb-media-list]') || node.querySelector('[data-cb-media-list]'))) setTimeout(function () { ready(node); }, 0); });
    });
  }).observe(document.documentElement, { childList: true, subtree: true });
  $(document).on('rex:ready', function (event, container) { ready(container && container[0] ? container[0] : document); });
})(jQuery);
