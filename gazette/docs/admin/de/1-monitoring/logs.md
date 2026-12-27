# Systemprotokolle

Der Bereich Protokolle ist eine **Live-Ansicht** der Protokolldatei des Hubs: Die neuesten Einträge stehen oben, und neue erscheinen alle paar Sekunden, solange die Seite offen ist.

![Bereich Protokolle mit Einstellungen, Filterleiste und Protokolleinträgen](../../en/1-monitoring/logs/logs.png)

<!-- logging_settings -->
## Protokolleinstellungen

Hubzilla schreibt nur dann ein Protokoll, wenn Debugging an ist. Das Feld **Einstellungen** oben (automatisch offen, solange die Protokollierung aus ist) enthält:

| Einstellung | Beschreibung |
|---------|-------------|
| **Debugging** | Schaltet die Protokollierung ein oder aus |
| **Protokollstufe** | Wie viel geschrieben wird: **Normal**, **Trace**, **Debug**, **Daten** oder **Alles**. Jede Stufe enthält die vorherigen |
| **Protokolldatei** | Pfad der Protokolldatei, relativ zum Hubzilla-Ordner (z. B. `log/hub.log`). Der Webserver muss sie schreiben und lesen können |

Klick auf **Einstellungen speichern**, um sie anzuwenden. Ist keine Protokolldatei gesetzt oder kann der Webserver sie nicht lesen, sagt die Seite das, statt Einträge zu zeigen.

> Höhere Stufen erzeugen viel Ausgabe. Nutze im Alltag **Normal** und erhöhe nur, während du ein Problem untersuchst.

<!-- reading_an_entry -->
## Einen Eintrag lesen

Jeder Eintrag zeigt:

- **Uhrzeit** – die Uhrzeit für heutige Einträge, Datum und Uhrzeit für ältere; fahr darüber für den vollen Zeitstempel
- **Stufen-Abzeichen** – farbcodierter Schweregrad (siehe unten)
- **Datei und Funktion** – wo im Code der Eintrag geschrieben wurde
- **Request-ID** (`#…`, rechts) – gemeinsam für alle Einträge, die während derselben Anfrage geschrieben wurden
- **Nachricht** – lange Nachrichten werden auf drei Zeilen gekürzt; klick auf **Mehr anzeigen**, um sie aufzuklappen

Fahr über einen Eintrag und klick auf **Kopieren**, um ihn als ursprüngliche Protokollzeile zu kopieren.

<!-- severity_levels -->
## Schweregrade

| Abzeichen | Farbe | Bedeutung |
|-------|--------|---------|
| EMERG, ALERT, CRIT, ERROR | Rot, mit rotem linken Rand | Ernste Fehler, die Aufmerksamkeit brauchen |
| WARN | Bernstein, mit bernsteinfarbenem linken Rand | Warnungen – Dinge, die zu Problemen werden können |
| NOTICE, INFO | Akzentfarbe | Informationsmeldungen – normaler Betrieb |
| DEBUG | Grau, abgeblendet | Ausführliche Diagnoseausgabe |

<!-- filtering -->
## Filtern

Die Werkzeugleiste über der Liste grenzt ein, was du siehst:

- **Nachrichten durchsuchen…** – Textsuche in Nachrichten, Dateinamen und Funktionsnamen; Treffer werden hervorgehoben
- **Stufe** – **Alle Stufen**, **Fehler**, **Warnung**, **Info** oder **Debug**, jeweils mit Anzahl
- **Datei** – nur Einträge aus einer Quelldatei, die häufigsten zuerst
- Klick in einem Eintrag auf eine **Datei**, **Funktion** oder **Request-ID**, um danach zu filtern. Aktive Filter erscheinen als Chips mit einem Link **Filter zurücksetzen**

Filter sind Teil der Seitenadresse, also kannst du eine gefilterte Ansicht merken oder teilen.

![Stufenfilter auf Fehler gesetzt](../../en/1-monitoring/logs/errors.png)

**Empfohlenes Vorgehen:**
1. Fang mit **Fehler** an – diese brauchen immer eine Reaktion.
2. Wechsle zu **Warnung**, um Probleme zu finden, die sich verschärfen könnten.
3. Klick die Request-ID eines interessanten Eintrags an, um alles zu sehen, was in dieser Anfrage passiert ist.

<!-- live_and_paused -->
## Live und pausiert

Die Schaltfläche **Live** pausiert die Ansicht und setzt sie fort. Solange du nach unten gescrollt bist, verschieben neue Einträge die Liste nicht; eine Schaltfläche **↑ N neu** erscheint, um wieder nach oben zu springen. Das Abfragen stoppt auch, solange der Browser-Tab verborgen ist. Ist der Hub nicht erreichbar, wird „Verbindung verloren — neuer Versuch…“ angezeigt, bis er es wieder ist.

Die Seite hält höchstens 2000 Einträge in der Ansicht; lade sie neu, um wieder am Ende der Datei zu beginnen.

<!-- download -->
## Herunterladen

**Herunterladen** speichert die Einträge, die zu den aktuellen Filtern passen, als einfache `.log`-Datei, älteste zuerst. Am Handy liegt es in den Seitenaktionen der unteren Leiste.

<!-- common_error_patterns -->
## Häufige Fehlermuster

| Muster | Wahrscheinliche Ursache |
|---------|-------------|
| `queue`- / `delivery`-Fehler | Zustellfehler in der Föderation – prüfe, ob die entfernten Server erreichbar sind |
| `database`-Fehler | Probleme mit Datenbankverbindung oder Abfragen |
| `plugin`- / `addon`-Fehler | Ein fehlerhaftes Plugin – deaktiviere es und prüfe, ob die Fehler aufhören |
| `photo`- / `file`-Fehler | Speicherrechte oder Speicherplatzprobleme |
| `curl`- / `network`-Fehler | Der Server erreicht entfernte Hosts nicht – prüfe Firewall / DNS |

> **Tipp:** Richte auf deinem Server eine externe Protokollüberwachung ein (z. B. fail2ban, einen Log-Aggregator) für dauerhafte Alarme – die Ansicht in der App ist für Stichproben gedacht, nicht für ständige Überwachung.
