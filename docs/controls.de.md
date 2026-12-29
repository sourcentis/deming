# Kontrollen

## Liste der Kontrollen {#list}

Diese Ansicht zeigt die Liste der Kontrollen an und ermöglicht es, sie zu filtern nach:

* Domäne,

* Klausel,

* Geltungsbereich,

* Planungszeitraum,

* Status der Kontrolle: alle, erledigt und zu erledigen.

Mit der Schaltfläche „Spalten“ können die angezeigten Spalten ausgewählt werden, und mit den Schaltflächen „Kopieren“
und „Exportieren“ kann die angezeigte Liste kopiert oder in eine Tabellenkalkulation exportiert werden.

[![Screenshot](images/c1.de.png)](images/c1.de.png)

Wenn Sie klicken auf:

* die Domäne, gelangen Sie zur [Anzeige der Sicherheitsdomäne](config.de.md#domains)

* die Klausel, gelangen Sie zur [Anzeige der Sicherheitsmaßnahme](measures.de.md#show)

* das Durchführungsdatum, das Planungsdatum oder das Datum der nächsten Kontrolle, gelangen Sie zur [Anzeige der Kontrolle](#show)

## Eine Kontrolle anzeigen {#show}

Diese Ansicht enthält die Informationen einer Kontrolle:

* den Namen der Kontrolle;

* das Ziel der Kontrolle;

* die Attribute;

* die Daten;

* das Modell;

* das Planungsdatum, das Durchführungsdatum und das Datum der nächsten Kontrolle;

* die Nachweise: eine Miniaturansicht für jedes Bild und ein Symbol je nach Typ für die anderen Dokumente,
  mit ihrer Größe und ihrem Datum. Ein Klick auf ein Bild oder ein PDF öffnet es in einem Vorschaufenster,
  in dem Sie zum vorherigen oder nächsten Dokument wechseln und es herunterladen können.
  Ein rotes Abzeichen kennzeichnet einen Nachweis, dessen Datei fehlt oder seit dem Hochladen verändert wurde;

* die der Kontrolle zugewiesene Note; und

* den der Kontrolle zugewiesenen Score (grün, orange oder rot).

Die Schaltflächen „Erledigen“ und „Planen“ sind vorhanden, wenn diese Kontrolle noch nicht durchgeführt wurde.

Die Schaltflächen „Editieren“, „Kopieren“, „Löschen“ und „Historie“ sind vorhanden, wenn der Benutzer Administrator ist.

[![Screenshot](images/c2.de.png)](images/c2.de.png)

Wenn Sie klicken auf:

* „Erledigen“, gelangen Sie zur [Ansicht zur Durchführung einer Kontrolle](#make)

* „Planen“, gelangen Sie zur [Ansicht zur Planung einer Kontrolle](#plan)

* „Editieren“, gelangen Sie zur [Ansicht zum Ändern der Kontrolle](#edit)

* „Kopieren“, gelangen Sie zur [Ansicht zum Erstellen einer Kontrolle](#create), vorausgefüllt mit den Daten dieser Kontrolle

* „Löschen“, wird die Kontrolle gelöscht und Sie gelangen zur [Liste der Kontrollen](#list)

* „Historie“, gelangen Sie zur [Änderungshistorie](config.de.md#logs) dieser Kontrolle

* „Abbruch“, gelangen Sie zur [Liste der Kontrollen](#list)

Ist der [KI-Agent](ai.de.md) aktiviert, öffnet das Roboter-Symbol „KI-Analyse“ oben rechts unter der Hilfe-Schaltfläche
ein Fenster mit einer KI-Analyse der Kontrolle. Siehe [Die Analyse verwenden](ai.de.md#use).

## Eine Kontrolle erstellen {#create}

Eine Kontrolle kann auf drei Arten erstellt werden:

* Ausgehend von einer Sicherheitsmaßnahme: Die Schaltfläche „Planen“ der [Anzeige der Maßnahme](measures.de.md#plan)
  erstellt eine neue Kontrolle, die mit den Daten der Maßnahme vorausgefüllt ist.

* Durch Kopieren einer Kontrolle: Die Schaltfläche „Kopieren“ der [Anzeige der Kontrolle](#show) öffnet das
  Erstellungsformular, vorausgefüllt mit den Daten dieser Kontrolle.

* Manuell: In der [Liste der Kontrollen](#list) öffnet die Schaltfläche „Neu“ das Erstellungsformular.

[![Screenshot](images/c4.de.png)](images/c4.de.png)

Diese Ansicht enthält die folgenden Felder:

* die zugehörige(n) Klausel(n);

* den Namen der Kontrolle;

* den Geltungsbereich;

* das Ziel der Kontrolle;

* die Attribute;

* die zu erhebenden Daten;

* das Berechnungsmodell des Scores;

* den Aktionsplan, der anzuwenden ist, wenn die Kontrolle fehlschlägt;

* das Planungsdatum und die Periodizität und

* die für die Durchführung der Kontrolle Verantwortlichen.

Wenn Sie klicken auf:

* „Sichern“, wird die Kontrolle gespeichert und Sie gelangen zur [Liste der Kontrollen](#list)

* „Abbruch“, gelangen Sie zur [Liste der Kontrollen](#list)

## Eine Kontrolle ändern {#edit}

Mit dieser Ansicht können die Informationen einer bestehenden Kontrolle geändert werden.

Sie ist nur für Benutzer mit der Rolle **Administrator** zugänglich.

Zusätzlich zu den Feldern der [Erstellungsansicht](#create) enthält sie das Ergebnis der Kontrolle: Durchführungsdatum,
Beobachtungen, Nachweise, Note, Score und Indikator.

Wenn Sie klicken auf:

* „Sichern“, werden die Änderungen gespeichert und Sie gelangen zur [Anzeige der Kontrolle](#show)

* „Abbruch“, gelangen Sie zur [Anzeige der Kontrolle](#show)

## Eine Kontrolle planen {#plan}

Mit dieser Ansicht kann eine Kontrolle geplant werden.

Diese Ansicht enthält die Informationen einer Kontrolle:

* den Namen der Kontrolle;

* das Ziel der Kontrolle;

* das Planungsdatum;

* die Periodizität; und

* die für die Durchführung der Kontrolle Verantwortlichen.

[![Screenshot](images/c5.de.png)](images/c5.de.png)

Wenn Sie klicken auf:

* „Planen“, werden das Planungsdatum, die Wiederholung und die Verantwortlichen aktualisiert und Sie gelangen zur [Anzeige der Kontrolle](#show)

* „Un-Planen“, wird die Kontrolle entfernt und Sie gelangen zur [Liste der Kontrollen](#list)

* „Abbruch“, gelangen Sie zur [Anzeige der Kontrolle](#show)


### Geplante Termine verteilen {#schedule}

Der Befehl

    php artisan deming:schedule-controls

verteilt die geplanten Termine der durchzuführenden Kontrollen gleichmäßig über die nächsten 12 Monate, ab heute.

Standardmäßig zeigt er nur die aktuellen und die neuen Termine an: Es wird nichts gespeichert. Mit `--force` werden die
neuen Termine in einer einzigen Transaktion gespeichert, und jede geänderte Kontrolle wird in den
[Logs](config.de.md#logs) unter dem Benutzer mit der Kennung 1 eingetragen.

#### Optionen

| Option | Wirkung |
|--------|---------|
| `--order=interleaved` | Mischt die Domänen über das ganze Jahr (Standard) |
| `--order=sequential` | Plant die Domänen nacheinander |
| `--domain="…"` | Nur die Kontrollen dieser Domäne (genauer Titel); kann wiederholt werden |
| `--scope="…"` | Nur die Kontrollen dieses Geltungsbereichs; kann wiederholt werden |
| `--extra-days=N` | Erhöht die maximale Verschiebung jeder Kontrolle um N Tage (0 bis 365, Standard: 0) |
| `--force` | Speichert die neuen Termine |

Mit `--domain` oder `--scope` werden nur die ausgewählten Kontrollen verteilt, über die gesamten 12 Monate.

#### Die Reihenfolge wählen {#schedule-order}

Die Termine werden in beiden Fällen gleichmäßig verteilt. `--order` bestimmt nur, **welche Kontrolle welchen Termin
erhält**.

In beiden Reihenfolgen folgen die Kontrollen einer Domäne den Klauseln der Sicherheitsmaßnahmen (`A.5.2` vor `A.5.10`).
Eine Kontrolle, die mit mehreren Sicherheitsmaßnahmen verknüpft ist, wird nach der ersten Domäne und Klausel eingeordnet.

Beispiel mit einer Domäne A mit vier Kontrollen und einer Domäne B mit zwei, vom ersten bis zum letzten Termin:

| Reihenfolge | 1 | 2 | 3 | 4 | 5 | 6 |
|-------------|---|---|---|---|---|---|
| `interleaved` | A.1 | B.1 | A.2 | A.3 | B.2 | A.4 |
| `sequential` | A.1 | A.2 | A.3 | A.4 | B.1 | B.2 |

* **`interleaved`** (verschränkt): Jede Domäne wird im Verhältnis zur Anzahl ihrer Kontrollen über das ganze Jahr
  verteilt. Geeignet, um alle Domänen regelmäßig abzudecken und die Arbeit der Teams über das Jahr zu verteilen.
* **`sequential`** (nacheinander): Eine Domäne wird abgeschlossen, bevor die nächste beginnt, in der Reihenfolge der
  Titel: `27001:2022`, dann `27001:2022-5`, dann `27001:2022-6`. Kontrollen ohne Sicherheitsmaßnahme kommen zuletzt.
  Geeignet, um ein Thema nach dem anderen zu bearbeiten, oder wenn eine Domäne vor einer anderen kommen muss.

Die Reihenfolge ist eine Präferenz: Jede Kontrolle muss auch nahe an ihrem aktuellen Termin bleiben (siehe unten). Eine
Kontrolle kann daher vor oder nach ihrem Platz in der Reihenfolge liegen. `--extra-days` gibt mehr Spielraum, um sie
einzuhalten.

#### Regeln

* Jede Kontrolle wird höchstens um die Hälfte ihrer Periodizität um ihren aktuellen Termin verschoben: ±6 Monate für eine
  jährliche, ±3 Monate für eine halbjährliche Kontrolle. Bei einer ungeraden Anzahl von Monaten wird die Hälfte
  abgerundet und um 15 Tage erhöht: ±15 Tage für eine monatliche Kontrolle.
* `--extra-days=N` erhöht diese Grenze um N Tage, davor und danach, unabhängig von der Periodizität. Mit
  `--extra-days=60` wird eine jährliche Kontrolle um höchstens 6 Monate und 60 Tage verschoben, eine monatliche um
  höchstens 75 Tage: Mit `--domain` oder `--scope` lässt sich die Wirkung begrenzen. Die Termine bleiben innerhalb der
  12 Monate.
* Ein Termin an einem Wochenende wird auf den folgenden Montag verschoben, oder auf den vorhergehenden Freitag, wenn
  der Montag außerhalb des erlaubten Zeitraums liegt.
* Überfällige, wöchentliche und einmalige Kontrollen, Kontrollen ohne Periodizität oder mit einer Periodizität von mehr
  als 12 Monaten, nach den 12 Monaten geplante Kontrollen und Kontrollen, für die kein Termin gefunden wurde, werden
  nicht verschoben: Sie werden gesondert aufgelistet.

#### Beispiele

Den Plan mit den Domänen nacheinander anzeigen:

    php artisan deming:schedule-controls --order=sequential

Diesen Plan speichern:

    php artisan deming:schedule-controls --order=sequential --force

Die Reihenfolge besser einhalten, mit 60 Tagen mehr Verschiebung:

    php artisan deming:schedule-controls --order=sequential --extra-days=60

Nur die Kontrollen von zwei Domänen verteilen:

    php artisan deming:schedule-controls --domain="27001:2022" --domain="27001:2022-5"

## Eine Kontrolle durchführen {#make}

Mit dieser Ansicht kann eine Sicherheitskontrolle durchgeführt werden.

Diese Ansicht enthält:

* die Klausel(n),

* den Namen der Kontrolle,

* das Ziel,

* die Eingabedaten,

* das Durchführungsdatum und das Planungsdatum,

* die Beobachtungen der Kontrolle,

* einen Bereich zum Speichern der Nachweise (mit **STRG+V** kann eine Datei oder ein Bildschirmfoto eingefügt werden),

* einen Link zum Herunterladen des Kontrollblatts,

* das angewandte Berechnungsmodell,

* die Note,

* den Score,

* den Aktionsplan (die Option „Aktionsplan erstellen“ erstellt einen [Aktionsplan](actions.de.md)),

* das Datum der nächsten Kontrolle.

[![Screenshot](images/c3.de.png)](images/c3.de.png)

Wenn Sie klicken auf:

* „Erledigen“, wird die Kontrolle gespeichert und eine neue Kontrolle zum geplanten Datum erstellt

* „Sichern“, wird die Kontrolle gespeichert

und Sie kehren zur [Liste der Kontrollen](#list) zurück.


## Kontrollblatt {#sheet}

Das Kontrollblatt ist ein Word-Dokument, das von der Anwendung auf Grundlage der Daten der Kontrolle erzeugt wird.

Mit diesem Blatt können die gemachten Beobachtungen beschrieben, Bildschirmfotos oder Tabellen hinzugefügt und die Beobachtungen __elektronisch signiert__ werden.

[![Screenshot](images/report3.png)](images/report3.png)

Das Kontrollblatt kann an die Dokumentvorlage Ihrer Organisation [angepasst](config.de.md#templates) werden.
