# Arbeitsjournal: Bewertung Praktika

Das Konzept ([`konzept.md`](konzept.md)) beschreibt, was die Anwendung können soll. Dieses Journal hält fest, was wann passiert ist, welche Entscheidungen wir getroffen haben und warum.

Neue Einträge kommen unten dazu.

---

## Roadmap

Vorgabe aus der Praxisaufgabe (Stand 20.10.2026): Ein Schritt nach dem anderen, nach jedem im Browser nachsehen.

| # | Schritt | Fertig, wenn | Stand |
|---|---|---|---|
| 1 | Projekt aufsetzen, Datenbank einrichten | Startseite ist im Browser | ✔ |
| 2 | Anmeldung, zwei Rollen | Du kannst dich an- und abmelden | ✔ |
| 3 | Stammdaten Zielgruppen und Dauern | Beide erscheinen als Auswahl | ✔ alle fünf Zielgruppen und die Dauern (1, 2, 3, 9 Wochen). Im Browser geprüft (04.11.): beide stehen im Formular zur Auswahl. |
| 4 | Praktikant anlegen, Liste, Detailansicht | Ein Praktikant lässt sich anlegen und wiederfinden | ✔ Anlegen und Bearbeiten der Kopfdaten (F2). |
| 5 | Noten erfassen | Sechzehn Kriterien lassen sich setzen, n.b. eingeschlossen | ✔ 15 von Hand, der Prüfblick rechnet sich und lässt sich überschreiben. |
| 6 | Die drei Schnitte | n.b. verändert den Schnitt nicht | ✔ `EvaluationResult::average()`, sichtbar auf der Bogen-Übersicht und in der Matrix. Der Prüfblick zählt im Schnitt fachlich mit (Schritt 8). |
| 7 | Belegkarte, Tageskarte | Summen und die beiden Kennzahlen stimmen | ✔ Tageskarten anlegen, ändern, löschen. Summen, TE-Anteil und AN je Tag stimmen bei der Beispielzeile mit der Excel überein. Es fehlen noch „Auszählung nicht belastbar unter 4 Beobachtungstagen“ (O20, O21) und die Wochenkarten (Schritt 14). |
| 8 | Eichteil und Prüfblick | Leerer Eichteil lässt Prüfblick leer | ✔ Treffer und Prüfblick in `EvaluationResult`, Eichteil bei allen Zielgruppen mit Noten (O28). |
| 9 | Belastbar?, Schwelle, Vorschlag | Ein Durchlauf je Zielgruppe stimmt mit 10 überein | ✔ gerechnet: Belastbar?, Schwelle und Vorschlag (`reliability()`, `threshold()`, `proposal()`). Bei der Beispielzeile wie in der Excel: ja, erfüllt, weiterverfolgen. Angezeigt auf der Seite Entscheidung als Vorschau, in Matrix und Übersicht nach dem Abschließen (O26). |
| 10 | Empfehlung und Abweichung | „abweichend“ erscheint, wenn es soll | ✔ Die Empfehlung wird mit Begründung gespeichert, der Vorschlag steht auf der Seite Entscheidung darüber. „abweichend“ (`isDeviating()`) erscheint nach dem Abschließen auf der Übersicht und im Kasten des Leiters. Bei der Beispielzeile wie in der Excel keine Abweichung. |
| 11 | Matrixansicht mit Hervorhebung | Alle Praktikanten stehen nebeneinander | ✔ eigene Seite `/matrix` mit Schnitten, Schwelle, Empfehlung und Belastbar? in den Farben der Excel. Schwelle und Belastbar? stehen erst nach dem Abschließen da, vorher ein Strich (O26). Aufgabe(n) nicht in der Matrix, mit dem Betreuer so entschieden (O35). |
| 12 | Policy | Zweiter Testnutzer kommt nicht an fremde Bögen | ✔ im Code und in den Tests. Im Browser geprüft (04.11.): `betreuer2@example.com` bekommt bei einem fremden Bogen „Kein Zugriff“, der Leiter Vertrieb ebenso. |
| 13 | Härtefälle oben durchgehen | Keiner führt zu einer weißen Seite | ✔ alle neun im Browser durchgegangen, keine weiße Seite, kein Serverfehler. Verhalten und Tests je Fall im Konzept (Kapitel 5, Härtefälle). Fall 6 ist seit O28 bewusst anders. |
| 14 | Wochenkarte Praxissemester | W3–W9 mit Reviewbefunden lassen sich führen | ✔ Wochenkarten anlegen, ändern und löschen, beim Praxissemester mit Tickets und Reviewbefunden. Eine Wochenkarte zählt als 5 Beobachtungstage, Summen und TE-Anteil zählen sie mit, beim Praxissemester ist die Auszählung ab 4 Wochenkarten belastbar. Offen ist nur O17 (D und S, W8 oder W9). |
| 15 | Zwei Pest-Tests | Beide laufen grün und prüfen etwas Sinnvolles | ✔ `ForeignEvaluationAccessTest` (fremder Bogen) und `InternPeriodTest` (Zeitraum). Inzwischen 308 Tests. |
| 16 | README | Ein Kollege könnte das Projekt damit aufsetzen | offen |

### Geklärt durch die Unterlagen

Am 26.10. lagen die Praxisaufgabe, die Bewertungsmaske (08), die Belegkarte (09) und die Dokumentation (10) vor. Sie bleiben außerhalb des Repos, weil sie echte Namen enthalten.

- **Schritt 7, Tageskarte:** eine Karte je Beobachtungstag (T1–T10). Daraus ergeben sich die Summen der Belegkarte. Siehe Konzept, Kapitel 5.
- **Schritt 9, „10“:** die Dokumentation `10_Bewertungsmatrix_Dokumentation`, mit Gegenproben.
- **Schritt 13, Härtefälle:** Die Liste steht in der Praxisaufgabe unter „Härten“.
- **Schritt 14, Wochenkarte:** ab Woche 3, beim Praxissemester W3–W9 mit Tickets und Reviewbefunden.
- **Schritt 15, Pest:** Die Aufgabe verlangt mindestens zwei Pest-Tests. Pest ist seit dem 26.10. installiert.

---

## Verlauf

### 21.10.2026: Konzept und Datenmodell

- **Auftrag:** Die Excel `Bewertungsmatrix_Praktika.xlsx` wird durch eine Laravel-Anwendung abgelöst. Die Excel ist Pflichtenheft, nicht Vorbild.
- **Excel ausgewertet:** Blätter Bewertungen, Matrix, Listen und Anleitung. Aus den Formeln und Kommentaren entstanden die Geschäftsregeln (Konzept, Kapitel 5).
- **Entscheidungen zum Datenmodell:**
  - Praktikant und Bewertung sind getrennt. Der Praktikant hat die Kopfdaten, die Bewertung hängt 1:1 an ihm.
  - Belegkarte, Eichteil und Entscheidung sind Spalten der Bewertung, keine eigenen Tabellen. Fachlich, sachlich und persönlich sind der Bereich eines Kriteriums.
  - Die Einzelnoten liegen in einer eigenen Tabelle (Bewertung × Kriterium). Dadurch sind Kriterien Daten und keine Spalten. Kriterien werden deaktiviert, nie gelöscht.
  - Es gibt keine Rollen-Spalte. Betreuer ist, auf wen Praktikanten verweisen. Abteilungsleiter ist, wer eine Abteilung leitet.
  - Sichtbarkeit: Der Betreuer sieht seine Praktikanten, der Abteilungsleiter die ganze Abteilung. HR kommt später.
- **Ergebnis:** Datenmodell in draw.io ([`datenmodell.drawio`](datenmodell.drawio)), Konzept mit offenen Punkten. O2 ist geklärt: Der Abteilungsleiter legt Praktikanten an.
- **Gelernt:** Entity, Attribut, Beziehung, Kardinalität, Krähenfuß-Notation. Der Fremdschlüssel sitzt auf der n-Seite, UNIQUE macht daraus 1:1, abgeleitete Werte werden mit `/` markiert.

### 21.10.2026: Projekt aufsetzen

- Laravel-13-Projekt angelegt. Zuerst war MySQL geplant, dann SQLite: keine Installation, kein Server. Ein Wechsel geht später über die `.env`.
- Migrations für alle sieben Tabellen. `users.department_id` darf leer sein, weil Benutzer und Abteilung gegenseitig aufeinander verweisen (Henne und Ei).
- Laravel Boost installiert (Regeln für die KI-Unterstützung in `CLAUDE.md`).
- Models, Factories und Seeder. Die Beispielzeile aus der Excel ist als Testdatensatz angelegt.
- **Klein anfangen:** zwei Zielgruppen (Azubi-Anwärter, Festanstellung / Dual-Studium), die beide Schwellenregeln abdecken.
- Enums für den Bereich und die Empfehlung. Der Code ist komplett englisch, Deutsch steht nur in `label()` und in der Oberfläche.
- **Login:** E-Mail und Passwort, Abmelden per POST, neue Session nach der Anmeldung, höchstens 5 Versuche pro Minute, eine allgemeine Fehlermeldung.
- **Testdaten:** zwei Abteilungen (Entwicklung, Vertrieb) und vier Praktikanten. Das Passwort ist jeweils `password`.

### 22.10.2026: Namen, Liste, Praktikant anlegen

- Techstack-Tabelle ins Konzept aufgenommen (Kapitel 7).
- `users.active` entfernt, weil die Benutzerverwaltung später von der Plattform kommt.
- **Umbenannt:** Enums heißen nach Model und Attribut (`CriterionArea`, `EvaluationRecommendation`), und `TargetGroup` heißt jetzt `InternshipType`. Grund ist die spätere Integration: Namen sollen eindeutig sein.
- **Dashboard:** zeigt die Praktikanten, die man sehen darf. Die Regel steckt im Scope `Intern::visibleTo($user)`. Ich habe ihn selbst geschrieben; Liste und Policy nutzen ihn beide.
- **F2, Praktikant anlegen:** Policy (`InternPolicy`), Form Request mit Validierung und Formular. Der Betreuer muss zur eigenen Abteilung gehören und darf nicht der Leiter selbst sein (O12).
- Helper `User::isDepartmentHead()`, ein Hinweis aus meinem Code-Review.
- Vor- und Nachname getrennt, `full_name` setzt sie zusammen.
- **Dauer:** von/bis und Dauer konnten sich widersprechen. Die Dauer wird jetzt aus von/bis berechnet, in angefangenen Wochen. Offen bleibt O14.
- **Gelernt:** Scopes mit `#[Scope]`, Policies und `Gate::authorize`, Form Requests. Git: Erst pullen, dann pushen. Einen Merge-Commit in Vim mit `:wq` abschließen.

### 22.10.2026: Bewertung erfassen (F3)

- **Übersichtsseite einer Bewertung:** oben die Kopfdaten, darunter die Abschnitte mit Status und „Bearbeiten“.
- **Je Abschnitt eine Seite zum Bearbeiten:** Eichteil, Belegkarte, Einzelnoten, Entscheidung. Bearbeiten darf nur der Betreuer (`evaluate`).
- Die Bewertung entsteht beim ersten Speichern (`firstOrCreate`).
- **Einzelnoten:** offen, 1–4 oder n.b. „offen“ löscht eine gesetzte Note wieder.
- **Entscheidung:** Der leere Zustand heißt „noch nicht entschieden“, damit er nicht mit der Empfehlung „offen“ verwechselt wird.
- **Belegkarte**, Regeln aus meinen Tests im Browser:
  - TE ist höchstens so groß wie die Beobachtungstage.
  - 0 heißt „nichts gezählt“. Ein leeres Feld wird zu 0.
  - Sobald etwas gezählt ist, braucht es mindestens einen Beobachtungstag.
  - Die Spalten sind NOT NULL mit Standardwert 0.
- **Faustregel:** NULL nur dort, wo „leer“ etwas anderes bedeutet als 0.
- **Stand:** 97 Tests grün.
- **Gelernt:** Eager Loading (`load`, `with`), Collections (`groupBy`, `keyBy`, `reject`), der Spread-Operator `...`, `prepareForValidation()` und `after()` in Form Requests.

### 26.10.2026: Roadmap und offene Punkte

- Die Roadmap aus der Praxisaufgabe übernommen und mit dem Stand abgeglichen (siehe oben).
- Offene Punkte für das Gespräch mit dem Betreuer ausgearbeitet, insbesondere O1.
- Dieses Journal angelegt.
- **Dauern als Stammdaten (Roadmap-Schritt 3):** Die Dauer wird gewählt (1, 2, 3 oder 9 Wochen), „bis“ wird daraus berechnet: von + Dauer − 1 Tag.
- **Praxissemester als dritte Zielgruppe:** Hier wird „bis“ eingetragen und darf nicht vor von + Dauer − 1 Tag liegen. Das Formular blendet das Feld nur dafür ein (ein paar Zeilen JavaScript). Erkannt wird das an `requires_end_date`, nicht am Namen.
- Die Beispielzeile aus der Excel endet jetzt am 27.09. statt am 25.09., weil die neue Regel gilt.
- **Stand:** 109 Tests grün.
- **Unterlagen gelesen** (Aufgabe, 08, 09, 10). Die Belegkarte besteht aus Tageskarten und, ab Woche 3, aus Wochenkarten.
- **Entscheidungen dazu (O15–O20):**
  - TE-Anteil vorläufig über die Tage mit TE.
  - Eine Wochenkarte zählt 5 Beobachtungstage.
  - Bei 3 Wochen gibt es 10 Tageskarten und 1 Wochenkarte.
  - Nur der Betreuer trägt ein.
  - Unter 4 Tagen setzt die Anwendung n.b.
- Korrigiert im Konzept: AN je Tag ist die Orientierung für „Mentoring-Aufwand“, nicht für „Nachfragen“. TE heißt „vor der Fertigmeldung“.
- **Tailwind:**
  - Der `<style>`-Block im Layout ist weg, das Layout lädt jetzt `resources/css/app.css` über `@vite`.
  - Der Grundstil für Überschriften, Links, Formularfelder und Tabellen steht einmal in `app.css` (`@layer base`).
  - Alles Seitenspezifische steht als Tailwind-Klasse im Template.
  - Beim Entwickeln muss `npm run dev` laufen.
- **Pest installiert** (Pest 4.7). `tests/Pest.php` verbindet die Pest-Tests mit unserer TestCase-Klasse. `php artisan test` führt jetzt Pest und die alten PHPUnit-Klassen zusammen aus.
- **Zwei Pest-Tests:**
  - Ein zweiter Betreuer derselben Abteilung kommt an keine Seite eines fremden Bogens.
  - Der Zeitraum: Die Tests zu „bis“ sind aus den PHPUnit-Klassen hierher umgezogen, nicht verdoppelt.
- **Stand:** 117 Tests grün.

### 26.10.2026: Schritt 6, die drei Schnitte

- **Rechenklasse** `App\Services\EvaluationResult` im neuen Ordner `app/Services`. Alle Rechenregeln kommen dorthin. Sie rechnet bei jedem Aufruf aus den Noten und speichert nichts.
- **`average()`:** Mittel der gesetzten Noten je Bereich, 2 Stellen. n.b. zählt nicht mit. Ohne Note bleibt der Schnitt leer (`null`), nicht 0.
- **Bogen-Übersicht:** neuer Kasten „Auswertung“ mit den drei Schnitten.
- **Matrix:** eigene Seite `/matrix`, eine Zeile je Praktikant. Wer was sieht, regelt wie beim Dashboard der Scope `visibleTo`. Das Layout hat dafür eine breite Variante (`wide`).
- **Farben wie in der Excel:**
  - Blade-Komponenten `<x-average>` und `<x-recommendation>`
  - Schnitte ab 3,5 grün, ab 3,0 gelb, darunter rot. Die Grenzen stehen als Konstanten in `EvaluationResult`.
- **Pest-Tests:**
  - vier Noten und ein n.b.
  - Rundung
  - leer ohne Note oder nur mit n.b.
  - die Beispielzeile
  - Sichtbarkeit und Farben der Matrix
- **Unklare Spezifikation** als O27–O29 notiert (Beispielzeile 3,14 gegen 3,17, Prüfblick beim Azubi, `"" >= 3` in der Excel).
- **Stand:** 133 Tests grün.

### 26.10.2026: Formel 2, die Zähler

- Wir gehen die Formeln jetzt einzeln durch: zuerst die Excel-Formel, dann überlegen, wie sie bei uns aussieht, dann bauen.
- **Neue Methoden in `EvaluationResult`:**
  - `notObservedCount()` für n.b. gesamt
  - `gradeOneCount()` für Noten 1 über alle Bereiche
  - `technicalGradeFourCount()` für Noten 4 nur im Fachlichen
  - die gemeinsame Hilfsmethode `countGrade($note, $bereich)`
- **Namen:** „best/worst“ verworfen, weil bei uns die 4 die beste Note ist und im deutschen Schulsystem die 1. Die Namen sagen jetzt, welche Note gezählt wird.
- **Ohne Bewertung** ergeben die Zähler 0, nicht null. Bei einem Zähler heißt 0 „keiner“, bei einem Schnitt wäre 0 eine falsche Note.
- `scores()` holt alle Noten an einer Stelle. Kommt in Schritt 8 der Prüfblick dazu, zählen ihn alle Formeln automatisch mit.
- **Gelernt:** Mein eigener Entwurf hatte einen Syntaxfehler (Methode ohne Rumpf). Danach sind Übersicht und Matrix abgestürzt. Vor dem Push `php -l` oder die Tests laufen lassen.
- **Stand:** 137 Tests grün.

### 26.10.2026: Formel 3, Treffer und Prüfblick (Schritt 8)

- **Neue Spalte** `internship_types.has_calibration`: Nur Festanstellung und Praxissemester haben einen Eichteil. Es ist eine Spalte und keine Prüfung auf den Namen, wegen F8 und der Lehre aus O10.
- **`calibrationHits()`:** Anzahl der gefundenen Fehler. Leer, solange keines der drei Felder ausgefüllt ist. Ist erst ein Teil ausgefüllt, zählt das Ausgefüllte (wie in der Excel). Trägt man später mehr ein, aktualisiert es sich von selbst.
- **`calibrationGrade()`:** Treffer + 1
- **Überschreiben:** Der Betreuer setzt den Prüfblick auf der Seite Einzelnoten. Gespeichert wird das als normale Einzelnote für das Kriterium Prüfblick, „offen“ stellt zurück auf berechnet.
- **`scores()`** legt den berechneten Prüfblick zu den Noten dazu, solange er nicht überschrieben ist. Schnitt und Zähler mussten dafür nicht geändert werden.
- **Ohne Eichteil** in der Zielgruppe zeigt die Bogen-Übersicht „entfällt für diese Zielgruppe“. Die Eichteil-Seite gibt es dann nicht (404).
- **Tests:**
  - Zwei bestehende Tests („Prüfblick kann nicht vergeben werden“) gelten jetzt nur noch ohne Eichteil und sind darauf eingeschränkt.
  - `calibrationAnswers()` steht in `tests/Pest.php`, weil zwei Pest-Dateien sie brauchen.
- **Stand:** 150 Tests grün.

### 27.10.2026: Prüfblick überschreiben, auf der Seite Eichteil

- **Problem aus dem Browser-Test:** Die Prüfblick-Zeile auf der Seite Einzelnoten sah aus wie jede andere Note. Beim Durchklicken aller Noten wurde er so aus Versehen überschrieben. Danach zeigte die Übersicht nur „von Hand überschrieben“ ohne Zahlen.
- **Lösung:**
  - Überschrieben wird jetzt auf der Seite **Eichteil**, über ein eigenes Auswahlfeld „Prüfblick überschreiben“ (nicht überschreiben / 1–4 / n.b.).
  - Ein Auswahlfeld statt eines Textfelds, weil nur diese Werte erlaubt sind.
  - Auf der Seite Einzelnoten erscheint der Prüfblick gar nicht mehr. Die Seite Eichteil heißt jetzt „Eichteil und Prüfblick“.
  - Im Feld steht die berechnete Note, zum Beispiel „3 (berechnet)“. Ein einfach vorausgefülltes Feld ginge nicht: Beim Speichern wäre die 3 sonst „von Hand“ und würde dem Eichteil nicht mehr folgen.
- **Anzeige:** Übersicht und Auswertung zeigen beim Überschreiben beides, zum Beispiel „von Hand: 4 (berechnet: 3)“.
- **Behoben:** Ein überschriebener Prüfblick zählte bei „x von 15 Kriterien bewertet“ mit.
- **Entschieden:** Keine Sperre der Antworten im Eichteil (etwa „gefunden“ nicht mehr zurück). Fehleingaben müssen korrigierbar sein, gesperrt wird mit der Endabnahme (O4). Offen bleibt O30: Zählt ein später gefundener Fehler überhaupt noch?
- **Code:** `saveScore()` im Controller speichert eine Einzelnote für beide Seiten.
- **Tests:** Die zwei Tests, die beim letzten Schritt auf „ohne Eichteil“ eingeschränkt wurden, sind wieder wie vorher. Auf der Seite Einzelnoten lässt sich der Prüfblick nie vergeben.
- **Stand:** 151 Tests grün.

### 27.10.2026: Ablauf der Endabnahme (O26), als Vorschlag

- **Ablauf:** in Arbeit → „Bewertung abschließen“ (Betreuer, Bewertungsvorschlag) → zur Prüfung, für den Betreuer gesperrt → „Freigeben“ (Leiter, Endabnahme) → freigegeben, für alle gesperrt.
- **Buttons statt eines Datumsfelds.** Ein Vertipper beim Datum soll den Bogen nicht sperren.
- **Noch beim Betreuer nachfragen:** Zurückgeben durch den Leiter? Leiter als eigener Betreuer?
- Gebaut wird das erst mit Roadmap-Schritt 10.

### 27.10.2026: Belegkarte mit Tageskarten, Teil 1 (Datenmodell)

- **Entschieden:**
  - Die Karten hängen am **Bogen** (`evaluation_id`), wie die Einzelnoten.
  - Eine Wochenkarte zählt 5 Beobachtungstage, TE heißt dort „an wie vielen Tagen“.
  - Das Datum der Tageskarte ist Pflicht.
  - Das alte Formular mit den 7 Summen und seine Tests fallen in Teil 2 weg.
  - Erst die Tageskarten, die Wochenkarten mit Schritt 14.
- **Neue Tabelle** `daily_cards`: Tag (1–10), Datum, 6 Zählspalten (gleiche Namen wie bisher an der Bewertung), ein Satz. Je Bogen gibt es jeden Tag nur einmal.
- **Testdaten:** Der Beispiel-Praktikant hat 10 Tageskarten, deren Summen genau die Belegkarte der Excel ergeben. Ben hat 6.
- **Übergang:** Bis Teil 2 gibt es die alten 7 Spalten noch, also kurz zwei Wahrheiten. Teil 2 entfernt sie.
- **Stand:** 155 Tests grün.

### 27.10.2026: Belegkarte mit Tageskarten, Teil 2 (Oberfläche)

- **Seite Belegkarte:** Liste der Tageskarten mit „+ Tageskarte“, Bearbeiten und Löschen (mit Rückfrage). Die Übersicht zeigt z. B. „6 von 10 Tageskarten“.
- **Regeln:**
  - Die Nummer vergibt die Anwendung, die kleinste freie. Nach dem Löschen von T3 wird die nächste Karte wieder T3.
  - Das Datum ist Pflicht und liegt im Praktikum. Vorbelegt ist heute, wenn heute im Praktikum liegt.
  - Je Datum höchstens eine Tageskarte, sonst zählte ein Tag doppelt.
  - Höchstens 5 Karten bei einer Woche, sonst 10.
  - Leere Zählfelder zählen als 0.
- **Fremde Karten:** Eine Karte aus der Adresse muss zum Praktikanten gehören, sonst 404 (`scopeBindings()` in den Routen).
- **Entfernt:** das alte Formular mit den 7 Summen, `UpdateObservationsRequest`, die 7 Spalten an `evaluations` und `SaveObservationsTest`.
- **Stand:** 162 Tests grün. Nach dem Pull einmal `php artisan migrate:fresh --seed`.
- **Nachgefragt:**
  - Je Datum eine Tageskarte: bestätigt.
  - Die Nummer folgt der Reihenfolge des Anlegens, nicht dem Datum. Bleibt vorläufig so, neuer offener Punkt O31.

### 27.10.2026: Belegkarte, Teil 3 (Auszählung)

- **Selbst geschrieben**, nach Gerüsten mit Tests als todo: `observationDays()`, `observationSum()`, `selfTestedShare()` und `neededPushPerDay()` in `EvaluationResult`.
- **Regeln:**
  - Beim TE-Anteil zählen die Tage mit TE (O15), bei AN je Tag die Striche.
  - Nur AN je Tag wird gerundet, wie in der Excel.
  - Bei 0 Beobachtungstagen bleiben beide Anteile leer. Die Excel zeigt dort `#DIV/0!`.
- **Stolpersteine:**
  - `COUNT_FIELDS` gehört zur Klasse `DailyCard`, nicht zu einer einzelnen Karte. Eine Karte hat ihre Spalten direkt, z. B. `$card->self_tested_count`.
  - `return;` in einer Methode mit Rückgabetyp ist ein Fehler beim Laden der Datei, nicht erst beim Aufruf. Zum Überspringen in einer Schleife gibt es `continue`.
  - Eigene Methoden ruft man mit `$this->` auf. `$this->dailyCards()` liefert eine Collection, die nur Collection-Methoden kennt (`count()`, `sum()`, `filter()`).
  - Die Beobachtungstage nur über `observationDays()` holen, damit die Wochenkarten später an einer Stelle dazukommen.
- **Anzeige:**
  - Auf der Seite Belegkarte eine Summenzeile unter den Tageskarten und ein Abschnitt Auszählung mit den Hinweisen aus dem Konzept.
  - Die drei Werte stehen auch in der Auswertung der Übersicht (Komponente `x-observation-summary`).
- **Offen:** Auszählung nicht belastbar unter 4 Beobachtungstagen (O20, O21). Das ist nicht dasselbe wie „Belastbar?“ aus Schritt 9, das nach den n.b. je Bereich fragt.
- **Stand:** 175 Tests grün.

### 28.10.2026: Offene Punkte durchgesehen, Vorbereitung Schritt 9

- **Offene Punkte:** O8, O9, O10 und O12 gestrichen, die Nummern bleiben frei. O27 bis O31 überarbeitet: O27 beantwortet, O28 und O29 genauer beschrieben, O30 und O31 offen.
- **Umbenannt:** `internship_types.threshold_applies` heißt jetzt `has_grades` (bekommt Noten). Bei Schülerpraktikum und Orientierung gibt es keine Noten, deshalb entfallen dort Schwelle **und** Belastbar?. Der alte Name passte nur zur Schwelle. Die Factory-State heißt jetzt `withoutGrades()`.
- **Belastbar?** selbst geschrieben (`reliability()`, Ergebnis als Enum `EvaluationReliability`). Reihenfolge: entfällt, dann leer, dann der schlechteste Bereich gegen die Grenze der Zielgruppe. Abweichung von der Excel: Lauter n.b. ergeben „nicht belastbar“, die Excel bliebe leer.
- **Noch einmal umbenannt:** `has_grades` heißt jetzt `is_graded` (wird benotet). „has grades“ ließ sich als „hat schon Noten“ lesen, also als Zustand des Bogens. Gemeint ist eine Eigenschaft der Zielgruppe.
- **Stand:** 185 Tests grün. Nach dem Pull einmal `php artisan migrate:fresh --seed`.

### 29.10.2026: Schwellenregel an der Zielgruppe

- **Projektlog für den Praktikumsbericht** zusammengestellt (aus Journal und Git-Historie, nicht im Repo). Er wird Montag bis Donnerstag nach 16 Uhr fortgeschrieben.
- **Entschieden, Anzeige von Belastbar?:** steht in der Matrix, zeigt aber einen Strich, bis der Betreuer die Bewertung abgeschlossen hat (O26). Gebaut wird das zusammen mit O26.
- **Neue Spalte** `internship_types.threshold_rule` mit dem Enum `InternshipTypeThresholdRule`:
  - `Apprentice` (Azubi-Regel): Azubi-Anwärter
  - `Employment` (Festanstellungs-Regel): Festanstellung / Dual-Studium und Praxissemester
  - leer bei Zielgruppen ohne Noten
- **Warum an der Zielgruppe:** Der Code prüft nie den Namen. In der Excel fällt eine neue Zielgruppe sonst in den Festanstellungs-Zweig (10, S. 6). Die Grenzwerte (3, 3,5, 2,5) werden Konstanten in `EvaluationResult`.
- **Schwelle selbst geschrieben:** `threshold()` mit den Regeln `meetsApprenticeRule()` und `meetsEmploymentRule()`, Ergebnis als Enum `EvaluationThreshold`. Reihenfolge: keine Regel → entfällt, kein Schnitt fachlich → leer, dann die Regel der Zielgruppe per `match`. Ohne Schnitt persönlich ist die Festanstellungs-Regel nicht erfüllt, ausdrücklich geprüft (O29). Die Grenzwerte stehen als Konstanten in `EvaluationResult`.
- **Stolpersteine:**
  - `!` greift nur auf den Wert direkt dahinter: `! $a >= 3` heißt `(! $a) >= 3`. Entweder Klammern `! ($a >= 3)` oder den Vergleich umdrehen `$a < 3`.
  - Vor `return false` steht im `if` die Verletzung. `!== 0` ist schon die Verletzung, ein `!` davor dreht sie wieder um.
  - „kein Schnitt fachlich“ ist nicht dasselbe wie „keine Noten“ (`scores()->isEmpty()`).
- **Vorschlag selbst geschrieben** (`proposal()`, mit dem vorhandenen Enum `EvaluationRecommendation`): Schwelle erfüllt → weiterverfolgen, nicht erfüllt → ab fachlich 2,5 offen, sonst nicht weiterverfolgen, Schwelle leer oder entfällt → kein Vorschlag. Die 2,5 ist eine Konstante.
- **`EvaluationResult` gegliedert:** Abschnitte in der Reihenfolge, in der die Werte aufeinander aufbauen (Belegkarte, Eichteil und Prüfblick, Schnitte und Zähler, Belastbar?/Schwelle/Vorschlag, gemeinsame Grundlage). Je Abschnitt erst die öffentlichen Methoden, darunter ihre Hilfsmethoden. Nur verschoben, keine Zeile Logik geändert, die Tests waren vorher und nachher grün.
- **Seite Entscheidung umgebaut:** oben „Was das System ausrechnet“ (Auswertung, Belastbar?, Schwelle mit Regel, Vorschlag), mit dem Hinweis „vorläufig“, solange Kriterien offen sind. Darunter die Empfehlung. Die Begründung ist Pflicht, sobald eine Empfehlung gewählt ist (O5). Der Auswertungs-Kasten ist jetzt eine Komponente (`x-evaluation-summary`), die auch die Übersicht nutzt. Belastbar? und Schwelle haben eigene Anzeigen in den Farben der Excel.
- **O26 entschieden** (ohne Zurückgeben, vorerst): Bewertung abschließen (Betreuer) → zur Prüfung → Freigeben (Leiter) → freigegeben. Empfehlung und Begründung sind zum Abschließen Pflicht, offene Kriterien und „nicht belastbar“ ergeben eine Warnung. „offen“ wird auf der Seite Entscheidung erklärt, was es in der Praxis heißt, ist O32.
- **Schritt A1, Stand und Sperre:** `evaluations.status` (Enum `EvaluationStatus`) und `submitted_at`. Die Policy `evaluate` erlaubt das Bearbeiten nur, solange die Bewertung in Arbeit ist. Danach sind alle Seiten zum Bearbeiten gesperrt, mit der Meldung „Diese Bewertung ist abgeschlossen …“. Die Übersicht zeigt den Stand. Der Beispiel-Praktikant ist wie in der Excel freigegeben.
- **Schritt A2, Warnungen vor dem Abschließen:** `submissionWarnings()` als Gerüst mit 5 Tests, selbst geschrieben. Die Methode liefert eine Liste von Texten: erst „Noch 3 von 15 Kriterien offen.“, dann je Bereich mit zu vielen n.b. „Nicht belastbar: 3 n.b. im Bereich Persönlich, erlaubt sind 2.“ Wie viele Kriterien offen sind, zählt der Controller (`openCriteriaCount()`), weil nur er die Liste der Kriterien kennt. Die Methode entscheidet nur.
- **Schritt A3, Abschließen:** Route `PUT …/evaluation/submit` und `SubmitEvaluationRequest` (Empfehlung und Begründung Pflicht, dieselbe Policy, also kein zweites Abschließen). Auf der Seite Entscheidung steht „Bewertung abschließen“ neben „Speichern“. Gibt es Warnungen, zeigt die Seite oben „Wirklich abschließen?“ mit „Trotzdem abschließen“. Die Bestätigung prüft der Server, nicht nur ein Dialog im Browser. Die Methode `submit()` selbst geschrieben (Gerüst mit 3 Tests). Mit einer Probelösung im Browser durchgeklickt: Fehler ohne Begründung, Warnung, Trotzdem abschließen, „zur Prüfung seit …“, danach gesperrt.
- **Stolpersteine:**
  - `EvaluationResult::submissionWarnings()` ruft an der Klasse auf. Die Warnungen brauchen aber die Noten eines Praktikanten, also das Objekt: `$intern->evaluationResult()->submissionWarnings(…)`.
  - Ein PHP-Array hat keine Methoden. Leer prüft man mit `=== []`, `->isEmpty()` gibt es nur bei Collections.
  - Den größten n.b.-Wert suchen beantwortet „belastbar?“. Für die Warnung braucht es jeden Bereich über der Grenze, mit Name und Grenze, sonst weiß der Betreuer nicht, wo er nachbessern soll.
  - Ein Zeilenumbruch innerhalb eines Strings landet im Text.
  - Ohne `confirmed` in der Bedingung kommt man aus der Warnung nie heraus: „Trotzdem abschließen“ landet wieder bei der Warnung.
- **Stand:** 225 Tests grün, 14 als todo (6 Abweichung, 5 Warnungen, 3 Abschließen). Nach dem Pull einmal `php artisan migrate:fresh --seed`.

### 02.11.2026: Abschließen, die eigenen Methoden geprüft

- **Gepusht:** `submissionWarnings()` und `submit()`. Alle 5 Tests der Warnungen laufen, dazu „bei Warnungen nicht abschließen“.
- **`submit()` korrigiert:** Die Bedingung fragt jetzt auch, ob der Betreuer bestätigt hat (`$request->boolean('confirmed')`). Vorher landete „Trotzdem abschließen“ wieder bei der Warnung. Die Meldung am Ende stand über zwei Zeilen, der Umbruch war Teil des Texts. Jetzt steht sie in einer Zeile. Alle 6 Tests zum Abschließen laufen. Im Browser durchgeklickt: Fehler ohne Begründung, Warnung mit erhaltener Eingabe, Trotzdem abschließen, „zur Prüfung seit 02.11.2026“, danach gesperrt.
- **Schritt A (Abschließen durch den Betreuer) ist damit fertig.**
- **Feld „Endabnahme am“ von der Seite Entscheidung genommen** (Schritt B, erster Teil). Das Datum setzt die Anwendung beim Freigeben. Request und Tests folgen mit Schritt B.
- **Pint** hat zwei unbenutzte Importe im Controller entfernt. Einer davon war eine Testklasse (`Tests\Feature\EvaluationPagesTest`), die die Entwicklungsumgebung von selbst eingefügt hatte. Anwendungscode importiert nie Testklassen. Sie gehören nur zur Entwicklung (`autoload-dev` in `composer.json`).
- **Beispieldaten in die laufende Woche:** Die festen Daten im Seeder waren abgelaufen. Seit dem 02.11. ließ sich bei keinem Praktikanten mehr eine Tageskarte für heute anlegen, weil das Datum im Praktikum liegen muss. Jetzt beginnen Anna und Clara am Montag der laufenden Woche, Ben eine Woche früher (6 Tageskarten, die letzte am Montag). Die Beispielzeile behält die Daten der Excel, weil die Tests sie mit der Excel vergleichen.
- **Schritt B, Freigeben durch den Leiter:** Auf der Übersicht sieht der Leiter, solange die Bewertung zur Prüfung liegt, den Kasten „Endabnahme“ mit Empfehlung, Begründung und „Freigeben“. Die Anwendung setzt Status „freigegeben“ und `final_review_date`. Das Feld „Endabnahme am“ ist aus dem Request genommen, der Betreuer kann das Datum nicht mehr setzen. Drei Tests zur alten Regel sind dafür entfallen, ein neuer prüft, dass das Datum ignoriert wird.
- **Selbst geschrieben:** `InternPolicy::approve()` (Leiter der Abteilung des Betreuers und Bewertung zur Prüfung) und `EvaluationController::approve()`. Die Policy wird zweimal gefragt: in der View, ob der Button erscheint, und im Controller, ob die Anfrage erlaubt ist. Nur der Controller schützt wirklich.
- **Schritt B ist damit fertig.**
- **Stolpersteine:**
  - `mentor_id` ist eine Zahl, `mentor` das Objekt. An einer Zahl gibt es kein `->department_id`.
  - Dieselbe Abteilung reicht nicht, der Benutzer muss sie leiten. Sonst dürfte jeder Betreuer der Abteilung freigeben.
  - `ledDepartment` ist bei Nicht-Leitern `null`. Mit `?->` allein gilt dann `null !== null` als gleich, deshalb zuerst `isDepartmentHead()` prüfen.
  - `$intern->evaluation?->status`: Ohne Bewertung wäre `evaluation` `null`, und die Übersicht stürzte ab.
  - `=` statt `=>` im Array ergibt „Expression is not writable“: Man kann nichts in einen festen Text schreiben.
  - Der Editor fügt manchmal von selbst Importe ein (`InternPolicy`, eine Testklasse). Pint entfernt unbenutzte.
- **Kommentare in den Controllern aufgeräumt:** Der PHPDoc sagt, wozu eine Methode da ist und was man dem Code nicht ansieht (wo die Regel steht, was danach passiert). Die Schrittlisten aus den Gerüsten sind raus, weil sie nur den Code wiederholten. Neu ist der Hinweis, wo die Berechtigung geprüft wird (Gate oder Request).
- **Abweichung** (`isDeviating()`, Roadmap 10): Gibt es Vorschlag und Empfehlung und sind sie verschieden, ist die Bewertung abweichend. Fehlt eines von beiden, ist sie es nicht, wie in der Excel (dort leer). Diesmal nicht selbst geschrieben, sondern auf Wunsch eingefügt. Die 6 Tests dazu laufen.
- **Leiter als Betreuer (O11):** Beim Anlegen eines Praktikanten steht jetzt auch der Leiter selbst zur Auswahl. Ausgeschlossen war er wegen O12, das am 28.10. gestrichen wurde. Die zwei Tests zur alten Regel prüfen jetzt das Gegenteil.
- **Schritt C, Anzeige nach dem Abschließen:**
  - `EvaluationResult::isFinal()` selbst geschrieben: endgültig, sobald die Bewertung zur Prüfung liegt oder freigegeben ist. Matrix, Übersicht und der Kasten des Leiters fragen nur diese eine Methode.
  - Matrix selbst erweitert: Schwelle und Belastbar? in der Reihenfolge der Excel, vor dem Abschließen ein Strich. Die Spalte Aufgabe(n) ist vorläufig raus, weil der Freitext die Tabelle sprengt. Die Aufgabe nennt sie aber ausdrücklich, deshalb O35 für das nächste Gespräch.
  - Übersicht: Nach dem Abschließen zeigt sie Belastbar?, Schwelle, Vorschlag, Empfehlung und „abweichend“ (neue Komponente `x-deviation`). Der Kasten des Leiters zeigt den Vorschlag neben der Empfehlung.
  - Im Browser durchgespielt: in Arbeit Striche, nach dem Abschließen „erfüllt“ und „ja“, nach der Freigabe weiterhin.
- **Schritt C ist damit fertig, und mit ihm O26.** Alle 29 Formeln der Excel sind umgesetzt, die Roadmap-Schritte 9, 10 und 11 stehen auf ✔.
- **Stolpersteine:**
  - Kopf und Zeile einer Tabelle müssen dieselbe Reihenfolge haben. Steht eine Zelle an der falschen Stelle, rutscht der Rest der Zeile unter die falschen Überschriften, ohne Fehlermeldung. Der neue Test der Matrix prüft die Reihenfolge.
  - Schwelle und Belastbar? stehen nicht in der Datenbank, sie werden gerechnet: `$result->threshold()`, nicht `$intern->evaluation->threshold`.
  - Für Enums mit `null` die Komponenten nehmen (`x-threshold`, `x-reliability`). Ein direktes `->label` stürzt bei `null` ab, und `label()` ist eine Methode.
- **PHPDoc in `EvaluationResult` aufgeräumt:** Die Schrittlisten („Die Prüfungen in dieser Reihenfolge: 1. 2. 3.“) und die Zuordnungen Formel → Methode sind raus, weil sie nur den Code wiederholten. Es bleibt je Wert die Regel in Sätzen, die Excel-Formel zum Vergleichen und jede bewusste Abweichung von der Excel.
- **Dabei zwei falsch zitierte Formeln gefunden:** Bei der Schwelle fehlte „Orientierung“, beim Vorschlag standen die Spaltenbuchstaben aus Dokument 10 (`$AS4`, `$AL4`), die gegenüber der Excel um eine Spalte verschoben sind. Richtig ist `$AT4` und `$AM4`. Jetzt sind alle Formeln aus der Excel selbst übernommen (Blatt Bewertungen, Zeile 4). Der Code war richtig, nur die Kommentare nicht.
- **Grenzfälle durch die Validierung:** alle Formulare mit Grenzfällen beschossen (Daten, Arrays statt Text, ungültige Noten, fremde Schlüssel, falsche Methoden, unbekannte IDs). Gefunden:
  - Ein Start im Jahr 9999 ging durch. Das berechnete Ende im Jahr 10000 ließ sich nicht mehr lesen, und Dashboard, Matrix und Übersicht gaben für die ganze Abteilung 500.
  - „20026-11-02“ wurde still als 02.11.2006 gespeichert.
  - Zielgruppen ohne Noten nehmen trotzdem Noten an und zeigen Schnitte. Laut Aufgabe bleiben die leer. Noch offen.
  - Gehalten haben: Arrays statt Text, Noten außerhalb 1–4 und n.b., der Prüfblick über die Einzelnoten, fremde und unbekannte IDs, Freigeben per GET.
- **Zeitraum begrenzt, selbst geschrieben:** „von“ mit `date_format:Y-m-d`, ab 01.01.2000 und höchstens ein Jahr ab heute. Beim Praxissemester „bis“ höchstens sechs Monate nach „von“, im `after()`-Hook. Beides vorläufig (O36). Meldungen, PHPDoc und Tests dazu von mir.
- **Stolpersteine:**
  - `+1 year` in einer Regel zählt ab heute, nicht ab dem Start. Mit einem anderen Feld rechnen geht nur im `after()`-Hook.
  - Regeln am Ende schützen nur das Praxissemester. Gegen den Absturz hilft nur die Grenze am Start, denn bei allen anderen Zielgruppen wird das Ende berechnet.
  - `return` im `after()`-Hook heißt „nichts zu beanstanden“. Ein Fehler braucht `$validator->errors()->add()`.
  - `addMonths()` läuft am Monatsende über (31.08. + 6 Monate = 03.03.), `addMonthsNoOverflow()` nicht.
- **Zielgruppen ohne Noten, angefangen:** Selbst geschrieben sind die Zeile Einzelnoten auf der Übersicht („entfällt für diese Zielgruppe“, ohne Link) und die Absicherung in `scores()`: Bei `! is_graded` eine leere Liste, so bleiben alle Schnitte leer und alle Zähler 0, auch wenn noch Noten gespeichert sind (Härtefall: Zielgruppe nachträglich geändert). Tests dazu von mir, noch als todo.
- **Noch offen, für morgen zuerst:** In `editScores()` und `updateScores()` steht `ensureCalibrationApplies()` statt einer eigenen Prüfung auf `is_graded`. Dadurch bekommt der Azubi-Anwärter (Noten ja, Eichteil nein) auf der Seite Einzelnoten zurzeit eine 404. Kein vorhandener Test hat das bemerkt. Ein neuer Test prüft jetzt „Noten ja, Eichteil nein“ (noch todo).
- **Belastbar? „ja“ ohne Farbe ist gewollt:** Die Excel färbt in der Spalte Belastbar? nur „nicht belastbar“ (bedingte Formatierung, nachgesehen), die Aufgabe sagt „nicht belastbar fällt ins Auge“.
- **Stolpersteine:**
  - `is_graded()` mit Klammern sucht eine Methode, die es nicht gibt. Spalten und Beziehungen ohne Klammern, Methoden mit.
  - `internShipType` mit großem S funktioniert nur zufällig, weil PHP bei Methodennamen Groß- und Kleinschreibung nicht unterscheidet. Laravel lädt die Zielgruppe dann aber ein zweites Mal.
  - `ensureCalibrationApplies()` prüft den Eichteil (`has_calibration`), nicht die Noten (`is_graded`). Die beiden fallen nur beim Schülerpraktikum zusammen.
- **Stand:** 272 Tests, 267 grün, 5 als todo (Zielgruppen ohne Noten).

### 03.11.2026: Zielgruppen ohne Noten, Kopfdaten bearbeiten (F2), O37

- **Zielgruppen ohne Noten fertig:** Die Seite Einzelnoten prüft jetzt mit `ensureGradingApplies()` (selbst geschrieben) auf `is_graded`, die Seite Eichteil weiter mit `ensureCalibrationApplies()` auf `has_calibration`. Jede Seite hat genau die Prüfung, die zu ihr passt. Beim Schülerpraktikum gibt es keine Einzelnoten (404), die Übersicht zeigt „entfällt“, und die Schnitte bleiben leer, auch wenn noch Noten gespeichert sind. Der Azubi-Anwärter (Noten ja, Eichteil nein) hat seine Einzelnoten wieder.
- **Stolperstein:** Zwei Prüfungen hintereinander heißen „und“. Mit Eichteil- und Noten-Prüfung auf der Seite Einzelnoten kam bei drei von vier Zielgruppen zufällig das Richtige heraus, nur beim Azubi-Anwärter nicht. Den Fall deckt jetzt ein eigener Test ab.
- **Tageskarten in der Zukunft** als offener Punkt O37 für den Betreuer: Zurzeit geht jeder Tag im Praktikum, auch morgen. Vorschlag: nur bis heute, nachtragen bleibt möglich. Je Tag gibt es schon jetzt höchstens eine Karte.
- **O36 war doppelt vergeben** (zwei Zeilen zur selben Frage). Zusammengelegt.
- **Kopfdaten bearbeiten (F2):** Der Leiter ändert Name, Zielgruppe, Zeitraum, Betreuer, Aufgaben und Werkzeug, solange die Bewertung in Arbeit ist (O7). Anlegen und Bearbeiten nutzen dasselbe Formular. Es gelten dieselben Regeln wie beim Anlegen, dazu:
  - Liegen vorhandene Tageskarten außerhalb des neuen Zeitraums, oder gibt es mehr, als die neue Dauer erlaubt, wird nicht gespeichert. Die Meldung nennt die Karten. Ändern kann sie nur der Betreuer. Automatisch löschen würde seine Beobachtungen still entfernen.
  - Die Zielgruppe darf sich ändern, auch wenn schon Noten gesetzt sind. Hat sie keine Noten, sagt die Meldung, dass sie nicht mehr zählen. Gelöscht werden sie nicht.
- **Selbst geschrieben:** `InternPolicy::update()` und `InternController::update()`. Von mir: Formular, `UpdateInternRequest` mit der Prüfung der Tageskarten, Link, Tests. Die zweite Bedingung der Policy (`isLocked()`) und ein Wort in der Meldung habe ich eingesetzt.
- **Stolpersteine:**
  - Beim Bearbeiten ist das alte „bis“ schon da. `??=` wie beim Anlegen rechnet dann nichts neu aus.
  - `fill()`, dann `load()`, dann rechnen, dann `save()`: so wird nur einmal gespeichert, und es wird mit der neuen Zielgruppe und Dauer gerechnet.
  - Die Bewertung hängt am Praktikanten (`$intern->evaluation`), nicht am Benutzer.
  - `! $x !== Wert` dreht erst `$x` um und vergleicht dann einen Wahrheitswert mit dem Enum. Das ist immer „ungleich“.
  - `internshipType` ohne Klammern ist die Zielgruppe selbst, `scores()` mit Klammern die Abfrage. `exists()` fragt nur, ob es Noten gibt, statt alle zu laden.
- **Ein alter Test war zu streng:** Er verlangte, dass der Leiter auf der Übersicht nirgends „Bearbeiten“ sieht. Jetzt prüft er, dass die Links zu den Abschnitten der Bewertung fehlen (O3). Den Link zu den Kopfdaten darf er sehen.
- **Stand:** 291 Tests grün.

### 04.11.2026: Gespräch mit dem Betreuer, Härtefälle, alle fünf Zielgruppen

- **Offene Punkte für das Gespräch mit dem Betreuer durchgegangen** und dafür in den Unterlagen nachgelesen:
  - O17: D und S stehen nur als Spaltenköpfe der Reviewbefunde auf der Wochenkarte (09), erklärt sind nur F, T, A und W. Die Erklärung stünde in Dokument 26, das fehlt.
  - O20 ist entschieden, aber noch nicht gebaut. Welche Noten n.b. werden, hängt an O21.
  - PS2 (Bestandsprojekt aufsetzen, Woche 3) und das Gate nach Woche 2 betreffen nur das Praxissemester. Die Anwendung führt dort bisher nur die Endfassung (O1, Kür).
  - O28: Vorschlag für das Gespräch: Auch der Azubi-Anwärter bekommt den Eichteil. Dann haben alle Zielgruppen mit Noten einen Prüfblick, und die Beispielzeile käme wie in der Excel auf 3,14 (O27).
  - O29: Die Anwendung zeigt ohne Schnitt persönlich „nicht erfüllt“, die Excel wegen `"" >= 3` „erfüllt“.
  - Schülerpraktikum und Orientierung: kein n.b.-Limit, weil es keine Noten gibt. Kurzbogen und „keine Empfehlung“ bildet die Anwendung noch nicht ab.
- **O31 entschieden:** Die Nummer der Tageskarte bleibt die Reihenfolge des Anlegens.
- **O37 entschieden und umgesetzt:** Tageskarten für heute und frühere Tage im Praktikum (nachtragen erlaubt), nicht für die Zukunft. Regel `before:tomorrow` statt eines zweiten `before_or_equal`, damit die Meldung nicht mit der zum Ende des Praktikums zusammenfällt. Im Formular endet die Auswahl beim Datum mit heute.
- **O15 entschieden, auf Wunsch des Betreuers:** **Jedes** Kürzel wird je Tag nur angekreuzt, nicht gezählt. Auf der Tageskarte sind alle sechs Kürzel jetzt Häkchen, in der Liste steht ✔ oder –. Die Summe eines Kürzels ist die Zahl der Tage, an denen es vorkam. TE-Anteil und AN je Tag teilen die Tage mit TE bzw. AN durch die Beobachtungstage, höchstens 100 % bzw. 1,00. So stimmen die Formeln der Excel und die Regel der Maske („TE über der Hälfte der Tage → 4“) überein. Das weicht bewusst von der Belegkarte ab, die Mehrfachnennung erlaubt (09). Ein eigenes n.b. braucht es nicht: nicht angekreuzt heißt nein, wie auf der Belegkarte („Nichts gesehen heißt: kein Kreuz“).
- **Umsetzung:** Die Spalten bleiben (`*_count`), sie enthalten nur noch 0 oder 1. Die Prüfung ist `in:0,1`, ein nicht angekreuztes Häkchen wird nicht mitgeschickt und zählt als 0. Die Beispielzeile aus der Excel ändert sich nicht, weil dort an keinem Tag ein Kürzel mehrfach vorkam. Bei Ben im Seeder stand einmal AN 2, jetzt 1.
- **O31 geändert:** Die Nummer der Tageskarte folgt jetzt dem Datum und wird nicht mehr gespeichert. Sie ist der Platz der Karte in der Liste nach Datum: in der Liste die Zeilennummer, in Meldungen `DailyCard::dayNumber()`, die zählt, wie viele Karten bis zu diesem Datum da sind. Wird ein Tag nachgetragen oder eine Karte gelöscht, verschieben sich die späteren Nummern. Rechnen statt speichern, wie bei allem anderen.
- **Umsetzung:** Die Spalte `day_number` ist weg, eindeutig ist jetzt (Bogen, Datum) statt (Bogen, Nummer). `nextFreeDayNumber()` ist entfallen, die Tageskarten sind nach Datum sortiert. Eine neue Karte heißt im Formular „Neue Tageskarte“, ihre Nummer steht erst mit dem Datum fest. Datenmodell (draw.io) neu erzeugt. Nach dem Pull `php artisan migrate:fresh --seed`.
- **O28 und O27 entschieden (Betreuer, Hinweis auf 08 und 10):** Eichteil und Prüfblick gibt es bei allen Zielgruppen mit Noten, also jetzt auch beim Azubi-Anwärter. Schülerpraktikum und Orientierung haben keinen. Das weicht bewusst vom Härtefall der Aufgabe („Azubi-Anwärter, der Eichteil entfällt“) und von 08 (S. 1) ab. Die Beispielzeile kommt damit wie in der Excel auf fachlich 3,14 statt 3,17.
- **Umsetzung:** Nur die Daten haben sich geändert: Im Seeder hat der Azubi-Anwärter `has_calibration` = ja. Der Code fragt weiter nur `has_calibration`, nie den Namen. Die Tests zur Beispielzeile erwarten jetzt 3,14, die Regel „ohne Eichteil kein Prüfblick“ prüfen sie weiter mit einer Test-Zielgruppe (`withoutCalibration()`). Nach dem Pull `php artisan migrate:fresh --seed`.
- **O32 entschieden:** „offen“ heißt noch nicht entschieden. Bisher gab es im Formular „noch nicht entschieden“ und „offen“ nebeneinander, also zwei Werte für dasselbe. Jetzt ist „offen“ der leere Wert der Auswahl, gespeichert wird `null`. `open` nimmt weder Speichern noch Abschließen an, auch die Spalte in der Datenbank kennt es nicht mehr. Zum Abschließen braucht es weiterverfolgen oder nicht weiterverfolgen. Als Vorschlag gibt es „offen“ weiter, für den Grenzfall. Folgt der Betreuer dort einer Seite, ist das wie in der Aufgabe „abweichend“, das sieht der Leiter bei der Endabnahme.
- **Umsetzung:** `EvaluationRecommendation::decisions()` liefert, was der Betreuer wählen kann. Das Formular und beide Requests (`only(...)`) nutzen es. Nach dem Pull `php artisan migrate:fresh --seed`.
- **Härtefall 8 (Roadmap 13), Zielgruppe nachträglich geändert:** Neuer Test für den Wechsel von einer Zielgruppe mit Festanstellungs-Regel zu einer mit Azubi-Regel. Überall 3 ist vorher „nicht erfüllt“ mit Vorschlag offen, nachher „erfüllt“ mit weiterverfolgen. Gerechnet wird also gleich mit der neuen Zielgruppe, die Noten bleiben. Im Browser prüfe ich es noch selbst.
- **Härtefall 8 im Browser geprüft:** Nach jedem Wechsel der Zielgruppe rechnet die Seite Entscheidung sofort mit der neuen Schwellenregel, die Noten bleiben. Nach dem Abschließen fehlt dem Leiter der Link „Bearbeiten“, `/edit` direkt ergibt 403. Dabei aufgefallen: Die 403-Seite war Laravels englische Standardseite, fast weiß und ohne Weg zurück.
- **Eigene Fehlerseiten** (`resources/views/errors/403.blade.php`, `404.blade.php`), selbst geschrieben: im Layout der App, auf Deutsch, mit Link zur Übersicht. Die 403-Seite zeigt den Grund aus der Policy, wenn es einen gibt (z. B. „abgeschlossen“), sonst einen allgemeinen Text mit den üblichen Gründen. Die 404-Seite zeigt nie die technische Meldung („No query results for model …“). Die Zeile für den Grund hatte ich vergessen, das Werkzeug hat sie ergänzt. Ohne sie fehlte die Meldung „abgeschlossen“ und 10 Tests in `EvaluationLockTest` wurden rot. Tests dazu in `ErrorPagesTest`.
- **Härtefälle 1 bis 9 im Browser durchgegangen (Roadmap 13 ✔):** mit frischen Daten und allen fünf Testnutzern. Kein Fall führt zu einer weißen Seite oder einem Serverfehler. Durchgespielt hat sie das Werkzeug mit einem Browser-Skript. Für Fall 5 hat es in seiner Testkopie ein Schülerpraktikum angelegt, im Seeder gab es da noch keins. Die Tabelle steht jetzt im Konzept (Kapitel 5, Härtefälle). Dabei aufgefallen:
  - Seit O28 zählt der Prüfblick auch beim Azubi-Anwärter. Ben mit sechsmal 3 und Prüfblick 2 kommt auf fachlich 2,86 und erfüllt die Azubi-Regel nicht mehr. Vor O28 wären es 3,00 gewesen.
  - Ein Schülerpraktikum ließ sich mit „weiterverfolgen“ abschließen. Laut 08 und 10 gibt es dort aber keine Empfehlung, sondern einen Kurzbogen. Neuer offener Punkt O39.
- **Schülerpraktikum und Orientierung angelegt** (Seeder selbst geschrieben): Die Aufgabe nennt alle fünf Zielgruppen, Härtefall 5 ist Pflicht, und die Abnahme prüft die Schwelle auch beim Schülerpraktikum. Unter Nicht-Ziele stand das bisher als „kommt später“, das ist gestrichen. Beide haben dieselben Werte: keine Noten, keine Schwellenregel (`null`), kein Eichteil, `max_not_observed_per_area` 0. Eine eigene Schwellenregel braucht es nicht, `null` heißt schon „keine Regel“, und `threshold()` gibt dann „entfällt“ zurück. Am Code hat sich nichts geändert, nur an den Daten. `DataModelTest` erwartet jetzt fünf Zielgruppen.
- **O39 entschieden und umgesetzt, nach den Unterlagen:** Bei Zielgruppen ohne Noten gibt es keine Empfehlung (08, S. 6 f.; 10, Nachtrag 28.09.). Die Seite Entscheidung zeigt dann statt der Auswahl „Empfehlung: entfällt für diese Zielgruppe“. Statt der Begründung trage ich die Beobachtung ein, drei Sätze wie im Kurzbogen (Interesse, Auffassungsvermögen, Auffälligkeiten), gespeichert im selben Feld `justification`. Beim Abschließen ist eine Empfehlung ohne Noten verboten (`prohibited`), die Beobachtung ist Pflicht. Selbst geschrieben: die beiden `@if` auf der Seite Entscheidung und `SubmitEvaluationRequest` mit `isGraded()`.
- **Stolperstein:** Einen gekürzten Ausschnitt mit Platzhaltern („… wie bei dir …“) habe ich wörtlich übernommen. Die Seite verlor Layout, Auswahl und Buttons und ergab einen Serverfehler, 3 Tests wurden rot. Das Werkzeug hat sie wieder zusammengesetzt.
- **Den Rest hat auf meinen Wunsch das Werkzeug gemacht:** `UpdateDecisionRequest` fertig (dort rief ich `isGraded()` auf, ohne die Methode anzulegen, Speichern hätte einen Serverfehler gegeben), die PHPDocs der beiden Requests, und auf der Übersicht zeigen der Kasten Endabnahme und die Auswertung ohne Noten weder Vorschlag noch Empfehlung, sondern die Beobachtung. Ein Test dazu ist neu.
- **Matrix und Übersicht ohne Noten** (vom Werkzeug): In der Matrix steht bei der Empfehlung „entfällt“, grau wie bei der Schwelle. Die Zeile Entscheidung auf der Übersicht sagt „noch keine Beobachtung“ oder „Beobachtung eingetragen“ statt immer „noch nicht entschieden“.
- **Stand:** 308 Tests grün.

### 05.11.2026: Auszählung nicht belastbar, Wochenkarte, alle Funktionen fertig

- **O35 entschieden (Betreuer):** Aufgabe(n) kommt nicht in die Matrix, sie steht in den Kopfdaten auf der Übersicht des Praktikanten. Das weicht bewusst von der Aufgabe ab (Abschnitt 6). Der lange Freitext würde die Vergleichstabelle unübersichtlich machen.
- **In den Unterlagen nachgesehen, für die nächsten Schritte:**
  - „Auszählung nicht belastbar“: Aufgabe S. 2 („Unter vier Beobachtungstagen ist die Auszählung nicht belastbar.“), genauer in 09 S. 2: die Tabelle, welches Kürzel in welche Note geht, und darunter „in der Maske dann n.b. eintragen und im Freitext begründen“. Das hilft bei O21.
  - „Keine Empfehlung“ steht wörtlich nur in 10 S. 8 (Nachtrag Orientierung, „genau wie das Schülerpraktikum: Kurzbogen, keine Noten, keine Empfehlung“). In 08 hat der Kurzbogen (S. 6 f.) einfach kein Feld für eine Empfehlung.
- **O21 entschieden, nach 09 S. 2:** Ist die Auszählung nicht belastbar, zählen die Noten aus der Tabelle in 09 als n.b.: Nachfragen, Testverhalten, Mentoring-Aufwand, Selbstständigkeit, Interaktion im Team, Eigeninitiative. Code-Verständnis nicht, SF stützt es dort nur.
- **„Auszählung nicht belastbar“ (O20) angefangen.** Unter 4 Beobachtungstagen zählt jede eingetragene Note dieser sechs Kriterien als n.b. Gerechnet, nicht gespeichert, wie der berechnete Prüfblick: Die Note des Betreuers bleibt gespeichert und zählt ab dem 4. Tag wieder. Offene Kriterien bleiben offen, so zeigt ein neuer Praktikant ohne Noten weiter überall „–“ (Härtefall 1). Beim Praxissemester vorerst auch Tageskarten, bis es die Wochenkarte gibt.
- **Vorarbeit vom Werkzeug:** neue Spalte `criteria.based_on_observations` (Seeder, Factory mit `basedOnObservations()`, Datenmodell neu erzeugt), die Konstante `MIN_OBSERVATION_DAYS = 4`, die Hilfsmethode `notObservedScore()`, die Hinweise auf Übersicht, Entscheidung, Belegkarte (eine Stelle: `x-observation-summary`) und Einzelnoten. Die Matrix lädt jetzt auch die Tageskarten mit. Ein bestehender Test setzte alle Noten ohne Tageskarte und bekam vier dazu.
- **Selbst geschrieben:** `isObservationCountReliable()` (mit der Konstante und über `observationDays()`, damit später auch die Wochenkarten mitzählen) und in `scores()` das Ersetzen durch n.b. mit `map()`. Die 7 Tests laufen. O20 ist damit fertig.
- **Gefragt:** Trägt die Belegkarte die Noten vor? Nein. Die Ableitungen in 08 brauchen meist mehr als die Kreuze (z. B. Testliste aus A5, „von selbst“ bei KO). Nur Eigeninitiative ließe sich allein aus den Kreuzen ableiten. Die Note setzt weiter der Betreuer.
- **Zahlen aus der Belegkarte auf der Seite Einzelnoten** (vom Werkzeug, auf meine Frage hin): Neben jedem Kriterium, das aus der Belegkarte kommt, steht das Kürzel mit „an x von y Tagen“, wie die Spalte „Quelle“ in der Maske (08). Die Note setzt weiter der Betreuer, nichts wird vorgetragen. Dafür neue Spalte `criteria.observation_field` (welches Kürzel zu welchem Kriterium gehört, Tabelle in 09). SF bei Code-Verständnis steht als „(stützend)“ dabei. Nach dem Pull `php artisan migrate:fresh --seed`.
- **Wochenkarte (Roadmap 14), Gerüst vom Werkzeug.** Grundlage ist 09, S. 3: ab Woche 3 eine Karte je Woche, gleiche sechs Kürzel, ein bis zwei Sätze, beim Praxissemester dazu abgeschlossene Tickets und die Reviewbefunde F, T, A, D, S, W.
  - **Entschieden (O40):** Je Kürzel steht da, an wie vielen Tagen der Woche es vorkam, 0 bis 5. Weil eine Wochenkarte als 5 Beobachtungstage zählt (O16), bleibt der TE-Anteil damit bei höchstens 100 %.
  - **Vorläufig, bis O17 geklärt ist:** Reviewbefunde bei jeder Wochenkarte, auch W9, D und S nur als Buchstaben. Tickets und Reviewbefunde nur beim Praxissemester, wie in 09.
  - **Neu in der Datenbank:** Tabelle `weekly_cards` (eine Zeile je Woche, eindeutig je Bogen) und an den Zielgruppen `has_review_findings` und `min_weekly_cards`. Beim Praxissemester ist die Auszählung erst ab 4 Wochenkarten belastbar, das steht so an der Zielgruppe statt im Code. Welche Wochen es gibt, ergibt sich aus der Dauer: W3 bis zur letzten Woche, bei 3 Wochen nur W3 (O18).
  - **Seite Belegkarte:** zweite Tabelle mit „+ Wochenkarte“, Bearbeiten und Löschen. Zur Auswahl stehen nur Wochen, die schon begonnen haben und noch frei sind. Die Reviewbefunde stehen Woche für Woche untereinander, „gelesen wird die Bewegung, nicht die Summe“. Auf der Übersicht steht „10 von 10 Tageskarten · 3 von 7 Wochenkarten“.
  - **Beispieldaten:** Paula Beispiel im Praxissemester, Woche 6, mit 10 Tageskarten und den Wochenkarten W3 bis W5. Bei ihr steht deshalb „Auszählung nicht belastbar, mindestens 4 Wochenkarten nötig“, bis W6 angelegt ist.
  - **Selbst zu schreiben, vier kleine Stellen in `EvaluationResult`:** `observationDays()` (5 Tage je Wochenkarte), `observationSum()` (Wochenkarten mitzählen), `selfTestedShare()` (über `observationSum()`), `isObservationCountReliable()` (mit `min_weekly_cards`). Dazu 4 Tests als todo.
- **Aufgefallen beim Ausprobieren:** Bei einem Praktikum, das erst in ein paar Tagen beginnt, bot die Belegkarte „+ Tageskarte“ an. Im Formular ließ sich dann kein Datum wählen, weil der erste Tag nach heute liegt (O37). Jetzt steht dort „Tageskarten gibt es ab dem …, dem ersten Tag des Praktikums.“
- **Tageskarte nur in Woche 1 und 2:** Bei einer Praktikantin im Praxissemester ließen sich Wochenkarten ab W3 anlegen, Tageskarten aber auch noch für Tage in Woche 4. Laut 09 gilt die Tageskarte nur in Woche 1 und 2, ab Woche 3 die Wochenkarte (O18, O23). Jetzt endet die Auswahl beim letzten Tag von Woche 2 (`Intern::lastDailyCardDay()`), mit der Meldung „Tageskarten gibt es in Woche 1 und 2, also bis zum … Ab Woche 3 gilt die Wochenkarte.“
- **Rechnung mit Wochenkarten selbst geschrieben (Roadmap 14 ✔):** `observationDays()` (Tageskarten + 5 je Wochenkarte), `observationSum()` (Summe über beide Karten, die Spalten heißen gleich), `selfTestedShare()` (jetzt einfach `observationSum('self_tested_count')` ÷ Beobachtungstage, wie die Formel der Excel) und `isObservationCountReliable()` (mit `min_weekly_cards` entscheiden die Wochenkarten).
- **Stolpersteine dabei:** Die Konstante ohne `self::` angesprochen; zuerst nur die Wochenkarten gezählt und die Tageskarten vergessen; beim TE-Anteil Wochen gezählt statt der Tage, die auf der Wochenkarte stehen, dann jede Woche als 5 Tage; bei der Belastbarkeit die Tageskarten statt der Wochenkarten gezählt. Gelernt: Auf der Wochenkarte steht schon die Zahl der Tage, und `sum()` ist eine Methode der Collection.
- **Gefragt:** Warum hängt die Mindestzahl an der Zielgruppe und nicht an der Dauer? Die Regel steht in 09 beim Praxissemester, und ein Praktikum über 3 Wochen hat nur eine Wochenkarte und wäre sonst nie belastbar. Die Dauer sagt, welche Wochen es gibt, die Zielgruppe, was darauf steht und wie viele es braucht.
- **Offene Punkte beantwortet:**
  - **O29 entschieden:** Ohne Schnitt persönlich ist die Schwelle (Festanstellungs-Regel) „nicht erfüllt“. Während der Bogen in Arbeit ist, ist das nur eine Vorschau. Steht am Ende im Persönlichen nur n.b., bleibt es dabei. So war es schon gebaut, bewusst anders als die Excel.
  - **O30 entschieden:** Ein Fehler, der erst nach der Abgabe des Eichteils gefunden wird, zählt für den Prüfblick mit. Der Eichteil ist bis zum Abschließen änderbar.
  - **O34:** frage ich beim Betreuer nach, bis dahin bleibt es bei 10 Tageskarten und danach Wochenkarten.
  - **O38 erledigt:** Meine Notiz („Dauer und von/bis getrennt wählen wird verkorkst, vor allem beim Bearbeiten“) als Frage ausformuliert. Dabei aufgefallen: Beim Bearbeiten der Kopfdaten wurden nur die Tageskarten gegen den neuen Zeitraum geprüft. Jetzt auch, dass sie in Woche 1 oder 2 bleiben, und dass es für jede Wochenkarte die Woche bei der neuen Dauer noch gibt (z. B. W5 bei 3 Wochen nicht). Vom Werkzeug ergänzt, mit zwei Tests.
- **Vorführung vorbereitet:** Die ganze Anwendung einmal mit frischen Daten durchgespielt (Leiter, Betreuer, zweiter Betreuer; Anlegen, Tageskarte, Einzelnoten, Entscheidung, Abschließen, Freigeben, Wochenkarte, fremder Bogen, Schülerpraktikum). Kein Serverfehler. Ablauf für die Demo steht.
- **Rundgang durch den Code angefangen**, damit ich die Teile verstehe, die das Werkzeug gebaut hat: zuerst Aufbau und Weg einer Anfrage (Route → Form Request → Policy → Controller → Model → `EvaluationResult` → View). Eine Liste der Bereiche, die ich kaum angeschaut habe, steht: Prüfblick, Einzelnoten speichern, Anmeldung, Rechte im Detail, Tages- und Wochenkarten, Zähler, Hilfsmethoden im Controller, Dashboard und Matrix, Models, Datenbank, Views, Tests.
- **Dabei aufgefallen, noch zu erledigen:** 60 englische Standardkommentare von Laravel in 40 Dateien (die Abnahme verlangt deutsche Kommentare), die Pakete `laravel/boost` und `laravel/pao` sind nur für das Werkzeug da (begründen oder entfernen), `welcome.blade.php` wird nicht benutzt.
- **Stand:** 339 Tests grün.

### 09.11.2026: Fundstellen geprüft, Dauer entfernt (O38)

- **Korrigiert:** Die Wochenkarte steht in 09 auf S. 3, nicht auf S. 2. Auf S. 2 stehen die Auszählung, die Tabelle „überträgt in“ (mit SF „stützend“) und „unter vier Beobachtungstagen nicht belastbar“. In Kommentaren, Konzept und Tests stand bei der Wochenkarte S. 2, das Werkzeug hatte die Seite falsch übernommen. Aufgefallen beim Zusammenstellen der Fundstellen für das Gespräch.
- **O21 wieder offen:** Der Betreuer will sich Idee und Ablauf noch einmal ansehen. Beim Nachlesen gefunden: 08 S. 1 („Jede Note hat eine Quelle in Teil A oder B — wo keine Quelle steht, wird n.b. eingetragen, nicht geschätzt“) und die Quellen der sechs Kriterien in 08 S. 4 f. Danach hätten nur Mentoring-Aufwand (AN), Eigeninitiative (EI) und Interaktion im Team (KO) gar keine andere Quelle als die Belegkarte. Testverhalten (A5), Nachfragen (A2) und Selbstständigkeit (Morgenrunden) haben noch eine in Teil A. Drei mögliche Lesarten für das Gespräch aufgeschrieben.
- **Offene Punkte:** O29 bestätigt. O30 wieder offen: Der Eichteil bleibt bis zum Abschließen änderbar, um Fehleingaben zu korrigieren. Ob ein Fehler, den der Praktikant erst nach der Abgabe findet, noch als gefunden zählt, frage ich den Betreuer. Vorläufig zählt er nicht. O34 gestrichen, die Frage ist mit O18, O23 und O40 beantwortet. O38 ist wieder offen, mit meinem Vorschlag: beim Praxissemester von und bis direkt eintragen statt eine Dauer zu wählen, mit oder ohne Mindestdauer von 9 Wochen. Bei O1 „offen“ in den Status übernommen.
- **Stolperstein Git:** Ich hatte das Konzept auf einem Stand von Donnerstag bearbeitet. Beim Zusammenführen hat meine ältere Fassung die neueren Einträge zu O21, O29, O30, O34, O38 und eine Seitenzahl überschrieben. Wiederhergestellt, meine Änderungen sind drin. Lehre: vor dem Bearbeiten `git pull`, und bei einem Konflikt beide Seiten zusammenführen statt eine ganz zu übernehmen.
- **O38 entschieden und umgesetzt:** Die Dauer wird bei keiner Zielgruppe mehr gewählt. Eingetragen und gespeichert werden nur von und bis. Die Dauer in Wochen rechnet `Intern::weeks()` aus (angefangene Wochen, beide Tage zählen mit), daraus folgen `durationLabel()`, `maxDailyCards()` und `weeklyCardWeeks()`, die vorher an `InternshipDuration` hingen. Keine Mindestdauer, höchstens sechs Monate für alle Zielgruppen (O36). Rechnen statt speichern, wie bei den Schnitten.
- **Selbst umgebaut**, nach einer Liste vom Werkzeug und ohne Tests: Tabelle, Model, Factory und Seeder der Dauern gelöscht, `requires_end_date` an der Zielgruppe entfernt, das Formular ohne Auswahl der Dauer und ohne das Skript dazu, `StoreInternRequest` und `UpdateInternRequest` umgeschrieben, alle Stellen auf `$intern->…` umgestellt. `UpdateInternRequest` rechnet mit einem Praktikanten, der den neuen Zeitraum nur im Speicher hat (`$newPeriod`). So stehen die Regeln weiter nur in `Intern`.
- **Gefragt:** Muss die Migration erst zurückgerollt werden, bevor man sie löscht? Im Prototyp nicht, `migrate:fresh` baut die Datenbank neu. In einer Anwendung mit echten Daten käme eine neue Migration dazu, die Spalte und Tabelle entfernt.
- **Stolpersteine:** Der Seeder fand `InternshipDurationSeeder` nicht mehr: Ein Aufruf war noch drin, und Composer kannte die gelöschte Klasse noch (`composer dump-autoload`). In `weeks()` fehlte zuerst das + 1 für den letzten Tag, `maxDailyCards()` zählte Kalendertage statt Wochen. In `StoreInternRequest::after()` stand `if (…hasAny([...]));` mit Semikolon statt `{ return; }`. Die Prüfung der sechs Monate lief dadurch auch bei einem kaputten Datum, und `Carbon::parse()` brach mit einem Serverfehler ab. Gezeigt hat das ein neuer Test mit „morgen“ als Startdatum, behoben vom Werkzeug.
- **Tests vom Werkzeug angepasst:** In 10 Dateien wird jetzt bis statt der Dauer geschickt. Weggefallen sind die Tests zur Liste der Dauern und zum Merkmal „bis eingetragen“. Neu: angefangene Wochen (02.11.–09.11. sind 2 Wochen), Tages- und Wochenkarten je nach Dauer, sechs Monate für alle Zielgruppen, und die Wochenkarte der letzten Woche bleibt, wenn das Ende mitten in diese Woche rückt. Die Beispielzeile endet wie in der Excel am Freitag, 25.09.
- **Konzept und Datenmodell nachgezogen:** F2, F8, Kapitel 5 (Zeitraum), O22, O36, O38. Im Diagramm ist DAUER weg, am Praktikanten steht `/dauer_wochen` als berechneter Wert. In der Entity-Tabelle des Konzepts fehlte die WOCHENKARTE, ergänzt.
- **Tageskarten nur von Montag bis Freitag** (meine Idee): Bisher ließ sich eine Tageskarte auch für Samstag oder Sonntag anlegen. In 09 wird die Karte im Tagesabschluss ausgefüllt, zwei Wochen sind T1 bis T10, und 9 Wochen „45 Tage“, gemeint sind also Werktage. Jetzt sagt das Formular „Tageskarten gibt es nur von Montag bis Freitag.“, und an einem Wochenende ist das Datum nicht mehr mit heute vorbelegt. Passt zur Höchstzahl: Jede Woche hat genau 5 Werktage, auch wenn das Praktikum mitten in der Woche beginnt. Feiertage prüft die Anwendung nicht. Eingebaut vom Werkzeug, mit 3 Tests, die ohne die Regel rot sind.
- **Aufgeräumt:** Meine Notizen am Ende des Konzepts entfernt, Kapitel 9 (Nächste Schritte) ist damit leer und muss neu gefüllt oder gestrichen werden. Beim Umbenennen des Rahmens um „bis“ im Formular bekam er dieselbe id wie das Eingabefeld (`end_date`), das Label zeigte damit auf den Rahmen. Das Werkzeug hat den Rahmen beim Zusammenführen entfernt, die anderen Felder haben auch keinen.
- **Stand:** 339 Tests grün.

### 10.11.2026: O40 bestätigt, Idee Fortschrittsseite

- **O40 bestätigt:** Ich hatte überlegt, die Wochenkarte als Raster zu bauen, eine Zeile je Wochentag mit einem Häkchen je Kürzel. Verworfen, weil 09 S. 3 genau das vermeiden will: Die Wochenkarte gibt es, weil eine Karte je Tag über viele Wochen „aus dem Gedächtnis nachgeschrieben“ wird. Sie wird im Wochengespräch am Freitag gefüllt, „je Woche gezählt statt je Tag“. Gespeichert würde ohnehin nur die Zahl je Kürzel. Es bleibt bei der Zahl 0 bis 5.
- **Idee zu O39, Fortschrittsseite:** Für Schülerpraktikum und Orientierung die erreichten Etappen aus dem Kurzbogen (08 S. 6 f., S1 bis S7) abhaken, um den Fortschritt zu verfolgen. Als offene Punkte für den Betreuer eingetragen: **O41**, ob die Seite auch für die Orientierung gilt und mit welchen Etappen (deren Fahrplan, Dokument 29, liegt nicht vor), und **O42**, ob der ganze Kurzbogen kommt oder nur die Etappen. Gebaut wird erst nach dem README, weil die Pflicht vor der Kür kommt.
- **Fortschrittsseite (Etappen) angefangen,** obwohl O41 und O42 noch offen sind. Weil die Etappen Daten sind, ändert eine andere Antwort nur den Seeder.
  - **Datenmodell besprochen:** Mein erster Gedanke war eine Tabelle `milestones` mit Name, „erreicht ja/nein“ und „erreicht am“. Dabei fehlte, wem die Zeile gehört. Mit der Bewertung dazu stünde der Name bei jedem Praktikanten neu (Redundanz, Update-Anomalie), und die Liste S1 bis S7 müsste im Code stehen. „erreicht ja/nein“ sagt dasselbe wie das Datum. Deshalb zwei Tabellen wie bei Kriterium und Einzelnote: `milestones` (die Etappen je Zielgruppe) und `evaluation_milestone` (welche Etappe die Bewertung wann erreicht hat). Mein Datum ist geblieben, als `reached_on`.
  - **Vom Werkzeug:** zwei Migrationen, die Models `Milestone` und `ReachedMilestone` (damit das Datum als Datum ankommt), die Beziehungen, Factory und Seeder (S1 bis S7 für Schülerpraktikum und vorläufig Orientierung), Lena Beispiel im Schülerpraktikum mit S1 bis S3, die Seite Etappen mit einem Datumsfeld je Etappe, `editProgress()`, die Meldungen im `UpdateProgressRequest`, Tests, Konzept und Diagramm.
  - **Selbst zu schreiben:** die zwei Routen, `UpdateProgressRequest::rules()`, `updateProgress()` mit `sync()` und `progressStatus()` mit dem Abschnitt auf der Übersicht. Die Tests dazu stehen als todo.
  - **Selbst geschrieben:** die zwei Routen, `rules()` mit `array:` für die erlaubten Etappen und `milestones.*` für jedes Datum (zuerst hingen alle Regeln am Array selbst, und die Collection landete als JSON in der Regel, bis `->join(',')` dazukam) und `progressStatus()`.
  - **Vereinfacht:** Auf der Übersicht steht nur „3 von 7 erreicht“, ohne „zuletzt S3 am …“, die Tage stehen auf der Seite Etappen. Der Abschnitt Etappen steht bei allen Zielgruppen, ohne Etappen mit „entfällt für diese Zielgruppe“ wie bei Eichteil und Einzelnoten (`show()` vom Werkzeug auf meinen Wunsch).
  - **Gelernt:** Eine Tabelle hat keine Reihenfolge, die Abfrage ordnet (`WHERE`, `ORDER BY`). `before:tomorrow` statt eines zweiten `before_or_equal`, damit jede Grenze ihre eigene Meldung hat.
  - **`updateProgress()` selbst geschrieben:** leere Felder mit `filter()` raus, mit `map()` je Tag `['reached_on' => …]`, dann `sync()` an der Bewertung aus `evaluationFor()` (holt sie oder legt sie an). Gelernt: `milestones` ohne Klammern ist die geladene Liste zum Lesen, `milestones()` die Beziehung zum Schreiben.
  - **Übersicht:** Bei Zielgruppen ohne Noten steht der Abschnitt Etappen an der Stelle der Einzelnoten, die es dort nicht gibt. Die Zeile „Etappen: entfällt“ bei den anderen Zielgruppen ist wieder weg (vom Werkzeug auf meinen Wunsch). Im Browser mit Lena Beispiel durchgespielt.
- **Kurzbogen, Teil 1: auf der Belegkarte nur NF, AN und KO** bei Zielgruppen ohne Noten. Begründung aus 08: Der Kurzbogen übernimmt nur diese drei, festgehalten wird, „was ohne Fachkenntnis beobachtbar ist“.
  - **Selbst geschrieben:** `InternshipType::observationFields()` (filtert die Kürzel mit `collect()->filter()` nach dem Code), in den drei Controllern statt `DailyCard::COUNT_FIELDS` übergeben, in beiden Requests nur diese Kürzel auf 0 setzen und die anderen mit `prohibited` ablehnen, in `observation-summary` TE-Anteil und „Auszählung nicht belastbar“ nur, wo es sie gibt.
  - **Stolpersteine:** `@unless (A && B)` heißt „wenn nicht A oder nicht B“ (De Morgan), dann fehlte das `!` vor der Belastbarkeit. Im Request der Wochenkarte: `array_keys()` doppelt (die Regeln hingen an Feldern „0“, „1“, „2“, gespeichert wäre nichts mehr), `array_diff()` einer Liste mit sich selbst (immer leer) und `between:05` ohne Komma (Serverfehler bei jeder Wochenkarte, 8 Tests rot).
  - **Vom Werkzeug behoben:** die übrigen Fehler oben, `$this->intern()` statt `$this->intern`, die Meldungen zu `prohibited`, PHPDoc und Konstante `SHORT_FORM_CODES`, die Erklärung unter der Auszählung. Dabei aufgefallen: Laravel nimmt die erste passende Meldung, auch eine mit `*`. Die Meldung „Bitte eine Zahl von 0 bis 999“ für Tickets kam deshalb seit dem 05.11. nie, es stand „Je Kürzel höchstens an 5 Tagen“ da. Behoben, mit Test.
- **Kurzbogen, Teil 2: Fragen zur Beobachtung auf der Seite Entscheidung** (O42). Meine Idee war, sie dort mit anzukreuzen, wo bei Zielgruppen ohne Noten schon die Beobachtung steht. Damit steht der ganze Kurzbogen in der Anwendung: Etappen auf ihrer Seite, auf der Seite Entscheidung AN, KO und NF aus der Belegkarte, die vier Fragen und die drei Sätze.
  - **Vom Werkzeug:** fünf Spalten an `evaluations` (wie der Eichteil feste Felder, genau einmal je Bewertung), die Enums `EvaluationSelfTyping` und `EvaluationAskedWhenStuck`, die Seite mit „noch offen“ je Frage, die Antworten im Kasten Endabnahme des Leiters, die Meldungen, Tests (4 als todo), Konzept und Diagramm. Die Fragen stehen ohne „er“, im Kurzbogen heißt es „Hat er selbst getippt“.
  - **Selbst zu schreiben:** die Regeln in `UpdateDecisionRequest` und `SubmitEvaluationRequest`. Gespeichert wird dann von selbst, beide Controller-Methoden übernehmen `validated()`.
  - **Noch zu entscheiden:** ob die vier Fragen zum Abschließen Pflicht sind. Der Test zum Abschließen ohne Empfehlung schickt die Antworten schon mit, er passt also zu beiden Varianten.
  - **`UpdateDecisionRequest` selbst angefangen:** Weil bei fünf von sieben Feldern die Regel von der Zielgruppe abhängt, zwei Listen mit `if ($this->isGraded())` statt vieler `? :`. `ai_switched_to` stand zuerst auf `boolean`, obwohl es ein Textfeld ist. Gezeigt hat das der Test zum Speichern, sobald sein todo weg war. Offen: `string, max:255` dort, die Regeln in `SubmitEvaluationRequest` und ob die Fragen Pflicht sind.
- **Gelernt heute:** Formularfeld (`name="…"`), Schlüssel in `rules()`, `validated()` und Spalte heißen gleich, sonst klappt `update($request->validated())` nicht. Laravel nimmt die erste passende Meldung in `messages()`, auch eine mit `*`. `prohibited` statt stillem Ignorieren, damit eine falsche Eingabe eine Meldung bekommt.
- **Stand:** 362 Tests grün, 4 als todo.

### 11.11.2026: Kommentare aufgeräumt

- **Kommentare durchgesehen** in app/, database/ und routes/ (40 Dateien), auf meinen Wunsch vom Werkzeug. Geändert wurden nur Kommentare, maschinell geprüft: Die Code-Token ohne Kommentare sind vorher und nachher gleich.
  - **Behalten:** Typangaben, Laravels englische Standardzeilen (Migrationen, Casts, Factories, Requests), Quellen (08, 09, 10 mit Seite, Excel-Formeln mit Spaltenbuchstaben, O-Nummern), fachliche Regeln und ihre Begründung.
  - **Raus:** Kommentare, die nur den Code vorlesen (vor allem Zeilenkommentare in `EvaluationResult`, 40 auf 7), Reste aus der Gerüst-Zeit („Hinweis:“, „Zu tun“, „Noch zu ergänzen“), Verlaufsnotizen, Doppeltes.
  - **Meine eigenen Zeilenkommentare zurückgeholt** (in `EvaluationResult` und `InternPolicy::approve()`), weil sie mir beim Erklären helfen und offen ist, wie „jede Codezeile kommentiert“ gemeint ist. Zwei waren falsch und sind korrigiert: „liegt über Schwelle?“ heißt jetzt „mindestens 3?“ bzw. „mindestens 3,5?“, weil der Code `>=` prüft, und „weil unterschiedliche Anzahl von n.b. in Bereichen erlaubt sind“ heißt jetzt „es reicht der schlechteste Bereich, die Grenze gilt für jeden Bereich gleich“.
  - **Korrigiert, weil falsch oder veraltet:** die Nummer der Tageskarte folgt dem Datum (O31, nicht „kleinste freie Nummer“), Eichteil bei allen Zielgruppen mit Noten (O28), Wochenkarten bis zur letzten Woche und „bis“ bei allen Zielgruppen (O38), beim Praxissemester entscheiden für die Auszählung die Wochenkarten, die Festanstellungs-Regel gilt auch fürs Praxissemester, „über der Schwelle“ war „mindestens“, die Belegkarte hat auch Wochenkarten, die Empfehlung wird gespeichert, der Vorschlag berechnet.
- **`SubmitEvaluationRequest` selbst geschrieben, Kurzbogen fertig (O42):** Beim Abschließen ist alles Pflicht (`required`), beim Speichern alles freiwillig (`nullable`). Zuerst hatte ich die Regeln vom Speichern übernommen, dann ging Abschließen ohne Empfehlung und Beobachtung (2 Tests rot), danach ein Tippfehler `requried`: Laravel kennt die Regel nicht, jedes Abschließen mit Noten gab einen Serverfehler (5 Tests rot).
  - **Entschieden:** Die vier Fragen sind zum Abschließen Pflicht. „Umgeschwenkt auf“ nur, wenn KI-Nutzung festgestellt wurde: `required_if:ai_use_detected,1` heißt „Pflicht, wenn ai_use_detected den Wert 1 hat“, das Formular schickt bei ja 1 und bei nein 0.
  - **Vom Werkzeug:** PHPDoc, die Meldung „Bei KI-Nutzung bitte eintragen, worauf umgeschwenkt wurde.“, ein Test dazu, die übrigen todo-Tests freigeschaltet.
- **Kurzbogen im Browser durchgespielt:** speichern, Fehlermeldungen beim Abschließen (fehlende Fragen, KI ja ohne „umgeschwenkt auf“), abschließen, Kasten Endabnahme des Leiters, freigeben. Kein Serverfehler.
- **Lücke gefunden: Nach dem Freigeben stand das Ergebnis nirgends mehr.** Antworten und Beobachtung waren nur im Kasten Endabnahme, und der verschwindet mit der Freigabe. Die Seite Entscheidung ist dann gesperrt. Bei Zielgruppen mit Noten fehlte so die Begründung. Jetzt stehen nach dem Abschließen auf der Übersicht unter „Auswertung“ Kurzbogen und Beobachtung bzw. Vorschlag, Empfehlung und Begründung. Die Antworten zeigt eine Komponente (`x-short-form-answers`), die auch im Kasten Endabnahme steht. Vom Werkzeug, mit Tests. Härtefall 5 im Konzept ergänzt.
- **`decisionStatus()` selbst geschrieben:** Auf der Übersicht steht ohne Noten jetzt z. B. „2 von 4 Fragen beantwortet · Beobachtung eingetragen“. Gezählt wird über die Konstante `Evaluation::SHORT_FORM_QUESTIONS`, so zählt eine neue Frage von selbst mit. Wichtig: `!== null` statt `if ($wert)`, sonst zählte „nein“ (false) als offen. Zuerst hatte ich mit einem frühen `return` die Beobachtung und die Endabnahme abgeschnitten, dann die Zahl zwar gezählt, aber nicht in `$parts` eingesetzt.
- **Reviewbefunde nachgelesen:** Sie stehen in der Aufgabe (S. 2 und Roadmap 14), genauer in 09 S. 3, 08 S. 1 und 10 S. 8. In keine Rechnung und nicht in die Matrix, weil laut 10 „In der Matrix erscheinen sie nur als Note, nicht als Zahlenreihe“ und laut 09 „Gelesen wird die Bewegung, nicht die Summe“: Der Betreuer liest sie und setzt danach die Note. Ausgeschrieben ist nur W (wiederholt), A heißt sehr wahrscheinlich Aufbau, F und T vermutlich Fehler und Test, D und S unbekannt. O17 um diese Fragen ergänzt.
- **Reviewbefunde auf der Seite Einzelnoten** (Praxissemester), damit der Betreuer sie beim Benoten sieht: einmal über den Kriterien, je Befund eine Zeile „F  W3: 4 – W4: 2 – … → Testverhalten, Code-Verständnis“. Fünf Entwürfe als Bild durchgesehen (unter jedem Kriterium, als Tabelle, mit Strichen, über die ganze Breite), alles unter den Kriterien war mir zu viel Platz und F und T standen doppelt. Nicht perfekt, für jetzt reicht es. Vom Werkzeug gebaut: Komponente `x-review-findings-by-week`, die Zuordnung als Text in `WeeklyCard::REVIEW_FIELDS`, 2 Tests.
- **Offene Punkte durchgesehen:** O30 geschlossen, es bleibt, wie es ist: Der Eichteil ist bis zum Abschließen änderbar, ein erst nach der Abgabe gefundener Fehler zählt nicht als gefunden, Datum und „Dauer bis Abgabe“ werden nicht erfasst. O29 noch einmal nachvollzogen (die Excel zeigt ohne Schnitt persönlich wegen `"" >= 3` „erfüllt“, wir „nicht erfüllt“). O21 bleibt offen, dazu überlegt: Fehlen am Ende Beobachtungstage, ist meist etwas schiefgelaufen, vielleicht sollten die Noten dann „offen“ statt n.b. sein.
- **`welcome.blade.php` gelöscht** (Laravels Startseite, nirgends benutzt, `/` leitet aufs Dashboard).
- **Fehler gefunden: Praxissemester zu kurz.** Bei einem Praxissemester über 4 Wochen stand trotz 19 Beobachtungstagen „Auszählung nicht belastbar, mindestens 4 Wochenkarten nötig“. Möglich sind dort aber nur W3 und W4. Ursache: Seit O38 gibt es keine Mindestdauer mehr, und dass ein kurzes Praxissemester die 4 Wochenkarten nie erreicht, hatten wir nicht bedacht. Laut Unterlagen ist ein Praxissemester nie kürzer als 9 Wochen (10, S. 7: „9 Wochen ist der Grundtakt … Läuft ein Praxissemester länger“). Entschieden: Mindestdauer je Zielgruppe als Daten (`min_weeks`), Praxissemester 9 Wochen, alle anderen keine. Damit war meine Idee vom 09.11. (O38 mit 9 Wochen Mindestdauer) doch richtig.
  - **Vom Werkzeug:** Spalte `min_weeks`, Seeder, Factory, Konzept, Diagramm, Tests. **Selbst geschrieben:** die Prüfung in `StoreInternRequest::after()`, nach dem Muster der sechs Monate daneben, nur mit `addWeeks()` und `lt()` statt `gt()`. Sie gilt auch beim Bearbeiten und beim Wechsel der Zielgruppe, weil `UpdateInternRequest` sie erbt.
  - **Stolperstein:** Die Meldung stand in Anführungszeichen über zwei Zeilen. Dann gehören Zeilenumbruch und Einrückung mit zum Text, und der Punkt fehlte. Die Tests verglichen den genauen Text und waren rot. Vom Werkzeug in eine Zeile gesetzt.
- **Überlegt, noch offen:** Beim Praxissemester entscheiden für die Belastbarkeit nur die Wochenkarten (09, S. 3). Zu wenige Tageskarten in Woche 1 und 2 bemängelt deshalb niemand, z. B. 1 Tageskarte und 7 Wochenkarten gilt als belastbar. Vorschlag A: nur ein Hinweis ab Woche 3, ohne Wirkung auf die Noten. Vorschlag B: als Regel, das müsste der Betreuer entscheiden (zu O21). Dazu verworfen: eine Regel „keine Reviewbefunde ohne abgeschlossenes Ticket“, weil ein Review oft vor dem Abschluss des Tickets liegt.
- **Stand:** 378 Tests grün.

### 16.11.2026: Sicherheit, Coverage, README, Wechsel auf MySQL

- **Sicherheit durchgesehen** (auf meinen Wunsch vom Werkzeug): fremde Bögen über die Adresszeile, mitgeschickte Felder (`validated()` überall), XSS (kein `{!! !!}`), SQL-Injection (kein eigenes SQL), CSRF (13 Formulare, 13-mal `@csrf`), Login (Sperre nach 5 Versuchen, gleiche Meldung bei falscher E-Mail und falschem Passwort), `.env` und Datenbank nicht im Repo. Keine Lücke gefunden. Für einen echten Betrieb notiert: `APP_DEBUG=false`, HTTPS mit `SESSION_SECURE_COOKIE=true`, `composer install --no-dev`.
  - **Pakete:** `npm audit` 0 Funde, `composer audit` 8 Hinweise (Laravel und Symfony-Teile). **Selbst gemacht:** `composer update`, 44 Pakete, Laravel 13.38 auf 13.42, danach 0 Hinweise. Ist im README-Commit mitgekommen, gehört beim nächsten Mal in einen eigenen Commit.
- **Tests ergänzt** (vom Werkzeug): alle 24 Adressen mit Praktikant für einen zweiten Betreuer, einen fremden Leiter und Gäste, dazu ein Wächter-Test, der rot wird, wenn eine neue Adresse nicht in der Liste steht. Außerdem: ein mitgeschickter `status` wird nicht gespeichert, ein Name mit `<script>` erscheint als Text. Geprüft, dass die Tests etwas finden: Rechteprüfung entfernt, Route ergänzt, `{!! !!}` eingesetzt, jedes Mal rot.
- **Test Coverage angesehen:** 99,1 %, mit den neuen Tests 99,7 %. Lokal geht es nicht, weil PHP von Herd Lite eine statische Version ist und Xdebug nicht laden kann. Gemessen hat das Werkzeug.
  - **Rote Zeilen, offen zur Entscheidung:** `EvaluationResult.php:565` kann nie greifen, weil bei einem Schnitt fachlich ab 3,5 und Noten von 1 bis 4 immer eine 4 dabei ist (Vorschlag: behalten, weil sie so in Excel und 08 steht, mit einem Kommentar). `EvaluationStatus::label()` für „zur Prüfung“ und „freigegeben“ und `Criterion::scores()` werden nirgends benutzt.
  - **Gelernt:** Coverage zeigt, welche Zeilen laufen, nicht, ob ein Test das Ergebnis prüft. Nützlich ist sie zum Suchen: Das Formular „Wochenkarte ändern“ hatte kein Test geöffnet.
- **README selbst geschrieben** (seit 12.11.): Einleitung, Technik mit Begründungen, Voraussetzungen, Klonen, Einrichten, Starten, Anmelden mit allen fünf Testbenutzern, nützliche Befehle, Aufbau, Dokumentation. Vom Werkzeug durchgesehen, am Ende auf meinen Wunsch geordnet und ergänzt (Voraussetzungen, `.env` vor dem Setup, Laravel-Reste entfernt).
- **Wechsel auf MySQL** (eigene Entscheidung, am Anfang war MySQL schon geplant): näher an dem, was in den Projekten läuft.
  - **Selbst gemacht:** MySQL Community Server 26.10 als ZIP eingerichtet, ohne Installer. Stolperstein: In der `my.ini` stand `C:\MYSQL`, der Ordner liegt aber im Benutzerordner, und der Ordner für `tmpdir` fehlte. MySQL Workbench verbunden.
  - **Vom Werkzeug:** `.env.example` auf MySQL, gegen MySQL 8.0 geprüft: `migrate --force` legt die Datenbank selbst an, Seeder, alle 460 Tests grün. Am Code musste nichts geändert werden, weil er nur Eloquent und Migrationen nutzt. Die Tests laufen weiter mit SQLite im Arbeitsspeicher, so brauchen sie keinen Server und leeren nie die Arbeitsdatenbank. Konzept Kapitel 7 (MySQL 26.10, MySQL Workbench statt Letos).
- **Noch offen:** Tests einmal gegen MySQL 26.10 laufen lassen (mit eigener Testdatenbank), Begründungen in der Technik-Tabelle prüfen, Werkzeugwahl begründen, Verlauf mit den drei wichtigsten Stellen, Konzept Kapitel 9.
- **Stand:** 460 Tests grün (in der Testumgebung des Werkzeugs, mit den Paketversionen vor dem Update).

### 17.11.2026: MySQL lokal starten, Praktikumsbericht

- **README:** Das Starten des MySQL-Servers ist jetzt ein eigener Schritt, beim Einrichten (`composer run setup` braucht den laufenden Server) und beim Starten, mit dem Befehl für eine Installation aus dem ZIP-Archiv und wie man den Server beendet. Vom Werkzeug auf meine Frage hin.
- **MySQL lokal starten, noch nicht fertig:** Die Pfade in der `my.ini` stimmen jetzt. Beim Start kam „Can't connect to MySQL server“, weil nur der Client `mysql` lief und nicht der Server `mysqld`. Danach meldete `mysqld` „Failed to open required defaults file“: Unter dem angegebenen Pfad gibt es keine `my.ini`. Vermutlich liegt sie woanders oder heißt `my.ini.txt`.
  - **Gelernt:** `mysqld` ist der Server und muss in einem eigenen Fenster laufen, `mysql` ist nur der Client. `--defaults-file` muss die erste Angabe sein. Windows blendet bekannte Dateiendungen aus, eine `my.ini.txt` sieht im Explorer aus wie `my.ini`.
- **Praktikumsbericht:** Gliederung festgelegt (Einleitung, Betrieb, Projekte, Reflexion) und je Projekt die Punkte Ziel, Vorgehen, Umsetzung, Ergebnis. Die Abschnitte zum Einführungsprojekt und zu den Single-Use-Links geschrieben, vom Werkzeug sprachlich durchgesehen. Wegen des Umfangs von etwa 10 Seiten nur Technik, die eine Entscheidung, ein Problem oder der Kern des Projekts ist. Den Tech-Stack nur beim ersten Projekt ausführlich, danach die Unterschiede.
- **Noch offen:** `my.ini` finden und MySQL starten, danach die Tests einmal gegen MySQL 26.10. Begründungen in der Technik-Tabelle des README, Werkzeugwahl, Verlauf mit den drei wichtigsten Stellen, Konzept Kapitel 9.
- **Stand:** 460 Tests grün (in der Testumgebung des Werkzeugs, unverändert seit 16.11.).

### 18.11.2026: Zwei eigene Pest-Tests, Testliste, Testarten

- **Testliste („Zeigenplan“) im Konzept angelegt:** zehn Zeilen, woran sich zeigen lässt, dass die Anwendung funktioniert, jeweils mit Fall und erwartetem Ergebnis, abgeleitet aus den Abnahmekriterien „Rechnen“ und „Funktion“. Sie ist nachträglich entstanden, nicht vor dem Bauen. Die Spalte „Nachweis“ ist noch leer.
- **Zwei Pest-Tests selbst geschrieben**, beide als Feature-Test über das Formular wie ein echter Betreuer:
  - `AverageWithNotObservedTest` (Zeile 1): vier Noten und ein n.b. im Fachlichen, die Seite Entscheidung zeigt den Schnitt 3,00 und nicht 2,40.
  - `ThresholdByInternshipTypeTest` (Zeile 5): im Fachlichen überall eine 3, also genau 3,00. Mit einem Dataset für zwei Zielgruppen: Die Azubi-Regel ist erfüllt (ab 3), die Festanstellungs-Regel nicht (ab 3,5).
  - **Stolpersteine:** Den erwarteten Wert hatte ich zuerst im Test ausgerechnet. Heraus kam die Zahl 3 statt „3,00“, und der Test blieb grün, auch als im Code n.b. absichtlich als 0 zählte (in der Testumgebung des Werkzeugs geprüft). Weitere Fehler: das ganze Kriterium statt seiner ID als Schlüssel, `for()` mit vertauschten Argumenten, der falsche Typ beim Parameter, `evaluationResult` ohne Klammern, der Tippfehler „Treshold“ im Filter.
  - **Gelernt:** Den erwarteten Wert von Hand ausrechnen und fest eintragen. Jeden neuen Test einmal absichtlich rot werden lassen. Ein Fall sollte aus genau einem Grund scheitern, deshalb keine zusätzlichen 1en im Persönlichen. `mapWithKeys()` und `combine()` bauen die Noten für das Formular, `+` statt Spread führt zwei Notenlisten zusammen, weil Spread Zahlen-Schlüssel neu nummeriert.
  - Die zweite Variante (ein Praktikant, Zielgruppe wechseln) gibt es schon als Härtefall 8 in `UpdateInternTest`.
- **Testarten nachgelesen:** Unit-, Integrations-, Feature- und End-to-End-Test, dazu Regressions-, Abnahme-, Smoke- und Mutationstest. Bei uns sind es fast nur Feature- und Integrationstests, bei einer Anwendung aus Formularen, Rechten und Datenbank vertretbar.
- **Gefragt, warum bei 3 n.b. im Fachlichen beim Praxissemester kein „nicht belastbar“ erscheint:** Gerechnet wird richtig, angezeigt wird es nach O26 auf Übersicht und Matrix erst nach dem Abschließen, vorher als Vorschau auf der Seite Entscheidung. Offen: ein Hinweis direkt auf der Seite Einzelnoten.
- **README:** Begründung bei Pest umformuliert, die Begründung bei der KI-Unterstützung ist noch leer.
- **MySQL:** `mysqld` mit `--defaults-file` als erster Angabe und `--console`, ohne `-u root` (das gehört zum Client).
- **Fehler gefunden (vom Werkzeug):** In `package.json` stand seit dem 17.11. `laravel-vite-pluginn`. Das Paket gibt es nicht, ein frisches `npm install` und damit `composer run setup` wären abgebrochen. Lokal fiel es nicht auf, weil das Paket schon installiert war. Korrigiert.
- **Stand:** 463 Tests grün (in der Testumgebung des Werkzeugs).

### 23.11.2026: README erweitert, Praktikumsbericht

- **README selbst erweitert:**
  - Neuer Abschnitt **Ablauf**: vom Anlegen über den Bewertungsbogen und das Abschließen bis zur Freigabe, mit den Status „zur Prüfung“ und „freigegeben“.
  - Neuer Abschnitt **Fachbegriffe**: Zielgruppe, Bereich, Eichteil, Belegkarte, Einzelnoten, Etappen, Belastbar?, Schwelle, Vorschlag, Entscheidung, mit Verweis auf Kapitel 5 des Konzepts.
  - **MySQL-Server starten** ist ein eigener Abschnitt vor dem Einrichten. Das Einrichten hat jetzt vier nummerierte Schritte.
  - Neue Tabelle **Häufige Fehler**: fehlender Treiber, falsche Zugangsdaten, fehlendes Vite-Manifest, belegter Port.
  - Begründung bei der KI-Unterstützung ergänzt, Node.js 22.12 oder neuer, Hinweis, dass die Testbenutzer nur für die lokale Entwicklung sind.
- **MySQL starten:** `--defaults-file=\mysql8install\my.ini` fand die Datei nicht. Ein Pfad, der unter Windows mit `\` beginnt, zählt ab der Wurzel des Laufwerks. Richtig ist `.\mysql8install\my.ini` oder der volle Pfad.
- **Praktikumsbericht (seit 19.11.):** die Abschnitte Vorgehen und Umsetzung zur Bewertungsmatrix geschrieben und vom Werkzeug durchsehen lassen. In der Umsetzung stehen drei Entscheidungen: das Datenmodell statt 51 Spalten, die Rechenregeln an einer Stelle („rechnen statt speichern“) und Rechte und Ablauf. Eine eigene „Besonderheit“ gibt es bei diesem Projekt bewusst nicht. Die Geschichten dazu kommen in die Reflexion.
- **Noch offen:** in der Testliste die Spalte „Nachweis“ und die Zeilen 1 und 5 an die eigenen Tests anpassen, Werkzeugwahl, Verlauf mit den drei wichtigsten Stellen, Konzept Kapitel 9, Tests einmal gegen MySQL 26.10, im Bericht Ergebnis und Reflexion.
- **Stand:** 463 Tests grün (in der Testumgebung des Werkzeugs, unverändert seit 18.11.).
