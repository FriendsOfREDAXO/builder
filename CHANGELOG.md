# Changelog

Alle wesentlichen Änderungen an diesem Projekt werden hier dokumentiert.

Das Format basiert auf [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [2.0.0-beta1] - unveröffentlicht
- Kompaktmodus wie fluid_columns: Werkzeuge schweben bei Hover oder Tastaturfokus als Leiste in den REDAXO-Backend-Farben über dem Element (Farben per CSS-Variablen `--cb-bubble-*` je Element anpassbar), feiner Rahmen in REDAXO-Blau, offline geschaltete Elemente gedimmt. Der Kompaktmodus ist jetzt Voreinstellung (abschaltbar in den Einstellungen, je Feld umschaltbar).
- Builder-Kopf als schlanke Leiste: Titel, Speicherstatus als kleine Plakette (Erklärung als Tooltip), Kompaktmodus-Schalter; gleiche Leiste im Modul-Editor.
- Leerer Builder zeigt einen Hinweis statt einer leeren Fläche.
- Bearbeiten-Modus: ruhiger Formularhintergrund, grüner Rahmen um das bearbeitete Element, gleichmäßige Abstände der Aktionsknöpfe.
- Vorschau ohne zusätzlichen Abstand oben und unten.
- Neu erzeugte Builder-Module zeigen keine eigene Überschrift und Beschreibung mehr über dem Editor (die Kopfleiste reicht).
- Einzelmodule aus 1.x laufen nach dem Update weiter (Ausgabe wie bisher, beim Bearbeiten ein Hinweis), bis `builder:migrate --modules` sie umgestellt hat. `Module::create()`, `createByValueId()` und `getSliceValueForModule()` sind als veraltet markiert und fallen in 3.0 weg.
- `builder:migrate --modules` erkennt Einzelmodule nur noch am builder-Namensraum, übernimmt deren Framework für das neue Buildermodul und fragt mit `--framework` nach, wenn es mehrere sind.
- Verschachtelte Blöcke gibt es nur im Element „Spalten“; ein Feld `columns` in anderen Elementen bleibt unangetastet.
- In Spalten von fluid_columns geben Elemente keine eigene Sektion und keinen Container aus, jetzt auch mit Bootstrap- und Plain-Vorlagen.
- Modulseite: Formulare mit CSRF-Schutz.

Neue Hauptversion: näher an fluid, vorbereitet auf REDAXO 6. Die Ausgabe auf der Website bleibt gleich. Details zum
Umstieg und zum Datenformat: [MIGRATION.md](MIGRATION.md).

### Neu
- **Datenformat 2 wie in fluid:** Jeder Block wird als `{uid, module, online, data, tunes}` gespeichert. Inhalt
  (`data`) und Darstellung (`tunes`: Abschnitt, Container, Hintergrund, Abstände) sind getrennt, jeder Block hat eine
  feste ID. Vorhandene Inhalte werden beim ersten Aufruf des Backends umgeschrieben; Format 1 wird weiter gelesen.
- **Elemente als Klassen:** `#[AsElement('key', 'Label', icon:, category:)]` auf einer Klasse, die von
  `Element\Element` erbt (`fields()`, `fieldGroups()`, `tunes()`). Registrierung mit `Catalog::register()` oder über
  `BUILDER_ELEMENTS`. Ordner-Elemente mit `config.php` funktionieren weiter.
- **Element-Katalog** `Element\Catalog` für alle Abfragen (Elemente, Pfade, Templates, Tunes).
- **Konsole:** `builder:migrate` (mit `--dry-run`) schreibt Inhalte auf Format 2 um, `--modules` stellt alte
  Einzelmodule auf das Buildermodul um.
- **Spalten mit fluid_columns:** Das Buildermodul lässt sich in Spalten setzen. Dort geben Elemente keinen eigenen
  Abschnitt und Container aus, `columns`, `section` und Elemente mit `'in_columns' => false` stehen nicht zur
  Auswahl. `Content\RenderContext::inColumn()` und `share()` für eigene Templates.
- **Backend im REDAXO-Look:** Elemente haben eine Kopfzeile wie Blöcke im Kern – Name links, „editieren | löschen“,
  „online/offline“, Kopieren und Pfeile rechts. „Element hinzufügen“ als hellblaue Leiste wie „Block hinzufügen“,
  Spalten des Spalten-Layouts gestrichelt umrandet. Hell und dunkel.
- **Kompaktmodus:** Die Kopfzeile erscheint nur beim Überfahren mit der Maus, der Inhalt sieht fast aus wie auf der
  Website.

### Geändert
- **Nur noch das Buildermodul:** Elemente laufen in YForm (`content_builder`), im Buildermodul und – über das
  Buildermodul – in Spalten. Die Seite „Module“ legt nur noch das Buildermodul an.
- Blöcke im Buildermodul werden im Format 2 gespeichert.
- Beim Bearbeiten bleibt die Kopfzeile des Elements stehen.

### Entfernt
- Einzelmodule pro Element (`Module::create()`, `Module::createByValueId()`, `Module::getSliceValueForModule()`,
  Seite „Einzelmodule“). Vorhandene Blöcke stellt `builder:migrate --modules` um.
- `ElementManager`, `Config\ElementRegistry`, `TemplateEngine`, `PageBuilder` und der YForm-Wert `builder_page`
  samt `builder.js` und den PageBuilder-Elementen. Ersatz: `Element\Catalog`, `Content\BlockData`.

## [1.10.0] - 2026-12-10

### Neu
- **Dateiliste (`be_media_list`) warnt bei Dateien ohne Titel:** Die Kachel ist markiert („Kein Titel“), unter der Liste steht, welche Dateien betroffen sind. Der Titel ist in der Ausgabe meist der Text des Download-Links.
- **Auge-Knopf je Datei:** öffnet die Datei in MediaPlace (Detailansicht) bzw. im Medienpool, um Titel und Beschreibung zu ergänzen. Nach dem Schließen aktualisiert sich die Kachel.
- **Titel und PDF-Vorschau:** Kacheln zeigen den Titel über dem Dateinamen; PDFs bekommen ein Vorschaubild, wenn MediaPlace mit PDF-Vorschau installiert ist.
- Neue API-Aktion `content_builder&action=media_list_info` (Titel und Vorschau, nur mit Zugriff auf den Medienpool).

## [1.9.0] - 2026-12-02

### Neu
- **Trennelement mit UIkit-Trennern:** Neue Styles „Kurze Linie“ (`uk-divider-small`), „Senkrechte Linie“ (`uk-divider-vertical`) und „Text zwischen Linien“ (`uk-heading-line`). Ausrichtung links, Mitte oder rechts. Abstände nach der UIkit-Skala, neu mit `uk-margin-medium`. Bootstrap- und Plain-Templates bilden die neuen Styles auf vorhandene Darstellungen ab.
- **Trennelement übersichtlicher:** Icon, Text, Ausrichtung, Farbe, Breite und Scroll-Ziel erscheinen nur bei den Styles, für die sie gelten.

### Geändert
- **Beschriftungen der Abstände** nennen die tatsächliche UIkit-Klasse statt fester Pixelwerte, die nicht zur UIkit-Ausgabe passten. Werte und Ausgabe bestehender Trennelemente bleiben unverändert (alle bisherigen Kombinationen geprüft).

## [1.8.1] - 2026-12-01

### Geändert
- **Kompakter**: Repeater mit Registern haben weniger Rahmen und Abstand. „Alle auf / zu“ erscheint erst ab zwei Einträgen, die Anzahl entfällt. Mit `hide_label` lässt sich die Bezeichnung ausblenden, wenn schon das Register so heißt. Die Hilfe steht neben den Registern des Elements.

## [1.8.0] - 2026-12-01

### Neu
- **Register in Repeatern**: Mit `field_groups` in der Repeater-Konfiguration erscheinen die Felder eines Eintrags in Registern statt in mehreren Modals. Jeder Eintrag hat eine Kopfzeile mit Nummer und Titel (`item_title`, `item_label`), lässt sich auf- und zuklappen, verschieben und löschen; darüber steht „Alle auf / zu“. Per Tastatur bedienbar. Repeater ohne `field_groups` bleiben unverändert; ältere Builder-Versionen ignorieren die Angabe, vorhandene Modals gelten dort weiter.

## [1.7.2] - 2026-12-01

### Behoben
- **Auswahlfelder:** Eine Option mit leerem Wert (z. B. „Volle Breite (kein Container)“) ging beim erneuten Öffnen verloren und sprang auf die Vorgabe des Feldes. Sie bleibt jetzt erhalten und lässt sich in `element_defaults_json` vorgeben.

## [1.7.1] - 2026-12-01

### Behoben
- **Spalten-Layout:** Neue Elemente in Spalten starten ohne eigene Sektion und ohne Container. Bisher waren beide an, auch wenn das Feld andere Vorgaben hatte – in der Spalte kamen große Innenabstände dazu. Die Elementvorgaben des Feldes gelten jetzt auch in Spalten. Bestehende Elemente bleiben unverändert.
- **Spalten-Layout (UIkit):** In der Backend-Vorschau blieb links ein leerer Rand.

## [1.7.0] - 2026-12-01

### Neu
- **Lieblingselemente**: Im Menü „Element hinzufügen“ hat jedes Element einen Stern. Markierte Elemente stehen oben in der Gruppe „Favoriten“ – an allen Einfügestellen, je Benutzer gespeichert. Es erscheinen nur Elemente, die an der Stelle erlaubt sind. Bedienbar per Tastatur, mit Beschriftung und Zustand für Screenreader.
- **Vorgabe für Favoriten** in den Einstellungen; mit „Zurücksetzen“ kehrt man zu ihr zurück. Die Funktion lässt sich abschalten.

## [1.6.0] - 2026-12-01

### Neu
- **Extension Point `BUILDER_FIELD_CONFIG`**: Feldkonfiguration eines Elements je Einsatzort anpassen. Parameter: `name` (Feld), `table` (YForm-Tabelle), `element` (Elementtyp). Beispiel: ein anderes TinyMCE-Profil nur für eine bestimmte Tabelle.
- **Videos in der Vorschau**: `<oembed>`-Videos aus dem Texteditor erscheinen in der Element-Vorschau mit Posterbild (YouTube) bzw. neutralem Platzhalter; vorher waren sie unsichtbar. Es wird kein Player geladen.

## [1.5.0] - 2026-12-01

### Neu
- **Feldtyp `be_media_list`**: mehrere Dateien aus dem Medienpool wählen (MediaPlace oder Medienpool), per Ziehen oder Knopf sortieren, entfernen. Gespeichert kommasepariert wie `REX_MEDIALIST`. Optionen `allowed_types` und `max`. In Templates liefert `BeMediaListField::files($wert)` die vorhandenen Dateien.
- **Element „Text“** (`starter_text`): optional Überschrift, Downloads, Bilder/Videos und Abstand davor. Bestehende Inhalte bleiben unverändert.
- **Fragment `ycb_elements/attachments.php`** für Downloads, Videos und Bilder, im Projekt überschreibbar.

### Behoben
- Das Text-Element gab Texte nicht aus, die nur aus einem Bild, Video oder einer Einbettung bestehen.

## [1.4.3] - 2026-12-01

### Geändert
- **focuspoint ist nicht mehr zwingend**: Statt auf das AddOn focuspoint prüfen Installation und Medientyp-Vorschau, ob der Effekt `focuspoint_fit` zur Verfügung steht – auch wenn ihn ein anderes AddOn bereitstellt. Mit focuspoint ändert sich nichts.

## [1.4.2] - 2026-11-18

### Behoben
- **Bild aus dem Medienpool kam nicht im Feld an**: Bei einem neu eingefügten (oder duplizierten, verschobenen) Element öffnete „Medium auswählen“ den Medienpool für ein Feld, das es nicht mehr gab – „Datei übernehmen“ blieb ohne Wirkung. Beim Einfügen bekommt das Medienfeld eine neue ID, der Button merkte sich aber in `data-cb-media-counter` die alte Nummer. Öffnen und Ansehen leiten die Nummer jetzt aus der aktuellen Feld-ID ab, beim Neu-Nummerieren wird `data-cb-media-counter` mitgezogen. Betraf alle Elemente mit Medienfeld (z. B. „Bild & Text“, „Bild oder Video + Text“), auch SVGs. Mit MediaPlace (Overlay statt Popup) trat der Fehler nicht auf; beide Wege getestet.

## [1.4.1] - 2026-11-08

### Behoben
- **Auswahllisten in aufklappbaren Bereichen abgeschnitten**: In den Element-Einstellungen (z. B. „Allgemeine Block-Einstellungen“ → „Sektion“ → „Container-Breite“) wurde die geöffnete Liste am Rand des Bereichs abgeschnitten und vom nächsten Bereich verdeckt. Der Bereich hatte `overflow: hidden` und `max-height` für eine Animation, die wegen `display: none` im zugeklappten Zustand nie lief.

## [1.4.0] - 2026-11-08

### Neu
- **Aktionen für markierten Text**: Markiert man in der Builder-Ansicht Text in der Vorschau eines Elements, erscheint darüber eine kleine Leiste mit Aktionen. Der Builder bringt selbst keine Aktion mit; AddOns melden ihre über `window.BuilderSelectionActions.push({ id, label, icon, maxLength, isAvailable(ctx), run(ctx) })` an (Reihenfolge der Skripte egal). `ctx` enthält Text, Element, Elementtyp, Slice-ID, Builder und Formular. Erste Nutzerin: Knowledgebase „Ins Glossar“. Beschreibung in `DEV.md`.

## [1.3.2] - 2026-10-13

### Fixed

- **Legacy-Editor (TinyMCE) startete leer:** Beim Laden las `getLegacyEditorHtml()` den TinyMCE-Inhalt, auch wenn der Editor noch nicht fertig initialisiert war (Plugins laden asynchron, auf echten Servern spürbar). `getContent()` lieferte dann `''`, das wurde in die Textarea geschrieben – TinyMCE startete leer, und beim Speichern war der Text weg. Jetzt wird nur ein initialisierter Editor ausgelesen.

## [1.3.1] - 2026-10-13

### Fixed

- **Datenverlust im Legacy-Modus verhindert:** Kam der Legacy-Editor (HTML) beim Speichern leer an, obwohl der Datensatz Text hatte, wurde der Text bisher als „bewusst geleert“ gelöscht. Das passiert aber vor allem, wenn der WYSIWYG-Editor im Browser den Inhalt nicht geladen hat (der Text ist dann im Formular gar nicht zu sehen). Jetzt bleibt der bisherige Inhalt erhalten, das Formular wird nicht gespeichert und zeigt einen Hinweis – gleiches Sicherheitsnetz wie beim leeren Builder-Stand. Neue oder leere Datensätze werden weiterhin leer gespeichert.

## [1.3.0] - 2026-10-11

Legacy-Modus des YForm-Feldtyps `content_builder` (HTML → Builder) je Datensatz steuerbar – für den schrittweisen Umstieg von CKE5/TinyMCE-Textfeldern auf den Builder.

### Added

- **Neuer Extension Point `BUILDER_LEGACY_MIGRATION`.** Entscheidet je Datensatz, ob alter HTML-Inhalt in den Builder umgewandelt werden darf, und liefert alle Texte des Legacy-Bereichs. Subject: `['allowed' => true, 'message' => '', 'hint' => '', 'button' => '', 'label' => '']` (vorbelegt aus Feldoptionen bzw. lang-Datei), Parameter: `field`, `name`, `table`, `data_id`, `dataset`, `values` (aktuelle Werte aller Formularfelder), `send`. Bei `allowed = false` erscheint statt des Buttons der Hinweis `message`, und ein gesendetes Migrations-Flag wird serverseitig ignoriert.
- **Neuer Extension Point `BUILDER_LEGACY_EMPTY_MODE`** (Subject `'builder'|'legacy'`, gleiche Parameter) und **Feldoption `legacy_empty_mode`** (Standard `builder` = bisheriges Verhalten): Leere Werte können bei aktivem Legacy-Modus direkt im HTML-Editor starten, z. B. für Datensätze, die weiter in einem Frontend-Formular gepflegt werden.
- **Texte des Legacy-Modus anpassbar:** Feldoptionen `legacy_label`, `legacy_migration_hint_text`, `legacy_migration_button_text`, `legacy_migration_denied_text`. Leer = Standardtexte aus den neuen lang-Keys `builder_legacy_label`, `builder_legacy_migration_hint`, `builder_legacy_migration_button`, `builder_legacy_migration_denied`, `builder_legacy_migration_saving` (de/en). Im Template steht kein fester Text mehr.

### Fix

- **Leerer Legacy-Editor ließ sich nicht speichern.** Ein leer abgeschickter HTML-Editor wurde als fehlerhafter Builder-POST gewertet („Content-Builder konnte nicht verarbeitet werden“) und blockierte das Speichern. Der Legacy-Editor sendet jetzt das Flag `<id>__legacy_mode`; ein leerer Wert wird dann als `''` gespeichert (bzw. als `[]`, wenn gleichzeitig umgewandelt wird).
- **Legacy-Modus ohne Builder-JavaScript.** Im Legacy-Modus trägt die Editor-Textarea jetzt selbst den Feldnamen (das Hidden-Field nur noch im Builder-Modus). Der HTML-Inhalt wird so auch in Frontend-Formularen ohne `content-builder.js` gespeichert.

### Documentation

- Legacy-Modus mit allen Optionen in `ADMINS.md`, Extension Points mit Beispiel (Umwandlung nur nach Sperre des Datensatzes) in `DEV.md`, Optionen in `SCHEMA.md`.

## [1.2.0] - 2026-09-10

Hier ist eine kompakte und übersichtliche Zusammenfassung der Release Notes für die beiden Betas:

**✨ Neue Features & Verbesserungen**

* **WCAG-konforme Bilder:** Der `MediaAltResolver` erkennt jetzt "dekorativ" markierte Mediapool-Bilder (auch über das neue JSON-Metadaten-System) und erzwingt standardkonform ein leeres `alt`-Attribut für alle entsprechenden `be_media`-Felder. *(Beta 2)*
* **Volle Framework-Freiheit:** Das Framework-Feld im YForm-Feldtyp ist jetzt ein Freitextfeld (statt festem Dropdown). Ideal für externe Addons mit eigenen CSS-Frameworks. *(Beta 1)*
* **Theme-Support im Live-Preview:** Der Theme-Kontext (aus den Addon-Einstellungen) wird ab sofort auch im AJAX-Live-Preview korrekt angewandt. *(Beta 1)*
* **Neuer Extension Point:** `BUILDER_SLICE_PREVIEW_HTML` ermöglicht es externen Addons, das Backend-Preview-Markup abzufangen und anzupassen (z. B. für Shadow DOM Isolierung). *(Beta 1)*

**🐛 Bugfixes** *(alle Beta 2)*

* **Widget-ID Kollisionen:** Linkmap- und Medienpool-Auswahlen landen nicht mehr im falschen Feld, wenn mehrere Elemente hintereinander via AJAX eingefügt werden (Zähler-Reset behoben).
* **Kompaktmodus greift überall:** Der Kompaktmodus funktioniert nun auch im Builder-Modul auf der Struktur-Seite wie erwartet, inklusive umschaltbarer Checkbox pro Redakteur.
* **Backend-Doku Links:** Markdown-Querlinks mit Ankern (`#anker`) navigieren wieder korrekt zum Ziel (doppeltes HTML-Escaping im Router behoben).

**📖 Dokumentation** *(alle Beta 2)*

* **API & Schema:** Der `MediaAltResolver` ist nun erstmals vollständig in der `API.md` und `SCHEMA.md` dokumentiert.
* **Addon-Integration:** Die `DEV.md` enthält jetzt ein vollständiges Referenzbeispiel (inklusive Fallstricke), wie externe Addons mit eigenen Element-Sets nahtlos integriert werden.

## [1.2.0-beta.2] - 2026-09-10

### Added

- **`MediaAltResolver::resolve()` erkennt jetzt "dekorativ" markierte Mediapool-Bilder.** Prüft sowohl das klassische, optionale `mediaplace`-Metainfo-Feld `med_alt_decorative` als auch dessen neueres JSON-Metadaten-System (eigener Alt-Feld-Widget-Typ) und liefert für als dekorativ markierte Bilder immer ein leeres `alt`-Attribut (WCAG-korrekt) – gewinnt bewusst gegen jeden manuellen oder aufgelösten Alt-Text. Zusätzlich liest `resolve()` jetzt auch `mediaplace`s eigenes, sprachrichtiges JSON-Alt-Feld (vorher nur das klassische `med_alt`-Metainfo-Feld). `mediaplace` bleibt für `builder` komplett optional – ohne das Addon oder ohne die jeweiligen Metainfo-Felder verhält sich `resolve()` unverändert wie zuvor. Vorher war diese Erkennung nur in einzelnen externen Addon-Elementen (z. B. `ncss`) lokal nachgebaut; jetzt profitieren alle Elemente mit einem `be_media`-Feld automatisch davon, ohne eigene Dekorativ-Logik zu duplizieren. Betrifft `lib/MediaAltResolver.php`.

### Documentation

- **`MediaAltResolver` erstmals dokumentiert** – vollständige Referenz (Prioritätsreihenfolge der Alt-Text-Auflösung, Dekorativ-Erkennung, Beispielaufruf) in `API.md` (Abschnitt „Helper-Klassen") und `SCHEMA.md` (Abschnitt „Media-Output-Konvention"), plus ein Hinweis direkt beim `be_media`-Feldtyp in `API.md`. War bisher trotz produktiver Nutzung durch mehrere externe Addon-Elemente nirgends beschrieben.
- **Neuer vollständiger Abschnitt „Vollständiges Integrationsbeispiel: Eigenes Addon mit eigenen Elementen" in `DEV.md`.** Die einzelnen Extension Points (`BUILDER_ELEMENT_PATHS`, `BUILDER_ELEMENT_MODE`, `BUILDER_MEDIA_TYPE_PRESETS`, freies `framework`-Textfeld) waren bereits einzeln referenziert, aber es gab kein durchgängiges Beispiel, wie ein externes Addon sie zu einem vollständigen, additiven Element-Set kombiniert (reales Referenzbeispiel: `ncss`s 17 eigene Elemente). Deckt außerdem zwei bislang undokumentierte Fallstricke ab: Element-*Labels* haben (anders als Element-*Keys*) keinen echten Namensraum-Mechanismus (Kollisionsgefahr im Element-Picker), und ein in `fields` definiertes, aber in keiner `field_groups`-Gruppe gelistetes Feld wird im Backend-Formular kommentarlos gar nicht gerendert.

### Fix

- **Kompaktmodus aus den Addon-Einstellungen galt nur für das YForm-Feld, nicht für das Builder-Modul auf der Struktur-Seite.** `ModuleBuilder` setzt die Klasse `compact-mode` jetzt wie das YForm-Template aus der Einstellung (per Option `compact_mode` übersteuerbar) und bekommt denselben Kompaktmodus-Schalter je Redakteur (localStorage). In beiden Editoren zeigt die Checkbox jetzt den wirksamen Zustand: ohne eigene Wahl gilt die Einstellung, eine eigene Wahl übersteuert sie. Betrifft `lib/ModuleBuilder.php`, `ytemplates/bootstrap/value.content_builder.tpl.php`, `assets/content-builder.css`.
- **Linkmap-/Medienpool-Auswahl landete im falschen Feld, wenn mehrere Elemente nacheinander eingefügt wurden.** Die Zähler für die generierten Widget-IDs (`REX_LINK_1001`, `REX_MEDIA_1` …) starteten in jedem AJAX-Request („Element hinzufügen") wieder bei derselben Basis, weil sie in `$GLOBALS` nur innerhalb eines Requests eindeutig sind. Zwei be_link-/be_media-Felder aus zwei Requests bekamen dadurch identische IDs; `getElementById()` traf dann immer nur das erste, meist unsichtbare Duplikat und das sichtbare Feld blieb leer. Die Zähler starten jetzt je Request auf einer zufälligen Basis (`FieldAbstract::counterBase()`, `rex_yform_value_content_builder::getNextMediaCounter()`). Reproduziert mit dem Original-Element `starter_cards`. Betrifft `lib/fields/FieldAbstract.php`, `lib/rex_yform_value_content_builder.php`.
- **Markdown-Querlinks mit Anker-Fragment (`[Text](Datei.md#anker)`) zwischen den Builder-Doku-Seiten (Seite „Dokumentation" im Backend) navigierten stumm zur Übersichtsseite statt zum Ziel.** `pages/docs.php` schreibt solche Links vor dem Markdown-Rendering auf interne Backend-Routen um (`rex_url::currentBackendPage(['func' => ...])`) – diese Methode liefert bereits HTML-escapte Query-Parameter (`&amp;` statt `&`) zurück, was beim direkten Einsetzen in Markdown zu doppeltem Escaping führte (`rex_markdown::parse()` escapt beim Rendern selbst nochmal): im gerenderten `href` stand am Ende `&amp;amp;func=...`, für den Browser ein anderer Parametername als `func` – die Navigation landete deshalb immer auf der Standard-Sektion. Betraf JEDEN Cross-Datei-Link in den Doku-Seiten mit mehr als einem Query-Parameter, nicht nur neue Anker-Links (per echtem Test auch bei einem bereits lange bestehenden `[DEV.md](DEV.md)`-Link ohne Anker reproduziert). Fix: die von `currentBackendPage()` zurückgegebene URL wird vor dem Einsetzen ins Markdown einmal zurück-dekodiert (`&amp;` → `&`), damit nur noch das abschließende `rex_markdown::parse()` sie escaped. Betrifft `pages/docs.php`.

## [1.2.0-beta.1] - 2026-09-08

### Added

- Neuer Extension Point `BUILDER_SLICE_PREVIEW_HTML`, an DREI Stellen, die einen Slice als Backend-Vorschau rendern: `Helper::renderSliceBackend()` (verschachtelte Slices, z. B. innerhalb eines `columns`-Elements), `ModuleBuilder::renderEditorSlice()` (das normale Top-Level-Slice-Formular, `.slice-rendered`) UND `ContentBuilderApi::renderSlice()` (der tatsächliche AJAX-Live-Preview-Endpunkt, der bei jeder Formulareingabe im Slice-Editor feuert – in der Praxis der meistgenutzte der drei Pfade, siehe `assets/content-builder.js` `renderSlice()`). Alle drei puffern ihr Template-Output jetzt statt direkt zu `echo`en und lassen es durch diesen Extension Point laufen, bevor es ausgegeben wird. Andere Addons können damit z. B. fremdes CSS-Framework-Markup (Bootstrap, ncss, ...) im Backend-Preview in ein eigenes Element (z. B. per Shadow DOM) einbetten, ohne `builder` selbst zu verändern. Betrifft `lib/Helper.php`, `lib/ModuleBuilder.php`, `lib/Api/ContentBuilderApi.php`.
- **Theme-Kontext (Einstellungen > Content Builder, „table_themes"-Zuordnung) wird jetzt auch im AJAX-Live-Preview gesetzt.** Neue zentrale Methode `ThemeProviderBridge::applyThemeContextForTable(string $tableName)` kapselt die Tabelle-zu-Theme-Auflösung; `ContentBuilderApi::renderSlice()` ruft sie jetzt auf, bevor ein Element-Template inkludiert wird. Der Tabellenname kommt als neuer `table_name`-Parameter vom Client mit (`data-table-name`-Attribut im `content_builder`-Formular-Wrapper, `getTemplateVars()`/Template ergänzt) – vorher hatte dieser Endpunkt gar keinen Bezug zur aktuellen YForm-Tabelle und Addons wie ncss konnten ihr zugewiesenes Theme nie sehen. Betrifft `lib/Api/ContentBuilderApi.php`, `lib/Config/ThemeProviderBridge.php`, `lib/rex_yform_value_content_builder.php` (`getTemplateVars()`), `ytemplates/bootstrap/value.content_builder.tpl.php`, `assets/content-builder.js`.

### Changed

- **Framework-Feld im `content_builder`-YForm-Feldtyp ist jetzt ein freies Textfeld statt einer festen `choice`-Auswahl** (`bootstrap`/`uikit`/`tailwind`/`plain`). Der Wert steuert nur, welcher `templates/<framework>.php`-Dateiname pro Element zuerst gesucht wird (Fallback-Kette in `renderSlice()`: `<framework>` → `plain` → `uikit` → `bootstrap`) – war aber technisch nie auf diese vier Werte beschränkt, `ThemeProviderBridge::normalizeFramework()` (Extension Point `BUILDER_FRAMEWORK_NORMALIZE`) akzeptiert bereits jeden String. Andere Addons mit eigenen `templates/<eigener-name>.php`-Dateien in ihren Elementen (z. B. ein CSS-Framework-Bundle wie ncss) können ihren Framework-Namen jetzt direkt im Feld eintragen, ohne dass `builder` ihn erst in einer festen Liste kennen muss. Bestehende gespeicherte Werte bleiben unverändert kompatibel (beide Feldtypen speichern denselben String). Betrifft `lib/rex_yform_value_content_builder.php` (`getDefinitions()`).

## [1.1.1] - 2026-09-02

> **Voraussetzung: [MediaPlace](https://github.com/FriendsOfREDAXO/mediaplace) ≥ 2.0.0.** Wer MediaPlace einsetzt, sollte vor diesem Update auf Version 2.0.0 oder neuer aktualisieren (siehe "Fix" unten) – mit einer älteren MediaPlace-Version wird das Overlay sonst nicht mehr erkannt und es öffnet sich wieder der klassische Medienpool-Popup.

### Fix

- **MediaPlace-Erkennung nutzte noch das alte globale JS-Objekt `MP3`:** `window.rex5MediaplaceBridge` in `assets/js/mediaplace-bridge.js` prüfte auf `MP3.open()`/`MP3.openFile()`, MediaPlace hat sein globales Overlay-Objekt seit Version 2.0.0 aber in `MP` umbenannt. Dadurch öffnete sich bei aktuellem MediaPlace wieder der klassische Medienpool-Popup statt des Overlays. Auf `MP` aktualisiert.

## [1.1.0] - 2026-08-28

### Added

- MediaPlace-Weiche für alle Medien-Picker (`be_media`-Feld, SmartLinkField-Medienauswahl): Ist das separate `mediaplace`-Addon (FriendsOfREDAXO) installiert und aktiv (`window.MP3`), öffnet sich dessen modernes Overlay statt des klassischen Medienpool-Popups – gleiches Muster wie bei `mform` (siehe dessen `assets/js/mediaplace-bridge.js`), eigene, unabhängige Bridge-Datei `assets/js/mediaplace-bridge.js`. Ohne MediaPlace bleibt das klassische Popup unverändert die Voreinstellung.

### Fix

- `BUILDER_FIELDS`-Extension-Point war wirkungslos: `FieldRegistry::ensureInitialized()` rief `rex_extension::registerPoint()` auf, schrieb den Rückgabewert aber nie zurück in die interne Feldliste. Dadurch kamen über diesen Extension Point registrierte/überschriebene Feldtypen (siehe `API.md`, Abschnitt „Per Extension Point“) nie an. Rückgabewert wird jetzt wieder `self::$fields` zugewiesen (`lib/fields/FieldRegistry.php`).
- Element "Bild" (`elements/image/config.json`): Feld `media` nutzte den Typ `media`, für den kein Feldtyp registriert war und das Feld daher still auf ein reines Text-Eingabefeld zurückfiel. Auf den vorhandenen, registrierten Typ `be_media` umgestellt.

## [1.0.3] - 2026-08-09

### Changed

- UX im Content-Builder verbessert: kurze, klare und mehrsprachige Button-Bezeichnungen für Element- und Formularspeicherung.
- Hinweistexte für Bearbeitungs- und Speicherfluss vereinheitlicht und i18n-fähig gemacht.
- Fixierte YForm-Speicherleiste auf Positionierung reduziert, damit das Original-Design erhalten bleibt.

### Added

- Neues i18n-Mapping (`BUILDER_I18N`) für clientseitige Hinweise und Bestätigungsdialoge im Builder-JavaScript.

### Behavior

- Element-Speichern vor Formular-Speichern wird im Workflow nun klar erzwungen: Solange ein Element-Editor offen ist, bleibt Formular-Speichern gesperrt und zeigt eine eindeutige Meldung.
- Nested-Editor-Workflow verallgemeinert: Das Freigeben von Speichern/Übernehmen nach „Element speichern“ funktioniert jetzt hierarchiebasiert für alle verschachtelten Elemente, inklusive zukünftiger eigener Columns-ähnlicher Typen.

## [1.0.1] - 2026-08-07

### Changed

- Modulseite aufgeteilt: eigene Bereiche für Buildermodul (Full Builder) und Einzelmodule inkl. klarer Übersichtsseite als Einstieg.
- Demo-Flow verschlankt: direkter Einstieg in den Editor, kürzere Hinweistexte und fokussierter Button "Eigene Elemente testen".
- Demo-Elementauswahl über expliziten Test-Button statt klassischem Formular-Submit, um irreführende Navigation in die Struktur zu vermeiden.

### Fix

- `content_builder`-Feld: Standard-Datenbanktyp von `text` (max. 65.535 Byte) auf `mediumtext` (max. 16 MB) umgestellt. Bei umfangreichen eingefügten Inhalten (z. B. Word-Paste) konnte die JSON-Slice-Struktur beim Speichern abgeschnitten werden, wodurch das Feld nach dem erneuten Öffnen leer erschien.

## [1.0.0-beta8] - 2026-07-23


### Repeater-Modals und Farb-UX

- JS refactored

## [1.0.0-beta7] - 2026-07-12

### Repeater-Modals und Farb-UX

- Neues Feld `color` im Builder ergänzt (kompakter Color-Picker mit Hex-Anzeige).
- Repeater-Modals unterstützen jetzt `modal_size` (`sm`, `md`, `lg`, `xl`, `full`).
- Grundlage für breitere, element-spezifische Optionen-Modals (z. B. im ECharts-Element) geschaffen.

## [1.0.0-beta3] - 2026-06-26

### YForm-Listen-Profile und Doku

- Profilverwaltung um Produkt-Mappings (Preis, alter Preis, Währung, Badge, Verfügbarkeit) erweitert.
- Templates für UIkit, Bootstrap und Plain um Produktausgabe ergänzt.
- Eigene Profilseite für YForm-Listen mit Hero-Einleitung und verbessertem Styling.
- README um Funktionsbeschreibung und Ausblick zum Modus "YForm NoCode" ergänzt.

## [1.0.0-beta2] - 2026-06-25

### Demo-Editor und Layouts

- Builder-Demo als echter Editor mit vorgefüllten Demo- und Default-Elementen.
- Spaltenlayout mit verschachtelter Struktur in der Demo ergänzt.
- Unterschiedliche Hintergründe für äußere und innere Layout-Ebenen.

## [1.0.0-beta1] - 2026-06-25

### 1st Beta

- Erstveröffentlichung des Addons `builder`.
- Page- und Contentbuilder für REDAXO mit modularen Elementen.
- Integration für YForm und REDAXO-Module.
- Erweiterbarkeit über Extension Points und externe Elementpfade.
- Framework-Templates für UIkit, Bootstrap und Plain HTML.
- Medienmodell mit `content_builder` und virtuellen Typen `cb_<preset>__<width>`.
- Dokumentation in `README.md`, `API.md`, `DEV.md`, `SCHEMA.md` und `TUTORIAL.md`.
