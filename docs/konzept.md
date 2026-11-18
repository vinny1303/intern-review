# Konzept: Bewertung Praktika

**Entwurf**, Stand 21.10.2026 · Datenmodell: [`datenmodell.drawio`](datenmodell.drawio)

Die Bewertung von Praktikanten läuft heute über die Excel-Datei `Bewertungsmatrix_Praktika.xlsx`. Sie soll durch eine Laravel-Anwendung abgelöst werden. Die Excel ist dabei **Pflichtenheft, nicht Vorbild**: Alle Daten, Berechnungen und Regeln aus der Excel müssen in der Anwendung enthalten sein. Den Aufbau der Tabelle (eine Zeile pro Praktikant, eine Spalte pro Kriterium) übernimmt die Anwendung nicht.

Die Anwendung entsteht zunächst als **Prototyp**. Eine Version davon soll später in eine bestehende Plattform integriert werden.

---

## 1. Ausgangslage

### Aufbau der Excel

| Blatt | Zweck |
|---|---|
| **Bewertungen** | Datenblatt, eine Zeile pro Praktikant. Hier wird gearbeitet. |
| **Matrix** | Vergleichsübersicht, besteht nur aus Formeln, die auf *Bewertungen* verweisen |
| **Listen** | Auswahlwerte (Zielgruppe, Dauer, ja/nein, Note, Empfehlung) |
| **Anleitung** | Kurzanleitung, Farben, Ablauf, Notenskala |

Das Blatt *Bewertungen* besteht aus den Blöcken: Kopfdaten, Belegkarte, Eichteil, Fachlich, Sachlich, Persönlich, Auswertung und Entscheidung.

### Heutiger Ablauf (laut Anleitung)

1. **Erster Tag:** neue Zeile anlegen, Kopfdaten füllen.
2. **Nach dem Eichteil:** die drei Fehlerspalten auf ja/nein setzen. Der Prüfblick berechnet sich selbst.
3. **Letzter Tag:** Belegkarte auszählen und die sechs Spalten NF bis EI eintragen.
4. **Feedbackgespräch:** Einzelnoten setzen (1 bis 4 oder n.b.).
5. Schnitte, Schwelle und Vorschlag werden berechnet. Die Empfehlung setzt man selbst, denn der Vorschlag ist keine Entscheidung.
6. Weicht die Empfehlung vom Vorschlag ab, erscheint „abweichend“. Das ist erlaubt, muss aber begründet werden.

### Schwächen der Excel-Lösung

- Formelfelder lassen sich überschreiben. Die Anleitung kann nur darum bitten, das nicht zu tun.
- Jeder, der die Datei öffnen kann, sieht alle Praktikanten.
- Neue Zeilen müssen auf zwei Blättern von Hand nach unten gezogen werden.
- Kriterien stecken als Spalten fest in den Formeln. Wenn sich ein Kriterium ändert, müssen alle Formeln angepasst werden.
- Die Datei wurde bisher kaum genutzt. Die Kriterien gelten deshalb noch nicht als endgültig.

---

## 2. Ziele (Muss)

| Nr | Anforderung |
|---|---|
| F1 | **Anmeldung** mit E-Mail und Passwort, ohne Registrierung und ohne E-Mail-Bestätigung |
| F2 | **Praktikanten anlegen (Abteilungsleiter) und bearbeiten**: Name, Zielgruppe, von, bis, Aufgabe(n), Werkzeug, Betreuer. Die Dauer in Wochen wird aus von und bis berechnet (siehe Kapitel 5, Zeitraum; O38). |
| F3 | **Bewertung erfassen**: Belegkarte, Eichteil, Einzelnoten (1–4 oder n.b.), Empfehlung, Begründung, Endabnahme. Bei Schülerpraktikum und Orientierung statt der Einzelnoten die erreichten Etappen (O41). Die Bewertung kann schrittweise gefüllt werden, passend zum Ablauf über das Praktikum. |
| F4 | **Automatische Berechnung** aller abgeleiteten Werte (siehe Kapitel 5). Berechnete Werte können nicht von Hand überschrieben werden. |
| F5 | **Abweichung kennzeichnen**, wenn die Empfehlung vom Vorschlag abweicht |
| F6 | **Übersicht** als Ersatz für das Blatt *Matrix*: Nr, Name, von, bis, Zielgruppe, Dauer, Schnitt fachlich, sachlich und persönlich, Schwelle, Empfehlung, Belastbar?, Betreuer. Aufgabe(n) nicht, die steht in den Kopfdaten (O35). |
| F7 | **Sichtbarkeit nach Zuständigkeit** (siehe Kapitel 4) |
| F8 | **Kriterien und Zielgruppen sind Daten, kein Code.** Sie lassen sich ändern, ohne die Anwendung anzupassen. Im Prototyp werden sie per Seeder angelegt. Die Dauer ist keine Liste mehr, sie ergibt sich aus von und bis (O38). |

## 3. Nicht-Ziele

Diese Punkte gehören bewusst nicht zum Prototyp:

- **Benutzerverwaltung, Registrierung, Passwort-Reset, E-Mail-Bestätigung, Firmen-Login.** Das übernimmt später die Zielplattform. Benutzer werden im Prototyp per Seeder angelegt.
- **Rolle HR**
- **Bewertung durch andere Personen als den Betreuer**
- **Import der bestehenden Excel-Daten**, weil bisher kaum Daten vorhanden sind
- **PDF-Export, Benachrichtigungen, Zeugniserstellung, Zeiterfassung**
- **Produktivbetrieb und Hosting.** Der Prototyp läuft lokal.
- **Die Fragen zur Beobachtung aus dem Kurzbogen** für Schülerpraktikum und Orientierung (selbst getippt, nachgefragt, ausprobiert, KI-Nutzung), vorerst (O42). Vom Kurzbogen gibt es die erreichten Etappen (Seite Etappen, O41) und die drei Sätze Freitext (O39). Beide Zielgruppen sind angelegt und rechnen ohne Noten. Beim **Praxissemester** folgt der Prüfblick aus PS2 später.

### Mögliche Erweiterungen

Diese Punkte sind so vorbereitet, dass sie später mit wenig Aufwand ergänzt werden können:

| Erweiterung | Änderung |
|---|---|
| Rolle HR | Spalte `benutzer.rolle` + Berechtigungen |
| Bewertung durch andere Personen | Spalte `bewertung.verfasser_id` (bestehende Bewertungen erhalten den Betreuer) |
| Pflege von Kriterien und Zielgruppen in der Oberfläche | eigene Verwaltungsseiten |

---

## 4. Rollen und Rechte

### Rollen

Es gibt keine Rollen-Spalte. Die Rolle ergibt sich aus den Daten:

| Rolle | Woran erkennbar |
|---|---|
| **Betreuer** | Praktikanten verweisen auf ihn (`praktikant.betreuer_id`) |
| **Abteilungsleiter** | leitet eine Abteilung (`abteilung.leiter_id`) |

- Jeder Benutzer gehört zu genau einer Abteilung.
- Ein Abteilungsleiter leitet genau eine Abteilung und gehört selbst zu ihr.
- Ein Abteilungsleiter kann zugleich Betreuer sein.
- Die Abteilung eines Praktikanten ist die Abteilung seines Betreuers.

### Rechte

| Aktion | Betreuer | Abteilungsleiter |
|---|---|---|
| Praktikant anlegen und Betreuer zuweisen | – | ✔ für die eigene Abteilung |
| Praktikant ansehen | eigene | alle der Abteilung |
| Kopfdaten bearbeiten | – | alle der Abteilung, solange die Bewertung in Arbeit ist (O7) |
| Bewertung erfassen und bearbeiten | eigene | nur ansehen (O3), außer er ist selbst Betreuer |
| Bewertung abschließen (Bewertungsvorschlag) | eigene (O26) | – |
| Freigeben (Endabnahme) | – | alle der Abteilung (O26) |
| Übersicht (Matrix) | eigene | alle der Abteilung |

Beim Anlegen wählt der Abteilungsleiter den Betreuer aus den Mitgliedern seiner Abteilung (siehe O11).

Beim **Bearbeiten der Kopfdaten** gelten dieselben Regeln wie beim Anlegen. Dazu:
- Läge eine vorhandene Tageskarte nicht mehr in Woche 1 oder 2 des neuen Zeitraums, gibt es mehr Tageskarten, als er erlaubt, oder eine Wochenkarte für eine Woche, die wegfällt, wird nicht gespeichert. Die Meldung nennt die Karten. Ändern oder löschen kann sie nur der Betreuer (O38).
- Die Zielgruppe darf sich auch ändern, wenn schon Noten gesetzt sind (Härtefall der Aufgabe). Gerechnet wird immer mit der aktuellen Zielgruppe. Hat sie keine Noten, bleiben die Schnitte leer, die Noten bleiben aber gespeichert.

---

## 5. Geschäftsregeln

Die Regeln sind aus den Formeln und Kommentaren des Blatts *Bewertungen* abgeleitet.

### Zeitraum

- **von** und **bis** werden bei allen Zielgruppen eingetragen (O38). „bis“ liegt frühestens am Tag „von“ und höchstens sechs Monate danach (O36). Eine Mindestdauer gibt es nur, wo die Zielgruppe eine verlangt (`min_weeks`): beim Praxissemester 9 volle Wochen, den Grundtakt (10, S. 7: „Läuft ein Praxissemester länger …“; 08, S. 1: „neun Wochen liefern für jedes Kriterium Gelegenheit“). Damit gibt es dort auch immer genug Wochenkarten für eine belastbare Auszählung (W3 bis W9, nötig sind 4).
- Die **Dauer** wird nicht gespeichert, sondern aus von und bis berechnet, in angefangenen Wochen. Beide Tage zählen mit. Beispiel: Montag, 14.09. bis Freitag, 25.09. sind 12 Tage, also 2 Wochen. Aus der Dauer folgen die Höchstzahl der Tageskarten (5 je Woche, nur in Woche 1 und 2) und die Wochen mit Wochenkarte (ab W3 bis zur letzten angefangenen Woche).
- Die Excel wählt die Dauer aus einer Liste: 1, 2, 3 oder 9 Wochen (Blatt *Listen*). Das ist entfallen (O38): Ein Praxissemester läuft oft länger als den Grundtakt von 9 Wochen, und beim Bearbeiten mussten Dauer und Datum zusammen passen.
- **von** liegt zwischen dem 01.01.2000 und einem Jahr ab heute (O36). Ein Tippfehler im Jahr (9999, 20026) wird so abgelehnt, statt die Anwendung zum Absturz zu bringen oder still ein falsches Jahr zu speichern.

### Noten

| Note | Bedeutung |
|---|---|
| 4 | deutlich über Erwartung |
| 3 | erfüllt |
| 2 | teilweise |
| 1 | nicht erfüllt |
| n.b. | nicht beobachtet. Zählt nicht in den Schnitt. |

### Kriterien

| Bereich | Kriterien |
|---|---|
| fachlich | Prüfblick, Code-Verständnis, Projekt-Verständnis, Auftragsklarheit, Werkzeugführung, Testverhalten, Ergebnisqualität |
| sachlich | Nachfragen, Mentoring-Aufwand, Eigeninitiative, Selbstständigkeit, Sorgfalt |
| persönlich | Interaktion im Team, Interesse über Aufgabe, Umgang mit Rückmeldung, Zusammenarbeit |

### Belegkarte

Die Belegkarte hält Beobachtungen fest, während sie passieren. Am Ende wird ausgezählt, nicht erinnert. Die Auszählung ist Teil B des Bogens. Eingetragen wird nur vom Betreuer (O19).

- **Tageskarte** für jeden Beobachtungstag in Woche 1 und 2: T1 bis T10, bei einer Woche T1 bis T5. Je Kürzel ein Kreuz, wenn es an dem Tag vorkam, keine Anzahl (O15). Das weicht bewusst von der Belegkarte ab, dort ist Mehrfachnennung erlaubt (09). Dazu ein Satz „Was ist heute aufgefallen“.
- **Wochenkarte** ab Woche 3, gleiche Kürzel je Woche, dazu ein bis zwei Sätze. Praxissemester: W3 bis W9, läuft es länger, bis zur letzten angefangenen Woche (O38), zusätzlich abgeschlossene Tickets und die Reviewbefunde F, T, A, D, S, W. Bei 3 Wochen: eine Wochenkarte W3 (O18).
  - **Gezählt** wird je Kürzel, an wie vielen Tagen der Woche es vorkam, 0 bis 5 (O40). Weil eine Wochenkarte als 5 Beobachtungstage zählt (O16), bleibt der TE-Anteil so bei höchstens 100 %.
  - **In der Anwendung:** Auf der Seite Belegkarte steht unter den Tageskarten eine zweite Tabelle W3 bis Wn mit „+ Wochenkarte“, Bearbeiten und Löschen. Zur Auswahl stehen nur Wochen, die schon begonnen haben und noch keine Karte haben, je Woche gibt es eine Karte.
  - **Tickets und Reviewbefunde** nur bei Zielgruppen mit `has_review_findings` (Praxissemester). Die Reviewbefunde stehen Woche für Woche untereinander, denn „gelesen wird die Bewegung, nicht die Summe“ (09). Vorläufig bei jeder Wochenkarte, auch W9, und D und S ohne Erklärung (O17).
- **In der Anwendung** (O24): Die Seite Belegkarte listet die Tageskarten. Über „+ Tageskarte“ legt der Betreuer eine neue an, jede lässt sich bearbeiten und löschen. Die Nummer T1, T2, … wird nicht gespeichert, sie ergibt sich aus dem Datum: die erste Karte nach Datum ist T1 (O31). Wird ein Tag nachgetragen, rücken die späteren eine Nummer weiter. Das Datum ist Pflicht, mit dem heutigen Datum vorbelegt, liegt in Woche 1 oder 2 des Praktikums, nicht in der Zukunft und nicht am Wochenende. Ab Woche 3 gilt die Wochenkarte. Montag bis Freitag, weil die Karte im Tagesabschluss ausgefüllt wird und zwei Wochen T1 bis T10 sind (09, S. 1 f.). Jede Woche des Praktikums hat genau 5 Werktage, egal an welchem Tag es beginnt, das passt zu 5 Karten je Woche. Feiertage kennt die Anwendung nicht, dort lässt sie eine Karte zu. Vor dem ersten Tag des Praktikums gibt es noch keine Tageskarte. Frühere Tage lassen sich nachtragen (O37). Je Datum gibt es höchstens eine Tageskarte, sonst zählte ein Tag doppelt.
- **Ohne Noten (Schülerpraktikum, Orientierung) nur NF, AN und KO.** Der Kurzbogen übernimmt aus der Belegkarte nur diese drei und hält fest, „was ohne Fachkenntnis beobachtbar ist“ (08, S. 6 f.). Tages- und Wochenkarte zeigen dann nur diese drei Kürzel, die anderen lehnt die Anwendung beim Speichern ab. TE-Anteil und der Hinweis „Auszählung nicht belastbar“ entfallen, weil es weder TE noch Noten gibt (O42). Welche Kürzel eine Zielgruppe hat, sagt `InternshipType::observationFields()`.
- **Beobachtungstage** = Anzahl Tageskarten + 5 × Anzahl Wochenkarten (O16).
- **Summen** je Kürzel über alle Karten, also die Zahl der Tage, an denen es angekreuzt ist. Beobachtungstage und Summen werden berechnet, nicht eingetragen.
- **TE-Anteil** = Tage mit TE ÷ Beobachtungstage. Weil TE je Tag nur angekreuzt wird (O15), liegt der Anteil höchstens bei 100 %. *Hinweis:* Über 50 % ist die Schwelle für Note 4 im Testverhalten.
- **AN je Tag** = Tage mit AN ÷ Beobachtungstage, auf 2 Stellen gerundet, also höchstens 1,00 (jeden Tag). *Hinweis für „Mentoring-Aufwand“:* kein AN = 4, unter 0,3 = 3, fast täglich = 2, ständig = 1.
- Beide Hinweise sind **Orientierungshilfen**. Die Note setzt weiterhin der Betreuer.
- **Auf der Seite Einzelnoten** steht bei jedem Kriterium, das aus der Belegkarte gespeist wird, das Kürzel mit „an x von y Tagen“, wie die Spalte „Quelle“ in der Maske (08, Teile C bis E). So lassen sich Regeln wie „TE über der Hälfte der Tage → 4“ direkt ablesen. Welches Kürzel zu welchem Kriterium gehört, steht in `criteria.observation_field` (Tabelle in 09, S. 2). SF bei Code-Verständnis steht mit „(stützend)“ dabei, zählt aber nicht als n.b. (O21). Vorgetragen wird keine Note.
- **Reviewbefunde auf der Seite Einzelnoten** (Praxissemester): Über den Kriterien stehen F, T und W je Woche, z. B. „F  W3: 4 – W4: 2 – W5: 1 → Testverhalten, Code-Verständnis“, so wie 09 sie den Kriterien zuordnet. Je Woche, weil „gelesen wird die Bewegung, nicht die Summe“. Gerechnet wird damit nichts, die Note setzt der Betreuer (10, S. 8: „In der Matrix erscheinen sie nur als Note, nicht als Zahlenreihe“). A, D und S fehlen dort, A hat kein eigenes Kriterium, D und S sind offen (O17).
- **Auszählung nicht belastbar** bei weniger als 4 Beobachtungstagen (Aufgabe S. 2, 09 S. 2). Dann zählen die Noten der Kriterien aus der Belegkarte als n.b. (O20): Nachfragen (NF), Testverhalten (TE), Mentoring-Aufwand und Selbstständigkeit (AN), Interaktion im Team (KO), Eigeninitiative (EI). Code-Verständnis nicht, SF stützt es nur (O21). Erkannt an `criteria.based_on_observations`, die Grenze 4 steht als `MIN_OBSERVATION_DAYS` in `EvaluationResult`.
  - **Gerechnet, nicht gespeichert:** Die eingetragene Note bleibt gespeichert und zählt ab dem 4. Beobachtungstag wieder. Offene Kriterien bleiben offen.
  - **Zu sehen:** neben den Beobachtungstagen auf Übersicht, Entscheidung und Belegkarte, auf der Seite Einzelnoten als Hinweis oben und „zählt als n.b.“ bei den sechs Kriterien.
  - **Praxissemester:** Dort entscheiden die Wochenkarten: Belastbar ist die Auszählung erst ab 4 Wochenkarten (09, S. 3; O20), auch wenn es schon 10 Tageskarten gibt. Die Zahl steht an der Zielgruppe (`min_weekly_cards`).

| Kürzel | Bedeutung |
|---|---|
| NF | von selbst nachgefragt |
| TE | vor der Fertigmeldung selbst getestet, Sonderfall benannt |
| AN | musste angeschoben werden |
| KO | fachlich mit Kollegen geredet |
| SF | Fehler selbst gefunden, ohne Hinweis |
| EI | ergänzt oder verbessert, ohne dass es dran stand |

### Etappen (Schülerpraktikum und Orientierung)

- Aus dem Kurzbogen (08, S. 6 f.): „Erreichte Etappen — ankreuzen, was fertig wurde“, S1 HTML-Tutorial durchgearbeitet bis S7 Kür begonnen. Die Etappen stammen aus dem Aufgabenkatalog des Schülerpraktikums (15).
- Die Etappen sind **Daten je Zielgruppe** wie die Kriterien (F8), angelegt im Seeder. Die Orientierung hat vorläufig dieselben (O41). Eine Zielgruppe ohne Etappen hat keine Seite Etappen.
- Auf der Seite **Etappen** trägt der Betreuer je Etappe den Tag ein, an dem sie fertig wurde. Leer heißt: noch nicht erreicht. Der Tag liegt im Praktikum und nicht in der Zukunft, wie bei der Tageskarte. Mit dem Tag lässt sich der Fortschritt verfolgen, der Kurzbogen hat nur Kreuze.
- Auf der Übersicht steht der Abschnitt Etappen an der Stelle der Einzelnoten, die es bei diesen Zielgruppen nicht gibt, z. B. „3 von 7 erreicht“. Bei Zielgruppen mit Noten bleibt es bei den Einzelnoten.
- Die Etappen gehen in keine Rechnung ein. Bearbeiten darf sie wie die anderen Abschnitte nur der Betreuer, solange die Bewertung in Arbeit ist.

### Eichteil und Prüfblick

- Es gibt drei eingebaute Fehler: offensichtlich, Sonderfall, unsinnige Logik. Für jeden wird erfasst, ob er gefunden wurde (ja/nein).
- **Treffer** = Anzahl „ja“. Ist keines der drei Felder ausgefüllt, bleiben Treffer und Prüfblick **leer**, nicht 0 und nicht Note 1. Ist erst ein Teil ausgefüllt, zählt das Ausgefüllte.
- **Prüfblick** = Treffer + 1, also 0 Treffer = Note 1 und 3 Treffer = Note 4
- Einen Eichteil und damit einen Prüfblick gibt es bei **allen Zielgruppen mit Noten**: Azubi-Anwärter, Festanstellung / Dual-Studium und Praxissemester (beim Praxissemester an Tag 8, PS2 bestätigt ihn). Bei **Schülerpraktikum** und **Orientierung** entfällt beides (O28). Erkannt wird das an `internship_types.has_calibration`. Das weicht bewusst von der Aufgabe (Härtefälle: „Azubi-Anwärter, der Eichteil entfällt“) und von 08 (S. 1: Eichteil nur für Festanstellung) ab, so vom Betreuer entschieden. Die Beispielzeile der Excel kommt damit wie dort auf fachlich 3,14 (O27).
- Der Betreuer kann den Prüfblick auf der Seite Eichteil und Prüfblick **überschreiben** (1–4 oder n.b.). Dann gilt seine Note. Gespeichert wird sie wie eine Einzelnote, „berechnet“ stellt zurück auf den berechneten Wert. Die Seite heißt deshalb „Eichteil und Prüfblick“. Auf der Seite Einzelnoten erscheint der Prüfblick nicht.
- Die Antworten im Eichteil bleiben änderbar, bis der Betreuer die Bewertung abschließt, auch zurück auf „noch offen“. So lassen sich Fehleingaben korrigieren. Ein Fehler, den der Praktikant erst nach der Abgabe findet, zählt nicht als gefunden, der Betreuer lässt die Antwort auf „nicht gefunden“ (O30). Gesperrt wird mit dem Abschließen (O26), nach der Endabnahme für alle (O4).
- Der Prüfblick zählt im Schnitt fachlich, bei n.b. gesamt, Noten 1 und Noten 4 im Fachlichen mit.

### Auswertung

| Wert | Regel |
|---|---|
| Schnitt je Bereich | Mittelwert der Noten des Bereichs ohne n.b., auf 2 Stellen gerundet |
| n.b. gesamt | Anzahl n.b. über alle Kriterien |
| Anzahl Noten 1 | über alle Kriterien |
| Anzahl 4 fachlich | Anzahl Note 4 im Bereich fachlich |
| **Belastbar?** | Zielgruppen ohne Noten (Schülerpraktikum, Orientierung): „entfällt“. Noch nichts eingetragen: leer. Sonst: Sind in einem Bereich mehr n.b. als erlaubt, gilt „nicht belastbar“, andernfalls „ja“. Erlaubt sind beim Praxissemester 1 n.b. je Bereich, sonst 2 (`max_not_observed_per_area`). Lauter n.b. ergeben „nicht belastbar“, die Excel bliebe hier leer. |
| **Schwelle** | Schülerpraktikum und Orientierung: „entfällt“.<br>Azubi-Anwärter: erfüllt, wenn Schnitt fachlich ≥ 3 und keine 1 im Sachlichen.<br>Festanstellung und Praxissemester: erfüllt, wenn Schnitt fachlich ≥ 3,5, mindestens eine 4 im Fachlichen, nirgends eine 1 und Schnitt persönlich ≥ 3. |
| **Vorschlag** | Schwelle erfüllt: „weiterverfolgen“. Nicht erfüllt, aber Schnitt fachlich ≥ 2,5: „offen“. Sonst: „nicht weiterverfolgen“. Bei „entfällt“ gibt es keinen Vorschlag. |

Beim Praxissemester ist eine erfüllte Schwelle eine Übernahmeempfehlung, keine Bedingung für die Bescheinigung.

**Welche Schwellenregel gilt,** steht an der Zielgruppe (`threshold_rule`): Azubi-Regel beim Azubi-Anwärter, Festanstellungs-Regel bei Festanstellung und Praxissemester, keine bei Zielgruppen ohne Noten. Der Code prüft nie den Namen. So fällt eine neue Zielgruppe nicht aus Versehen in einen Zweig, wie es in der Excel passieren kann (10, S. 6). Die Grenzwerte 3, 3,5 und 2,5 stehen als Konstanten in `EvaluationResult`.

**Anzeige von Belastbar?:** Es steht in der Matrix, zeigt aber einen Strich, solange der Betreuer die Bewertung nicht abgeschlossen hat (O26). Vorher wäre „ja“ oft verfrüht, weil noch offene Kriterien nicht als n.b. zählen. Gerechnet wird trotzdem immer, gespeichert wird nichts. Dasselbe gilt für die Schwelle in der Matrix und für Belastbar?, Schwelle, Vorschlag und „abweichend“ auf der Übersicht. Ob das Ergebnis endgültig ist, entscheidet an einer Stelle `EvaluationResult::isFinal()`. Die Seite Entscheidung zeigt die Werte schon vorher, als Vorschau für den Betreuer.

### Entscheidung

- **Seite Entscheidung:** Oben steht, was das System ausrechnet: die Auswertung, Belastbar?, die Schwelle mit ihrer Regel und hervorgehoben der Vorschlag. Sind noch Kriterien offen, steht dort „vorläufig, noch x von 15 Kriterien offen“. Darunter wählt der Betreuer seine Empfehlung. So sieht er den Vorschlag, bevor er entscheidet.
- Die **Empfehlung** (weiterverfolgen, offen, nicht weiterverfolgen) setzt der Betreuer von Hand. Der Vorschlag ist keine Entscheidung. „offen“ heißt als Empfehlung noch nicht entschieden und wird nicht gespeichert, die Empfehlung bleibt leer. Zum Abschließen muss der Betreuer weiterverfolgen oder nicht weiterverfolgen wählen (O32).
- **Begründung:** Pflicht, sobald eine Empfehlung gewählt ist, auch wenn sie dem Vorschlag folgt (O5). Zwei Sätze, einer zur Substanz, einer zum Verhalten (08, S. 6).
- **Zielgruppen ohne Noten (O39):** keine Empfehlung. Statt der Begründung trägt der Betreuer die Beobachtung ein, drei Sätze: Interesse, Auffassungsvermögen, Auffälligkeiten (08, S. 7). Sie steht im selben Feld und ist zum Abschließen Pflicht. Der Leiter sieht bei der Endabnahme die Beobachtung und die Antworten des Kurzbogens (O42).
- **Kurzbogen (O42):** Bei Zielgruppen ohne Noten steht auf der Seite Entscheidung der Kurzbogen aus 08 (S. 6 f.): AN, KO und NF aus der Belegkarte (berechnet), vier Fragen zur Beobachtung (selbst getippt: durchgehend, überwiegend, kaum · nachgefragt, wenn es hing: ja, nur auf Ansprache, nein · ausprobiert, was nicht in der Aufgabe stand: ja, nein · KI-Nutzung: nein, ja, bei ja „umgeschwenkt auf“ als Text) und darunter die Beobachtung. Die Fragen sind ohne „er“ gestellt. Beim Speichern darf jede Antwort noch offen sein, zum Abschließen sind die vier Fragen Pflicht (entschieden 11.11.). „Umgeschwenkt auf“ ist nur Pflicht, wenn KI-Nutzung festgestellt wurde. Der Leiter sieht die Antworten bei der Endabnahme. Nach dem Abschließen stehen sie mit der Beobachtung auch auf der Übersicht unter „Auswertung“, so bleiben sie nach dem Freigeben sichtbar.
- **Abweichung**: Die Empfehlung unterscheidet sich vom Vorschlag. Das ist erlaubt, muss aber in der Begründung erklärt werden.
- **Ablauf (O26):** in Arbeit → zur Prüfung (Betreuer hat abgeschlossen, für ihn gesperrt) → freigegeben (Leiter, Endabnahme, für alle gesperrt). Beide Daten setzt die Anwendung beim Klick. Die Übersicht zeigt den Stand.
- **Endabnahme am**: Datum der Freigabe. Der Leiter gibt auf der Übersicht frei. Dort sieht er Empfehlung und Begründung des Betreuers. Ein Feld zum Eintragen gibt es nicht.

### Härtefälle

Die Liste „Härten“ aus der Aufgabe. So verhält sich die Anwendung, in Tests und im Browser geprüft (04.11.). Keiner der Fälle führt zu einer weißen Seite oder einem Serverfehler.

| # | Härtefall | Verhalten | Tests |
|---|---|---|---|
| 1 | Praktikant angelegt, keine einzige Note | Schnitte, Belastbar?, Schwelle und Vorschlag zeigen „–“. Die Seite Entscheidung sagt „vorläufig: noch 15 von 15 Kriterien offen“. Abschließen erst nach der Warnung „Noch 15 von 15 Kriterien offen.“ | `EvaluationResultTest`, `SubmitEvaluationTest` |
| 2 | Alle Noten auf n.b. | Schnitte leer, n.b. gesamt 15, nicht belastbar. Schwelle und Vorschlag „–“, weil es keinen Schnitt fachlich gibt. Abschließen erst nach der Warnung je Bereich. | `EvaluationResultTest` |
| 3 | Praxissemester mit zwei n.b. in einem Bereich | Beim Praxissemester nicht belastbar (1 je Bereich erlaubt), bei Festanstellung belastbar (2 erlaubt). Die Grenze steht an der Zielgruppe (`max_not_observed_per_area`). | `EvaluationResultTest` |
| 4 | Null Beobachtungstage, aber Kürzel eingetragen | Kann es nicht geben: Kürzel stehen nur auf einer Tageskarte, und jede Tageskarte ist ein Beobachtungstag. Ohne Tageskarte: 0 Beobachtungstage, TE-Anteil und AN je Tag „–“ statt einer Division durch 0. | `EvaluationResultTest`, `DailyCardPagesTest` |
| 5 | Schülerpraktikum oder Orientierung | Schwelle und Belastbar? „entfällt“, Schnitte leer. Eichteil und Prüfblick „entfällt für diese Zielgruppe“, ohne Link. An der Stelle der Einzelnoten stehen die Etappen (O41), bei einer Zielgruppe ohne Etappen „Einzelnoten: entfällt“. Direkt aufgerufen: „Nicht gefunden“. Eine Empfehlung gibt es nicht, abgeschlossen wird mit der Beobachtung (O39) und den vier Fragen des Kurzbogens (O42). Nach dem Abschließen stehen beide auf der Übersicht. | `UngradedInternshipTypeTest`, `CalibrationPagesTest`, `ProgressPageTest` |
| 6 | Azubi-Anwärter | Bewusst anders als in der Aufgabe (O28): Der Azubi-Anwärter hat einen Eichteil, fachlich zählen sieben Kriterien. Sechsmal 3 und Prüfblick 2 ergeben fachlich 2,86, die Azubi-Regel ist dann nicht erfüllt. | `EvaluationResultTest`, `DataModelTest` |
| 7 | Empfehlung weicht vom Vorschlag ab | Erlaubt. Nach dem Abschließen steht „abweichend“ auf der Übersicht und im Kasten Endabnahme des Leiters. | `EvaluationResultTest`, `FinalOutcomeDisplayTest` |
| 8 | Zielgruppe nachträglich geändert, nachdem Noten gesetzt sind | Gerechnet wird sofort mit der neuen Zielgruppe und ihrer Schwellenregel, die Noten bleiben gespeichert. Hat die neue Zielgruppe keine Noten, sagt die Meldung, dass sie nicht mehr zählen. Nach dem Abschließen lässt sich die Zielgruppe nicht mehr ändern. Erreichte Etappen bleiben ebenso gespeichert und zählen nur bei Zielgruppen mit Etappen. Wird aus einer Zielgruppe ohne Noten eine mit Noten, haben die bisherigen Karten TE, SF und EI auf 0, weil sie nicht erfasst wurden. Der TE-Anteil fällt dann zu niedrig aus. | `UpdateInternTest` |
| 9 | Zweiter Testnutzer öffnet einen fremden Bogen | „Kein Zugriff“ (403) auf Deutsch, mit Link zur Übersicht. In seiner Liste steht der fremde Praktikant gar nicht. Eine fremde Tageskarte unter der eigenen Adresse: „Nicht gefunden“ (404). | `ForeignEvaluationAccessTest`, `InternVisibilityTest`, `DailyCardPagesTest`, `ErrorPagesTest` |

---

## 6. Datenmodell

Das vollständige Diagramm (Krähenfuß-Notation) liegt in [`datenmodell.drawio`](datenmodell.drawio).

| Entity | Inhalt | Beziehungen |
|---|---|---|
| **BENUTZER** | Name, E-Mail | gehört zu genau 1 Abteilung, betreut 0..n Praktikanten, leitet 0..1 Abteilung |
| **ABTEILUNG** | Name, Leiter (eindeutig) | hat 1..n Mitglieder |
| **ZIELGRUPPE** | Name, wird benotet?, Schwellenregel, n.b.-Grenze je Bereich, Eichteil?, Reviewbefunde?, Mindestzahl Wochenkarten, Mindestdauer | ordnet 0..n Praktikanten ein, hat 0..n Etappen |
| **PRAKTIKANT** | Kopfdaten mit von und bis, die Dauer wird daraus berechnet | hat 1 Betreuer und 1 Zielgruppe, erhält 0..1 Bewertung |
| **BEWERTUNG** | Eichteil, Entscheidung, Kurzbogen (ohne Noten), abgeleitete Werte (darunter die Belegkarte) | gehört zu genau 1 Praktikanten, enthält 0..n Einzelnoten, 0..n Tageskarten, 0..n Wochenkarten und 0..n erreichte Etappen |
| **KRITERIUM** | Bereich, Bezeichnung, Reihenfolge, berechnet?, aktiv | wird in 0..n Einzelnoten bewertet |
| **EINZELNOTE** | Note 1–4 oder n.b. | je Bewertung und Kriterium höchstens einmal |
| **ETAPPE** | Kürzel (S1–S7), Bezeichnung, Reihenfolge | gehört zu genau 1 Zielgruppe, wird in 0..n Bewertungen erreicht |
| **ERREICHTE ETAPPE** | Tag, an dem die Etappe erreicht wurde | je Bewertung und Etappe höchstens einmal. Keine Zeile heißt: nicht erreicht |
| **TAGESKARTE** | Tag (T1–T10), Datum, Anzahl NF, TE, AN, KO, SF, EI, ein Satz | gehört zu genau 1 Bewertung, je Tag höchstens einmal |
| **WOCHENKARTE** | Woche (ab W3), je Kürzel 0 bis 5 Tage, ein bis zwei Sätze, beim Praxissemester Tickets und Reviewbefunde | gehört zu genau 1 Bewertung, je Woche höchstens einmal |

Abgeleitete Werte (im Diagramm `/name`) werden berechnet und nicht eingegeben. Kriterien werden deaktiviert, nie gelöscht, damit alte Bewertungen vollständig bleiben.

### Namen im Code

Der Code ist durchgehend englisch benannt (Laravel-Konvention): Tabellen, Spalten, Klassen und gespeicherte Werte. Deutsch erscheint nur in der Oberfläche, z. B. über `label()` der Enums. Kommentare dürfen deutsch sein.

| Datenmodell | Tabelle | Wichtige Spalten |
|---|---|---|
| BENUTZER | `users` | `department_id` |
| ABTEILUNG | `departments` | `head_id` (Leiter) |
| ZIELGRUPPE | `internship_types` | `is_graded` (wird benotet), `threshold_rule` (Schwellenregel), `max_not_observed_per_area`, `has_calibration` (Eichteil), `has_review_findings` (Tickets und Reviewbefunde je Wochenkarte), `min_weekly_cards` (ab so vielen Wochenkarten ist die Auszählung belastbar), `min_weeks` (Mindestdauer in Wochen, leer: keine) |
| PRAKTIKANT | `interns` | `first_name`, `last_name`, `start_date` (von), `end_date` (bis), `tasks`, `tool`, `mentor_id` (Betreuer) |
| BEWERTUNG | `evaluations` | Eichteil: `found_error_obvious`, `found_error_edge_case`, `found_error_illogical` · Entscheidung: `recommendation`, `justification`, `final_review_date` (Endabnahme) · Kurzbogen ohne Noten (O42): `self_typing` (selbst getippt), `asked_when_stuck` (nachgefragt, wenn es hing), `tried_beyond_task` (ausprobiert), `ai_use_detected` (KI-Nutzung), `ai_switched_to` (umgeschwenkt auf) · Ablauf: `status`, `submitted_at` (abgeschlossen am) |
| KRITERIUM | `criteria` | `area`, `name`, `sort_order`, `is_calculated`, `based_on_observations` (Note kommt aus der Belegkarte, O20), `observation_field` (zugehöriges Kürzel der Tageskarte, wird angezeigt), `active` |
| EINZELNOTE | `scores` | `grade`, `not_observed` |
| ETAPPE | `milestones` | `internship_type_id` (Zielgruppe), `code` (S1, S2, …), `name`, `sort_order`. Eindeutig: (Zielgruppe, Kürzel) |
| ERREICHTE ETAPPE | `evaluation_milestone` | `evaluation_id`, `milestone_id`, `reached_on` (erreicht am). Schlüssel: (Bewertung, Etappe) |
| TAGESKARTE | `daily_cards` | `observed_on` (Datum, daraus die Nummer T1, T2, …), `asked_unprompted_count` (NF), `self_tested_count` (TE), `needed_push_count` (AN), `talked_to_colleagues_count` (KO), `found_own_errors_count` (SF), `extra_initiative_count` (EI), `note` (was aufgefallen ist) |
| WOCHENKARTE | `weekly_cards` | `week` (3 heißt W3), die sechs Kürzel wie bei der Tageskarte, aber 0 bis 5 Tage, `note`, `closed_tickets_count` (Tickets), `review_f_count` bis `review_w_count` (Reviewbefunde F, T, A, D, S, W). Eindeutig: (Bogen, Woche) |

Festgelegte Werte (Enums in `app/Enums`). Enums heißen nach Model und Attribut, z. B. `CriterionArea` für `criteria.area`:

| Fachbegriff | Enum | Gespeicherter Wert |
|---|---|---|
| Bereich fachlich | `CriterionArea::Technical` | `technical` |
| Bereich sachlich | `CriterionArea::WorkHabits` | `work_habits` |
| Bereich persönlich | `CriterionArea::Personal` | `personal` |
| Empfehlung weiterverfolgen | `EvaluationRecommendation::Pursue` | `pursue` |
| Vorschlag offen (nur berechnet; als Empfehlung bleibt „offen“ leer, O32) | `EvaluationRecommendation::Open` | – |
| Empfehlung nicht weiterverfolgen | `EvaluationRecommendation::DoNotPursue` | `do_not_pursue` |
| Stand in Arbeit | `EvaluationStatus::InProgress` | `in_progress` |
| Stand zur Prüfung | `EvaluationStatus::Submitted` | `submitted` |
| Stand freigegeben | `EvaluationStatus::Approved` | `approved` |
| Schwellenregel Azubi-Anwärter | `InternshipTypeThresholdRule::Apprentice` | `apprentice` |
| Schwellenregel Festanstellung (auch Praxissemester) | `InternshipTypeThresholdRule::Employment` | `employment` |

**Abweichung vom Diagramm:** `users.department_id` ist in der Datenbank leer erlaubt, obwohl jeder Benutzer zu genau einer Abteilung gehört. Grund: Benutzer und Abteilung verweisen gegenseitig aufeinander (`department_id` und `head_id`). Eine Abteilung braucht einen bestehenden Benutzer als Leiter, also muss eine der beiden Spalten zunächst leer sein dürfen. Die Regel prüft die Anwendung.

---

## 7. Technik

### Eingesetzte Werkzeuge

| Name | Version | Beschreibung |
|---|---|---|
| PHP | 8.5 | Programmiersprache der Anwendung. |
| Laravel | 13.38 | PHP-Framework. Enthält Datenbankzugriff (Eloquent), Migrations, Seeder, Routing, Anmeldung und Validierung. |
| MySQL | 26.10 | Datenbankserver, näher an dem, was in den Projekten läuft. Bis 16.11. lief die Anwendung mit SQLite. Gewechselt wurde nur über die `.env`, weil der Code nur Eloquent und Migrationen nutzt und kein eigenes SQL. Die Tests laufen weiter mit SQLite im Arbeitsspeicher (`phpunit.xml`), so braucht es für die Tests keinen Server. Am 16.11. liefen Migrationen, Seeder und alle Tests einmal gegen MySQL 8.0, alle grün. |
| Frontend | Blade (Laravel 13), Tailwind CSS 4 | Seiten werden mit Blade-Templates auf dem Server erzeugt. Gestaltet wird mit Tailwind-Klassen, der Grundstil für Formulare und Tabellen steht einmal in `resources/css/app.css`. JavaScript nur für Kleinigkeiten, z. B. das Ein- und Ausblenden von „bis“. |
| Vite / npm | Vite 8 | Baut das CSS. Beim Entwickeln läuft `npm run dev` neben `php artisan serve` (oder beides mit `composer run dev`), sonst einmal `npm run build`. |
| Pest | 4.7 | Testframework auf Basis von PHPUnit 12.5 (`php artisan test`). Neue Tests in Pest, die bestehenden PHPUnit-Testklassen laufen weiter. Die Tests laufen in einer eigenen In-Memory-Datenbank. |
| Laravel Pint | 1.32 | Formatiert den PHP-Code automatisch nach dem Laravel-Stil. |
| Composer | 2.x | Paketverwaltung für PHP. Installiert Laravel und alle Abhängigkeiten (`composer.json`, `composer.lock`). |
| Artisan | Laravel 13 | Kommandozeile von Laravel, z. B. für Migrations (`migrate`), Code-Gerüste (`make:model`) und den lokalen Server (`serve`). |
| Tinker | 3.0 | Interaktive PHP-Konsole im Kontext der Anwendung. |

### Rund um das Projekt

| Name | Version | Beschreibung |
|---|---|---|
| Git / GitHub | – | Versionsverwaltung, Repository `vinny1303/intern-review` |
| draw.io | – | Erstellung des Datenmodells (`docs/datenmodell.drawio`) |
| Markdown | – | Dokumentation, z. B. dieses Konzept (`docs/konzept.md`) |
| MySQL Workbench | – | Anzeige und Prüfung der MySQL-Datenbank (bis 16.11. Letos für SQLite) |
| Windows / PowerShell | – | Entwicklungsumgebung |

Wegen der späteren Integration in die Plattform gilt:

- Anmeldung und Benutzer werden von der Plattform kommen. Deshalb bleibt der Login bewusst einfach und austauschbar.
- Die Berechnungen aus Kapitel 5 liegen gebündelt an einer Stelle, in der Klasse `App\Services\EvaluationResult`, und nicht verteilt in Controllern oder Views. So lassen sie sich mitnehmen und testen. Die Klasse rechnet bei jedem Aufruf aus den gespeicherten Noten und speichert selbst nichts.

---

## 8. Offene Punkte

| Nr | Frage | Antwort / Status |
|---|---|---|
| O1 | Der Bogen soll für Praxissemester 3 mal geführt werden, mit einer Zwischenbewertung. | offen. Laut Aufgabe optional (Kür: „Mehrere Fassungen eines Bogens je Praktikant“). Die Matrix nimmt nur die Endfassung |
| O2 | Wer legt Praktikanten an, der Betreuer selbst? | Der Abteilungsleiter legt Praktikanten an |
| O3 | Darf der Abteilungsleiter Bewertungen nur ansehen oder auch bearbeiten? | nur ansehen. Bearbeiten nur dort, wo er selbst Betreuer ist |
| O4 | Ist eine Bewertung nach der Endabnahme gesperrt? | ja, dann gesperrt |
| O5 | Ist die Begründung immer Pflicht oder nur bei Abweichung von Empfehlung und Vorschlag? | Begründung ist immer Pflicht |
| O6 | Eichteil und daraus folgend Prüfblick bei Schülerpraktikum und Orientierung: bleibt also leer? Und wann bleibt der Eichteil sonst leer? | ja, Schülerpraktikum und Orientierung haben weder Eichteil noch Prüfblick. Wer sonst einen Eichteil hat, regelt O28 |
| O7 | Was passiert, wenn der Betreuer nach der Bewertung wechselt? Ohne `verfasser_id` ist dann nicht mehr sichtbar, wer bewertet hat. | nach der Bewertung ist Praktikant gesperrt |
| ~~O8~~ | ~~Was bedeuten die Kürzel NF, TE, AN, KO, SF und EI? (aus der Doku übernehmen)~~ | gestrichen |
| ~~O9~~ | ~~Unstimmigkeit in der Excel: Die Anleitung nennt **vier** Zielgruppen, das Blatt *Listen* enthält **fünf**.~~ | gestrichen |
| ~~O10~~ | ~~Unstimmigkeit in der Excel: Die Formeln prüfen auf „Festanstellung“, in der Liste steht „Festanstellung / Dual-Studium“. Die Anwendung ordnet die Regeln je Zielgruppe ausdrücklich zu.~~ | gestrichen |
| O11 | Darf jeder Benutzer Betreuer sein? Wenn ja, bietet die Auswahl beim Anlegen eines Praktikanten alle Benutzer der Abteilung an. Wenn nein, braucht es ein Feld `benutzer.ist_betreuer` (ja/nein). Keine Rollen-Spalte, weil eine Person zugleich Betreuer und Abteilungsleiter sein kann. | Abteilungsleiter kann Betreuer sein |
| ~~O12~~ | ~~Darf ein Abteilungsleiter zugleich Betreuer sein? Ändert das Datenmodell nicht, nur eine Prüfung beim Zuweisen des Betreuers.~~ | gestrichen |
| O15 | TE ist mehrmals am Tag erlaubt. Zählt für den TE-Anteil die Summe der Striche oder die Zahl der Tage mit TE? Mit der Summe kann der Anteil über 100 % liegen. | entschieden (Betreuer, 04.11.): **Jedes** Kürzel wird je Tag nur angekreuzt (ja oder nein), nicht gezählt, auch wenn die Belegkarte (09) Mehrfachnennung erlaubt. Die Summe eines Kürzels ist damit die Zahl der Tage, an denen es vorkam. TE-Anteil = Tage mit TE ÷ Beobachtungstage (höchstens 100 %), AN je Tag = Tage mit AN ÷ Beobachtungstage (höchstens 1,00). So stimmen die Formeln der Excel und die Regel der Maske („TE über der Hälfte der Tage“) überein. Nicht angekreuzt heißt nein, ein eigenes n.b. braucht es nicht (Belegkarte: „Nichts gesehen heißt: kein Kreuz“) |
| O16 | Wie gehen die Wochenkarten in die Beobachtungstage ein? | eine Wochenkarte = 5 Beobachtungstage |
| O17 | Reviewbefunde: Was bedeuten D und S (steht in Dokument 26, das fehlt)? Heißen F Fehler und T Test, ausgeschrieben sind sie nirgends? „A nach Aufbau“: Ein Kriterium „Aufbau“ gibt es nicht, wohin gehört A? Warum hat die Tabelle nur W3 bis W8 statt W3 bis W9? | offen. Vorläufig so gebaut: Reviewbefunde bei jeder Wochenkarte, auch W9, D und S nur als Buchstaben. Auf der Seite Einzelnoten stehen nur F, T und W mit ihren Kriterien |
| O18 | 3 Wochen sind 15 Tage, die Tageskarte hat aber nur T1 bis T10. | 10 Tageskarten und eine Wochenkarte |
| O19 | Die Belegkarte sagt „alle im Raum tragen ein“. Wer trägt in der Anwendung ein? | nur der Betreuer |
| O20 | Unter 4 Beobachtungstagen (Praxissemester: 4 Wochenkarten) ist die Auszählung nicht belastbar. Setzt die Anwendung n.b. selbst? | ja, die Anwendung setzt n.b. Gerechnet, nicht gespeichert: Die Noten der Kriterien aus der Belegkarte zählen als n.b., solange es weniger als 4 Beobachtungstage gibt (Kapitel 5, Belegkarte). Beim Praxissemester vorerst auch Tageskarten. So umgesetzt |
| O21 | Ist die Auszählung nicht belastbar, werden dann auch die Noten n.b., die aus der Belegkarte kommen (Nachfragen, Testverhalten, Mentoring-Aufwand, Selbstständigkeit, Interaktion im Team, Eigeninitiative)? Oder setzt sie weiter der Betreuer? | vorläufig so gebaut (05.11., nach 09 S. 2): alle sechs Noten aus der Tabelle in 09 zählen als n.b., Code-Verständnis nicht. Der Betreuer will sich Idee und Ablauf noch einmal ansehen (09.11.). Zu klären: 09 S. 3 sagt beim Praxissemester „n.b. in Teil B“, also in der Auszählung, und 08 S. 1 sagt „Jede Note hat eine Quelle in Teil A oder B — wo keine Quelle steht, wird n.b. eingetragen“. Danach würden nur die Noten n.b., deren einzige Quelle die Belegkarte ist (Mentoring-Aufwand, Eigeninitiative, Interaktion im Team) |
| O22 | Zeitraum: von–bis nur beim Praxissemester, sonst feste Dauer? Und was, wenn ein Praxissemester länger als den Grundtakt von 9 Wochen läuft? | entschieden, am 09.11. durch O38 geändert: von und bis bei allen Zielgruppen, die Dauer wird daraus berechnet. Läuft ein Praxissemester länger als 9 Wochen, gibt es Wochenkarten bis zur letzten Woche (Kapitel 5, Zeitraum) |
| O23 | Praxissemester: 10 Tageskarten (T1 bis T10), danach 7 Wochenkarten (W3 bis W9)? | ja |
| O24 | Wie funktionieren Tages- und Wochenkarten in der Anwendung? Idee: Auf der Belegkarte fügt man eine Tageskarte oder Wochenkarte hinzu. | Tages- und Wochenkarten so gebaut (Kapitel 5, Belegkarte) |
| O25 | Die Schwelle bleibt ohne Zielgruppe leer. Ist die Zielgruppe also optional? | nein, die Zielgruppe ist Pflicht (nicht nullable) |
| O26 | Wer macht die Endabnahme? Laut Bewertungsmaske schlägt der Betreuer vor (Bewertungsvorschlag) und der Abteilungsleiter nimmt ab (Endabnahme, „Die Abteilungsleitung gibt frei“). Im jetzigen Stand der Anwendung trägt der Betreuer das Datum der Endabnahme selbst ein (Seite Entscheidung, Feld „Endabnahme am“). | entschieden: **in Arbeit** → Betreuer klickt „Bewertung abschließen“ (Datum setzt die Anwendung; Empfehlung und Begründung sind Pflicht, bei offenen Kriterien oder „nicht belastbar“ kommt eine Warnung mit „Trotzdem abschließen“) → **zur Prüfung**, für den Betreuer gesperrt → Leiter klickt „Freigeben“ (Endabnahme, Datum setzt die Anwendung) → **freigegeben**, für alle gesperrt (O4). Zurückgeben durch den Leiter vorerst nicht. Ist der Leiter selbst Betreuer (O11), macht er beide Schritte |
| O27 | Die Beispielzeile der Excel ist ein Azubi-Anwärter, hat aber einen ausgefüllten Eichteil. Die Excel rechnet deshalb den Prüfblick 3 mit ein: fachlich 3,14. Nach den Regeln gibt es beim Azubi-Anwärter keinen Eichteil: fachlich 3,17. Welcher Wert gilt beim Nachrechnen? | entschieden mit O28: Auch der Azubi-Anwärter hat einen Eichteil, die Beispielzeile kommt wie in der Excel auf 3,14 |
| O28 | Für wen gilt der Prüfblick? In 08 steht oben (S. 1): Eichteil nur für Festanstellung / Dual-Studium. Weiter unten (Teil C, S. 4) steht aber: Prüfblick für Festanstellung und Praxissemester Alle Zielgruppen: Festanstellung / Dual-Studium auf jeden Fall (steht überall) Praxissemester unklar (siehe oben) · Azubi-Anwärter nicht · Schülerpraktikum und Orientierung nicht (keine Noten) Was steht beim Azubi-Anwärter im Prüfblick? 08 sagt n.b., 10 sagt leer. Mit n.b. hat jeder Azubi-Anwärter ein n.b. mehr: bei „n.b. gesamt“ und bei „Belastbar?“. | entschieden (Betreuer, 04.11., Hinweis: S08, S10): Eichteil und Prüfblick für alle Zielgruppen mit Noten, also auch den Azubi-Anwärter. Schülerpraktikum und Orientierung ohne Eichteil und ohne Prüfblick. Damit steht beim Azubi-Anwärter im Prüfblick weder n.b. noch leer, er wird wie bei den anderen aus dem Eichteil berechnet. So umgesetzt |
| O29 | Was zeigt die Schwelle bei Festanstellung / Dual-Studium und Praxissemester, wenn es keinen Schnitt persönlich gibt? Die Regel verlangt persönlich ≥ 3 (Aufgabe S. 3, 08 S. 6). Fall 1: Der Bogen ist noch nicht fertig. Fall 2: Im Persönlichen ist alles n.b. | entschieden (05.11., bestätigt 09.11.): „nicht erfüllt“. Solange der Bogen in Arbeit ist, ist die Schwelle ohnehin nur eine Vorschau. Steht am Ende im Persönlichen nur n.b., bleibt sie nicht erfüllt. Bewusst anders als die Excel, die wegen `"" >= 3` „erfüllt“ zeigt. So umgesetzt |
| O30 | Zählt ein Fehler, den der Praktikant erst nach der Abgabe des Eichteils findet, noch für den Prüfblick? Oder ist das ein SF („Fehler selbst gefunden“) auf der Belegkarte? Laut Maske wird der Eichteil mit Datum und „Dauer bis Abgabe“ erfasst. Soll es erfasst werden? | entschieden (11.11.): Es bleibt so. Der Eichteil bleibt bis zum Abschließen änderbar, damit sich Fehleingaben korrigieren lassen. Ein Fehler, der erst nach der Abgabe gefunden wird, zählt nicht als gefunden, der Betreuer lässt die Antwort auf „nicht gefunden“. Datum und „Dauer bis Abgabe“ erfasst die Anwendung nicht. So umgesetzt |
| O31 | Folgt die Nummer der Tageskarte (T1, T2, …) dem Datum oder der Reihenfolge des Anlegens? | entschieden (am 04.11. geändert): Die Nummer folgt dem Datum und wird nicht gespeichert. Sie ist der Platz der Karte in der Liste nach Datum. Wird ein Tag nachgetragen oder eine Karte gelöscht, verschieben sich die späteren Nummern. Vorher galt die Reihenfolge des Anlegens, dabei konnten Nummer und Datum auseinanderlaufen |
| O32 | Was bedeutet die Empfehlung „offen“ in der Praxis, und was passiert danach mit dem Praktikanten (z. B. ein zweites Gespräch, später neu entscheiden)? Die Unterlagen nennen nur die Regel für den Vorschlag: Schwelle nicht erfüllt, fachlich aber mindestens 2,5 (10, S. 5). Das kann bei jeder Zielgruppe mit Noten vorkommen. | entschieden (04.11.): „offen“ heißt noch nicht entschieden. Als Empfehlung ist es der leere Wert und wird nicht gespeichert, zum Abschließen braucht es weiterverfolgen oder nicht weiterverfolgen. Als Vorschlag bleibt „offen“ der Grenzfall, in dem der Betreuer entscheidet. Folgt er dann einer Seite, steht wie in der Aufgabe „abweichend“. So umgesetzt |
| O33 | Aktuell wird in Fachlich (Anzahl 4 im Fachlichen) das Prüfblickergebnis mit einbezogen | geklärt durch die Unterlagen: Der Prüfblick ist eines der sieben fachlichen Kriterien, und „Anzahl Noten 4 im Fachlichen“ zählt „nur die sieben fachlichen“ (Aufgabe; 10, Fachlich W–AC; 08, „sechs statt sieben“ ohne Prüfblick). So umgesetzt. Folge: Ein Prüfblick 4 allein erfüllt „mindestens eine 4 im Fachlichen“ |
| O35 | Soll Aufgaben wirklich in Matrix stehen ------ Die Aufgabe nennt Aufgabe(n) ausdrücklich als Spalte der Matrix (Abschnitt 6). Als Freitext kann sie lang werden und macht die Vergleichstabelle unübersichtlich. Muss sie in der Matrix stehen, oder reichen die Kopfdaten auf der Übersicht des Praktikanten? | entschieden (Betreuer, 05.11.): nicht in der Matrix. Aufgabe(n) steht in den Kopfdaten auf der Übersicht des Praktikanten. Bewusste Abweichung von der Aufgabe (Abschnitt 6) |
| O36 | Grenzen beim Zeitraum: Wie weit im Voraus wird ein Praktikum angelegt, und wie lang darf ein Praxissemester höchstens sein? Ohne Grenze ging ein Start im Jahr 9999 durch und legte Dashboard und Matrix lahm. | entschieden: von ab 01.01.2000 und höchstens ein Jahr ab heute, bis höchstens sechs Monate nach „von“ (nicht nach heute). Seit O38 für alle Zielgruppen. So umgesetzt |
| O37 | Wann darf eine Tageskarte angelegt werden? Nur am Tag selbst, oder auch nachträglich für frühere Tage, an denen sie vergessen wurde? Und für Tage in der Zukunft? Zurzeit geht jeder Tag im Praktikum, auch morgen. Je Tag gibt es schon jetzt höchstens eine Karte. | entschieden: heute und frühere Tage im Praktikum (nachtragen erlaubt), keine Tage in der Zukunft |
| O38 | Dauer und von/bis werden getrennt gewählt. Das wird vor allem beim Bearbeiten umständlich, besonders wenn es schon Karten gibt. | entschieden (09.11.): Die Dauer wird bei keiner Zielgruppe mehr gewählt. Eingetragen und gespeichert werden nur von und bis, die Dauer in Wochen wird für die Anzeige berechnet (angefangene Wochen), ebenso die Höchstzahl der Tageskarten und die Wochen mit Wochenkarte. Keine Mindestdauer, höchstens sechs Monate (O36). Nachtrag 11.11.: Ein Praxissemester über 4 Wochen konnte nie die 4 Wochenkarten erreichen, die Auszählung blieb für immer nicht belastbar. Deshalb doch eine Mindestdauer je Zielgruppe (`min_weeks`), beim Praxissemester 9 Wochen wie in 10, S. 7 und 08, S. 1. Die anderen Zielgruppen haben keine. Die Tabelle der Dauern und `requires_end_date` sind entfallen. Beim Bearbeiten prüft die Anwendung weiter, dass vorhandene Tages- und Wochenkarten in den neuen Zeitraum passen (F2). So umgesetzt |
| O39 | Schülerpraktikum und Orientierung: Laut 08 (S. 6 f.) und 10 (Nachtrag 28.09.) gibt es dort keine Noten und **keine Empfehlung**. Stattdessen gibt es einen Kurzbogen: erreichte Etappen S1 bis S7, AN, KO und NF aus der Belegkarte, drei Fragen zur Beobachtung und drei Sätze Freitext. Die Anwendung verlangt zum Abschließen bei jeder Zielgruppe Empfehlung und Begründung. Soll die Empfehlung bei Zielgruppen ohne Noten entfallen? Und soll der Kurzbogen in die Anwendung? | entschieden (04.11., nach 08 und 10): Bei Zielgruppen ohne Noten gibt es keine Empfehlung. Statt der Begründung trägt der Betreuer die Beobachtung ein, drei Sätze wie im Kurzbogen, zum Abschließen Pflicht. Den übrigen Kurzbogen (Etappen S1 bis S7, Fragen zur Beobachtung) bildet der Prototyp vorerst nicht ab (Kapitel 3). So umgesetzt. Idee dazu (10.11.): eine Fortschrittsseite mit den Etappen, siehe O41 und O42 |
| O40 | Wochenkarte: 09 sagt „je Woche gezählt statt je Tag“. Wie wird gezählt, nachdem die Tageskarte nur noch Häkchen hat (O15)? Und wer bekommt Tickets und Reviewbefunde? | entschieden (05.11.): je Kürzel die Zahl der Tage der Woche, 0 bis 5. Tickets und Reviewbefunde vorläufig nur beim Praxissemester, wie in 09. So umgesetzt. Am 10.11. bestätigt: kein Raster mit einer Zeile je Wochentag und Häkchen. Die Wochenkarte gibt es, weil eine Karte je Tag über viele Wochen „aus dem Gedächtnis nachgeschrieben“ wird, gefüllt wird sie im Wochengespräch am Freitag, „je Woche gezählt statt je Tag“ (09, S. 3) |
| O41 | Idee (10.11.): Für Zielgruppen ohne Noten eine Fortschrittsseite, auf der der Betreuer die erreichten Etappen abhakt (Kurzbogen, 08 S. 6 f.: S1 HTML-Tutorial bis S7 Kür begonnen). Gilt die Seite auch für die Orientierung? Die Etappen S1 bis S7 stammen aus dem Aufgabenkatalog des Schülerpraktikums (15). Die Orientierung hat einen eigenen Fahrplan (29), beide Dokumente liegen nicht vor. Laut 10 (Nachtrag 28.09.) verhält sie sich „genau wie das Schülerpraktikum: Kurzbogen“. Gelten dieselben Etappen oder andere? | offen, Frage an den Betreuer. Vorläufig gebaut (10.11.): Die Etappen sind Daten je Zielgruppe wie die Kriterien (F8), die Orientierung hat dieselben S1 bis S7. Andere Etappen für die Orientierung wären nur andere Zeilen im Seeder (Kapitel 5, Etappen) |
| O42 | Kommt der ganze Kurzbogen in die Anwendung oder nur der Fortschrittsteil (die Etappen)? Zum ganzen Bogen gehören noch AN, KO und NF aus der Belegkarte, vier Fragen zur Beobachtung (selbst getippt, nachgefragt, ausprobiert, KI-Nutzung) und drei Sätze Freitext. | offen, Frage an den Betreuer. Die drei Sätze gibt es seit O39 schon, AN, KO und NF rechnet die Anwendung schon aus. Vorläufig gebaut (10.11.): die Etappen mit dem Tag, an dem sie erreicht wurde, und auf der Belegkarte nur NF, AN und KO (Kapitel 5, Belegkarte). Die Fragen zur Beobachtung stehen auf der Seite Entscheidung (Kapitel 5, Entscheidung). Damit kommt der ganze Kurzbogen in die Anwendung. Zum Abschließen sind die Fragen Pflicht, „umgeschwenkt auf“ nur bei KI-Nutzung (11.11.) |

O13 und O14 sind nicht mehr vergeben (am 26.10. gestrichen). O8, O9, O10 und O12 sind am 28.10. gestrichen, sie werden nicht mehr gebraucht. O34 ist am 09.11. gestrichen, die Frage ist mit O18, O23 und O40 beantwortet. Nummern werden nie neu vergeben, damit Verweise im Code und im Arbeitsjournal stimmen.

## 9. Nächste Schritte


## Zeigenplan

Zehn Zeilen woran zeigen, dass es funktioniert
| Nr | Was wird gezeigt | Fall | Erwartet | Nachweis |
| --- | --- | --- | --- | --- |
| 1 | n.b zählt nicht in den Schnitt | Fachlich: Noten 4, 3, 3, 2 und zwei n.b | Schnitt 3,0 nicht 2 | |
| 2 | Prüfblick ohne Eichteil | Eichteil nicht ausgefüllt | Prüfblick bleibt leer | |
| 3 | Belastbar? je Bereich | 3 n.b in einem Bereich gegen 3 n.b auf drei Bereiche verteilt | einmal nicht belastbar, einmal belastbar | |
| 4 | n.b Grenze hängt an der Zielgruppe | 2 n.b in einem Bericht | Praxissemester nicht belastbar, Festanstellung belastbar | |
| 5 | Schwelle hängt an der Zielgruppe | fachlich 3, 3, 3, 4 (Schnitt 3,25), keine 1, Schnitt persönlich 3 | Azubi-Anwärter: erfüllt. Festanstellung und Praxissemester: nicht erfüllt (dort erst ab 3,5). Schülerpraktikum: entfällt | |
| 6 | Vorschlag und Abweichung | Empfehlung des Betreuers weicht vom Vorschlag ab | als abweichend markiert | |
| 7 | Praktikant anlegen mit Prüfung | "bis" vor "von" | verständliche Meldung, nichts gespeichert, keine weiße Seite | |
| 8 | Fremder Bogen | zweiter Betreuer tippt die Adresse eines fremden Bogens ein | "Kein Zugriff" (403) | |
| 9 | Ablauf mit Sperre | Betreuer schließt ab, Leiter gibt frei | danach für den Betreuer gespert, nach Freigabe für alle | |
| 10 | Matrix | mehrere Praktikanten mit unterschiedlichen Schnitten | eine Zeile je Praktikant, Farbe mit Schnitt (ab 3,5 grün, ab 3,0 gelb, darunter rot) | |


2 pest tests

read me fertig machen