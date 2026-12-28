# Migration

Diese Seite beschreibt, wie der Builder seine Inhalte speichert. Sie ist die Grundlage für zwei Umstiege:

1. **Builder 1.x → 2.0:** innerhalb von REDAXO 5, weitgehend automatisch (siehe unten)
2. **Builder 2.x → REDAXO 6 / fluid:** später. Datenformat und Begriffe sind dafür schon jetzt an fluid angelehnt.

## Muss ich auf 2.0 wechseln?

Builder 2.0 ist eine **Vorbereitung auf REDAXO 6 und fluid**. Für die Redaktion ändert sich wenig, technisch ist 2.0
nicht kompatibel mit 1.x (neues Datenformat, Einzelmodule entfallen, entfernte Klassen, siehe unten).

**Bei 1.x bleiben** ist in Ordnung, wenn ein Wechsel zu REDAXO 6 nicht geplant ist. 1.x läuft unter REDAXO 5 weiter.
Neue Funktionen kommen nur noch in 2.x.

**Auf 2.0 wechseln** lohnt sich, wenn die Website später auf REDAXO 6 / fluid umziehen soll. Dann ist vorzubereiten:

1. Datensicherung anlegen und das Update zuerst auf einer Kopie der Website testen.
2. Einzelmodule aus 1.x mit `builder:migrate --modules` in das Buildermodul umstellen (bis dahin werden sie nur noch
   ausgegeben, nicht mehr bearbeitet).
3. Inhalte mit `builder:migrate` in das Datenformat 2 bringen (passiert beim Speichern auch von selbst).
4. Eigene Elemente und eigener Code: entfernte und veraltete Klassen ersetzen (Liste unter „Umstieg Builder 1.x → 2.0“).
5. Spalten über das Spalten-Modul (fluid_columns) statt über verschachtelte Builder-Spalten anlegen, wo möglich.

Was danach für REDAXO 6 noch nötig ist, steht fest, sobald fluid veröffentlicht ist. Datenformat und Begriffe
(`uid`, `module`, `data`, `tunes`) sind schon jetzt an fluid angelehnt.

## Wo Builder-Inhalte liegen

| Ort | Spalte | Inhalt |
|---|---|---|
| YForm-Feld `content_builder` | die Spalte des Feldes (z. B. `rex_table_news.text`) | Blockliste als JSON |
| Buildermodul | `rex_article_slice.valueN` (Slot des Moduls, meist `value1`) | Blockliste als JSON |
| Spalten (fluid_columns) | `rex_article_slice.fluid_col` | Nummer der Spalte des Blocks, die Blockliste steht wie oben im Buildermodul |

Ein Buildermodul ist jedes Modul, dessen Eingabe `Module::createWithValue(N, …)` oder `ModuleBuilder::create(N, …)` aufruft. `N` ist der Slot.

## Datenformat 2

Eine Blockliste ist ein JSON-Array. Jeder Block hat dieselbe Form wie ein Block in fluid:

```json
[
  {
    "uid": "k3m9x2p7qa",
    "module": "starter_text",
    "online": true,
    "data": {"headline": "Titel", "headline_level": "h2", "text": "<p>…</p>"},
    "tunes": {"margin_top": "uk-margin-medium-top", "enable_section": "0"}
  }
]
```

| Schlüssel | Bedeutung |
|---|---|
| `uid` | feste ID des Blocks (`[A-Za-z0-9_-]{1,64}`), bleibt beim Bearbeiten und Verschieben gleich |
| `module` | Schlüssel des Elements (`#[AsElement('starter_text', …)]` bzw. Ordnername) |
| `online` | `false` = Block offline, wird nicht ausgegeben |
| `data` | Inhalt: Werte der Felder des Elements |
| `tunes` | Darstellung: Abschnitt, Container, Hintergrund, Abstände (siehe [Tunes](#tunes)) |

Leere `data`/`tunes` werden als `{}` gespeichert. Gespeichert wird mit `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`.

**Format 1** (Builder 1.x) war `{id, type, online, data}` mit den Tunes in `data`. Es wird überall weiter gelesen.
`Content\BlockData::decode()` liefert immer Format 2, `BlockData::toEditor()` die flache Form für Editor und
Templates (`$elementData` enthält Inhalt **und** Tunes).

### Tunes

Tunes sind die Felder, die nicht den Inhalt, sondern die Darstellung des Blocks betreffen. Standard sind
(`Content\Tunes::NAMES`):

`enable_section`, `enable_container`, `section_bg`, `section_bg_image`, `section_padding`, `section_light`,
`container_width`, `margin_top`, `margin_bottom`, `spacing_top`, `spacing_bottom`

Ein Element kann eigene Tunes festlegen (`Element::tunes()` bzw. `'tunes' => [...]` in der Definition). Über den
Extension Point `BUILDER_TUNES` lässt sich die Standardliste erweitern.

### Verschachtelte Blöcke (Element „Spalten-Layout“)

Das Element `columns` speichert seine Spalten in `data.columns`: eine Liste von Spalten, jede mit einer eigenen
Blockliste im Format 2. Das ist das einzige Element mit verschachtelten Blöcken.

> In fluid (und in fluid_columns) gibt es keine Verschachtelung: ein Layout-Block, danach die Blöcke mit ihrer
> Spalte. Beim Umstieg wird aus einem `columns`-Block ein Layout-Block, seine Blöcke folgen flach dahinter, die
> Spalte steht in den Tunes des Blocks (siehe [Spalten](#spalten)).

## Wertformate der Feldtypen

So stehen die Werte in `data`/`tunes`. Geprüft an allen Inhalten einer Produktivinstanz (385 Blocklisten).

| Feldtyp | gespeicherter Wert | Beispiel | Ziel in REDAXO 6 / fluid |
|---|---|---|---|
| `text` | String | `"Titel"` | `Text` |
| `textarea` | String | `"Zeile 1\nZeile 2"` | `Textarea` |
| `tinymce`, `cke5` | String (HTML) | `"<p>…</p>"` | `RichText` |
| `rich_headline` | String (HTML, nur Inline) | `"Titel <em>kursiv</em>"` | `RichText` (Inline) |
| `checkbox` | `"0"` / `"1"` | `"1"` | `Checkbox` (bool) |
| `choice`, `select`, `radio_image` | String (Wert der Option) | `"h2"` | `Choice` |
| `color`, `color_swatches` | String | `"uk-background-muted"` | `Choice` / `Design` |
| `be_media` | Dateiname | `"bild.jpg"` | `MediaPicker` |
| `be_media_list` | Dateinamen mit Komma, ohne Leerzeichen | `"a.jpg,b.pdf"` | `MediaPicker` (mehrfach) |
| `be_link` | Artikel-ID als String | `"42"` | `Link` / `ArticlePicker` |
| `smart_link` | **JSON als String** (`{multiple, items: [{type, value, label, pdfjs}]}`); ältere Werte: einfacher String | `"{\"multiple\":false,\"items\":[…]}"` | `Link` / `Links`, beim Umstieg `json_decode` |
| `be_table_select` | Datensatz-ID als String | `"1"` | `YFormTable` |
| `yform_picker` | Datensatz-ID als String | `"3"` | `YFormTable` |
| `repeater` | Liste von Objekten (Feldname → Wert, Werte wie oben) | `[{"title":"…","content":"<p>…</p>"}]` | `Collection` |
| `table_editor` | **JSON als String** (`{caption, has_header_row, cols, rows}`) | `"{\"caption\":\"\",…}"` | beim Umstieg `json_decode` |
| `info` | – (wird nicht gespeichert) | | – |

Regeln:

- Werte sind Strings wie in REDAXO-Formularen, auch Zahlen und Checkboxen. Ein leerer Wert ist `""`.
- Medien werden mit Dateinamen gespeichert, Artikel mit ihrer ID: beides bleibt beim Umstieg gültig.
- Felder, die ein Element nicht mehr kennt, bleiben in `data` erhalten und werden ignoriert.

## Spalten

| | Builder 2 | fluid_columns (REDAXO 5) | fluid (REDAXO 6) |
|---|---|---|---|
| Spalten im Artikel | Buildermodul in einer Spalte von fluid_columns | Spalten-Block, danach Blöcke mit `fluid_col` | Layout-Block, danach Blöcke mit Spalte in `tunes` |
| Spalten in YForm | Element `columns` (verschachtelt in `data.columns`) | – | Layout-Block |

Im Artikel setzt man Builder-Elemente in Spalten, indem man das **Buildermodul in die Spalte** setzt. In einer
Spalte gilt:

- Elemente geben **keinen eigenen Abschnitt und Container** aus, das Spalten-Modul baut das Raster. Das gilt für
  Elemente, die das Wrapper-Fragment `ycb_elements/wrapper.php` (bzw. `klxm_elements/wrapper.php`) nutzen. Eigene
  Templates fragen `Content\RenderContext::inColumn()` ab.
- `Content\RenderContext::share()` liefert den Anteil der Spalte an der Breite (z. B. `0.5`), etwa für Bildgrößen.
- Im Editor fehlen die Elemente `columns` und `section` sowie Elemente mit `'in_columns' => false` (z. B. ein
  Bühnenbild über die volle Breite).
- Gespeichert wird nichts anders: die Darstellung hängt nur davon ab, wo der Block steht.

## Elemente

| Builder 2 (REDAXO 5) | fluid (REDAXO 6) |
|---|---|
| Klasse mit `#[AsElement('key', 'Label', icon:, category:)]`, erbt von `Element\Element` | Klasse mit `#[AsFluidBlock(...)]`, erbt von `BlockModule` |
| `fields()` liefert Feld-Arrays (`'type' => 'be_media'`) | Eigenschaften mit Feld-Attributen (`#[MediaPicker('Bild')]`) |
| `fieldGroups()` (Register) | Register/Gruppen im Block |
| `tunes()` | `tunes` des Blocks |
| Template je Framework in `templates/{uikit,bootstrap,plain}.php` mit `$elementData` | Template des Blocks |
| Registrierung: `Catalog::register(MyElement::class)` in `boot.php` | Auto-Discovery über das Attribut |

Ordner-Elemente (`elements/<key>/config.php`) funktionieren weiter. Für den Umstieg empfiehlt sich die Klasse:
die Metadaten stehen im Attribut, das Feld-Array zieht unverändert nach `fields()` um.

Beim Umstieg auf fluid entsteht aus jedem Feld-Array ein Feld-Attribut nach der Tabelle oben; `data` und `tunes`
der gespeicherten Blöcke passen bereits.

## Umstieg Builder 1.x → 2.0

1. **Sicherung** der Datenbank.
2. Builder 2.0 installieren. Beim ersten Aufruf des Backends schreibt der Builder alle Inhalte auf Format 2 um
   (YForm-Felder und Buildermodule). Von Hand: `php bin/console builder:migrate` (vorher `--dry-run`).
3. **Einzelmodule** (ein Modul pro Element, Keys `yfcb_<element>` bzw. `cb_<element>`) können nicht mehr angelegt
   werden. Vorhandene werden nach dem Update weiter ausgegeben; beim Bearbeiten erscheint ein Hinweis, der Inhalt
   bleibt beim Speichern erhalten. Zum Bearbeiten werden ihre Blöcke auf das Buildermodul umgestellt:
   ```bash
   php bin/console builder:migrate --modules --dry-run   # zeigt, was umgestellt würde
   php bin/console builder:migrate --modules             # Ziel: Modul mit Key yfcb_builder (wird angelegt)
   php bin/console builder:migrate --modules --target=mein_builder
   ```
   Jeder Block eines Einzelmoduls wird ein Buildermodul-Block mit genau einem Element. Die Einzelmodule bleiben
   stehen und können danach in der Modulverwaltung gelöscht werden. Das Buildermodul muss in den Templates
   erlaubt sein, in denen die Einzelmodule erlaubt waren.
4. Eigene Elemente: Ordner-Elemente laufen unverändert. Templates, die `$data['type']`/`$data['id']` einer
   Blockliste selbst auswerten, lesen besser `$block['module'] ?? $block['type']` und `$block['uid'] ?? $block['id']`,
   oder nutzen `BlockData::decode()`.
5. AddOns, die Builder-JSON selbst lesen (Suche, Inhaltsverzeichnisse): `BlockData::decode()` verwenden.

Veraltet (laufen nur für alte Einzelmodule weiter, entfallen in 3.0): `Module::create()`,
`Module::createByValueId()`, `Module::getSliceValueForModule()`.

Entfernt in 2.0: `ElementManager`, `ElementRegistry`, `TemplateEngine`, `PageBuilder`, YForm-Wert `builder_page`.
Ersatz für die Element-Abfragen ist `Element\Catalog` (`all()`, `get()`, `path()`, `template()`, `tunes()`).

## Checkliste für den späteren Umstieg auf REDAXO 6 / fluid

- [ ] Alle Inhalte auf Format 2 (`builder:migrate --dry-run` zeigt 0 Änderungen)
- [ ] Keine Einzelmodule mehr (`builder:migrate --modules --dry-run` meldet keine)
- [ ] Elemente als Klassen (`#[AsElement]`), Feldtypen aus der Tabelle oben
- [ ] Je Element ein fluid-Block mit denselben Feldnamen; `table_editor` und `smart_link` beim Übernehmen decodieren
- [ ] Element `columns` in YForm → Layout-Block plus flache Blöcke; Buildermodule in fluid_columns-Spalten → Blöcke
      direkt in der Spalte (die Spalte steht in `tunes`)
