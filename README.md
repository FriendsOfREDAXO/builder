<p align="center">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/builder/assets/banner.png" alt="builder 2 – Inhalte aus Elementen bauen, vorbereitet auf REDAXO 6 und fluid">
</p>

# Builder

Page und Contentbuilder für REDAXO. Modular und erweiterbar.

Komplexe Layouts oder Datenstrukturen visuell gestalten. Mit Builder ist das möglich.

> **Builder 2.0 bereitet auf REDAXO 6 / fluid vor und ist nicht kompatibel mit 1.x.**
> Wer keinen Wechsel zu REDAXO 6 plant, kann bei 1.x bleiben. Für den Umstieg siehe
> [MIGRATION.md](MIGRATION.md#muss-ich-auf-20-wechseln).

<p align="center">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/builder/assets/bubble.png" alt="Builder im Kompaktmodus: der Inhalt sieht aus wie auf der Website, über dem gewählten Element schwebt eine dunkle Werkzeugleiste mit editieren, löschen, Pfeilen und online" width="640">
</p>

## Redaktionshilfe

### Grundprinzip

Der Builder besteht aus einzelnen Elementen, die untereinander angeordnet werden.
Jedes Element bildet einen inhaltlichen Baustein, zum Beispiel:

- Überschrift
- Text
- Trenner
- Karten
- Spalten

Aus diesen Bausteinen wird der Inhalt Schritt für Schritt aufgebaut.

### So arbeitet ihr im Builder

#### 1. Neues Element hinzufügen

Über **Element hinzufügen** (hellblaue Leiste unten) oder das Plus in der Kopfzeile eines Elements wird an der gewünschten Stelle ein neues Element eingefügt.

Je nach Konfiguration stehen nur die Elemente zur Auswahl, die für diesen Bereich erlaubt sind.

#### 2. Element bearbeiten

Jedes Element hat eine Kopfzeile wie die Blöcke in REDAXO: links der Name, rechts **editieren**, **löschen**, **online/offline**, Kopieren und die Pfeile. Mit **editieren** wird die Bearbeitung geöffnet; die Kopfzeile bleibt dabei stehen. Offline geschaltete Elemente haben einen gestrichelten Rahmen und eine gedimmte Vorschau.

<p align="center">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/builder/assets/leisten.png" alt="Builder mit Kopfzeilen: jedes Element hat links den Namen und rechts editieren, löschen, online, Kopieren und Pfeile; das letzte Element ist offline und gedimmt" width="640">
</p>

<p align="center">
  <img src="https://raw.githubusercontent.com/FriendsOfREDAXO/builder/assets/bearbeiten.png" alt="Ein Element in Bearbeitung: Felder für Überschrift, Ebene und Text mit Editor, darunter Element speichern, Formular speichern und Abbrechen" width="640">
</p>

Dort lassen sich zum Beispiel anpassen:

- Texte
- Überschriften
- Bilder
- Abstände
- Hintergrundoptionen
- Layout-Einstellungen

Mit **Element speichern** werden die Änderungen in den Builder übernommen.

Wichtig: Dadurch ist das Element noch nicht endgültig gespeichert. Dauerhaft gespeichert wird erst, wenn das gesamte Formular oder der Datensatz gespeichert wird.

#### 3. Reihenfolge ändern

Mit den Pfeilen in der Kopfzeile werden Elemente nach oben und unten verschoben.

#### 4. Elemente löschen

Mit **löschen** wird ein Element entfernt. Mit **online/offline** wird es nur ausgeblendet; offline geschaltete Elemente haben eine graue Kopfzeile.

### Arbeiten mit Spalten

Das Element **Spalten-Layout** enthält eigene Bereiche (gestrichelt umrandet), in die wiederum weitere Elemente eingefügt werden können.

In Artikeln mit dem AddOn **fluid_columns** setzt man stattdessen das Buildermodul in eine Spalte. Dort geben die Elemente keinen eigenen Abschnitt aus, und Spalten oder Bühnenbilder stehen nicht zur Auswahl.

Wichtig dabei:

- Innerhalb von Spalten gelten dieselben Bearbeitungsregeln wie außerhalb.
- Auch dort können Elemente hinzugefügt, bearbeitet, verschoben, kopiert und gelöscht werden.
- Je nach Feld-Konfiguration können innerhalb von Spalten nur bestimmte Elemente erlaubt sein.

### Kopieren und Einfügen

Wenn Copy & Paste aktiviert ist, kann ein Element kopiert und an anderer Stelle wieder eingefügt werden.

Beim Kopieren wird der aktuelle Inhalt des Elements inklusive seiner Einstellungen übernommen. Das ist besonders nützlich, wenn ähnliche Abschnitte mehrfach gebraucht werden und nur kleine Anpassungen nötig sind.

Typischer Ablauf:

1. Element über das Kopieren-Symbol kopieren.
2. An der gewünschten Stelle das Plus-Menü öffnen.
3. **Element einfügen** auswählen.

Wichtig dabei:

- Das eingefügte Element ist zunächst eine Kopie des Originals und kann danach unabhängig weiterbearbeitet werden.
- Das Einfügen funktioniert auch innerhalb von Spalten, sofern der Zielbereich dieses Element erlaubt.
- Sichtbar und dauerhaft gespeichert wird die Kopie erst, wenn anschließend auch das gesamte Formular oder der Datensatz gespeichert wird.

### Kompaktmodus

Der Kompaktmodus ist voreingestellt (wie in fluid): Der Inhalt sieht aus wie auf der Website. Fährt man mit der Maus über ein Element oder erreicht es mit der Tabulatortaste, schwebt darüber eine Leiste mit **editieren**, **löschen**, Pfeilen, **online/offline**, Einfügen und Kopieren. Der Schalter **Kompaktmodus** im Kopf des Builders wechselt zur Ansicht mit Kopfzeilen; die Wahl merkt sich der Browser. Die Voreinstellung lässt sich in den Einstellungen ändern.

### Speichern

Im Builder gibt es zwei Ebenen:

- **Element speichern**: übernimmt Änderungen nur in den aktuellen Builder-Inhalt.
- **Formular speichern** bzw. **Datensatz speichern**: speichert den gesamten Inhalt dauerhaft.

### Neuer Speicher-Workflow (wichtig)

Damit keine Änderungen verloren gehen, ist der Ablauf jetzt bewusst geführt:

1. Element öffnen und bearbeiten.
2. Mit **Element speichern** das Element in den Builder übernehmen.
3. Danach mit **Formular speichern** oder **Datensatz speichern** dauerhaft sichern.

Solange ein Element-Editor noch offen ist, bleibt das Formular-Speichern gesperrt.
Ihr seht dann einen Hinweis wie:

- **Erst Element speichern, dann Formular speichern.**

Zusätzlich gibt es im Element-Editor den Button **Formular speichern**.
Damit wird zuerst das aktuelle Element gesichert und anschließend direkt das Formular gespeichert.

Wenn der Builder verlassen wird, ohne das gesamte Formular zu speichern, gehen ungespeicherte Änderungen verloren.

### Praktische Tipps

- Größere Inhalte Abschnitt für Abschnitt bearbeiten.
- Bei längeren Bearbeitungen regelmäßig den gesamten Datensatz speichern.
- Spalten nur dort einsetzen, wo wirklich ein mehrspaltiges Layout gebraucht wird.
- Nach Umbauten Reihenfolge und Abstände der Elemente prüfen.

### Tipps und Tricks

- Erst grob die Reihenfolge der Elemente aufbauen und Inhalte danach im Detail pflegen.
- Lieblingselemente im Menü „Element hinzufügen“ mit dem Stern markieren – sie stehen dann ganz oben.
- Häufig genutzte Elemente lieber kopieren als neu anlegen, wenn Aufbau und Einstellungen ähnlich bleiben sollen.
- Bei langen Seiten den Kompaktmodus nutzen, um schneller durch den Inhalt zu navigieren.
- Nach dem Verschieben oder Einfügen kurz prüfen, ob Überschriften, Abstände und Spaltenaufteilung noch stimmig wirken.
- Bei verschachtelten Spalten zuerst die grobe Struktur anlegen und danach die Inhalte innerhalb der Spalten befüllen.
- Wenn ein Bereich unübersichtlich wird, lieber mehrere einfache Elemente verwenden als ein einzelnes Element zu stark zu überladen.
- Bilder und Texte möglichst direkt nach dem Einfügen eines Elements pflegen, damit der Aufbau später leichter nachvollziehbar bleibt.

### Wenn etwas nicht klappt

Wenn ein Element nicht wie erwartet reagiert oder eine Auswahl fehlt, liegt das oft an einer bewussten Einschränkung der Feld-Konfiguration.

In solchen Fällen:

- zuerst Eingabewerte prüfen
- dann den Datensatz einmal speichern und neu laden
- bei weiterhin bestehendem Problem die Administratoren informieren

Technische Hinweise, Installation, Starter-Addon und weiterführende Entwickler-Dokumentation stehen Administratoren auf einer separaten Doku-Seite zur Verfügung.
