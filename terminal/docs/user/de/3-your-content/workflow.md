# Schreiben, Veröffentlichen und Wissensmanagement

Solidified bietet dir mehrere Orte zum Schreiben: Notizen, Karten, Wiki, Artikel, Webseiten und gewöhnliche Beiträge. Wenn du sie als „irgendwo, wo man Text tippt“ siehst, überschneiden sie sich. Siehst du sie als **Stufen**, greifen sie gut ineinander. Diese Anleitung zeigt eine Möglichkeit, sie als ein System zu nutzen, ob du bloggst, eine persönliche Wissenssammlung pflegst oder beides.

Du brauchst nicht alles davon. Fang mit den zwei oder drei Apps an, die zu dem passen, was du tust, und nimm den Rest dazu, wenn du ihn brauchst.

## Die Idee auf einen Blick

Texte fangen unordentlich und privat an und werden ordentlich und öffentlich, während sie reifen.

| Stufe | App | Was hier liegt | Wer es sieht |
|-------|-----|----------------|--------------|
| Festhalten | [Notizen](notepad) | Alles, unsortiert | Nur du, immer |
| Zerlegen | [Karten](cards) | Je eine Idee, ein Zitat, ein Link oder eine Definition | Du, ausgewählte Leute oder alle |
| Bündeln | [Wiki](wiki) | Themenseiten, die du laufend verbesserst | Du und alle, die du bearbeiten lässt |
| Veröffentlichen | [Artikel](articles) | Fertige, datierte, lange Texte | Öffentlich oder geteilt |
| Rahmen | [Webseiten](webpages) | Startseite, Über mich, Hier anfangen | Öffentlich |
| Ankündigen | Beiträge | Eine kurze Notiz, die auf all das verweist | Deine Verbindungen und das Netzwerk |

Material wandert erst dann **von links nach rechts**, wenn es so weit ist: Notizen → Karten → Wiki → Artikel → Beitrag. Das Wiki ist die Ausnahme. Es ist nie „fertig“, es wächst einfach weiter.

## Festhalten: Notizen

Die Notizen sind dein Eingangskorb. Wirf Dinge hinein, ohne zu entscheiden, wohin sie gehören: einen halben Gedanken, einen Link, ein Zitat, eine Aufgabe. Mit **Strg+Enter** speicherst du schnell.

Weil Notizen nie geteilt oder föderiert werden, muss darin nichts vorzeigbar sein. Geh sie einmal pro Woche durch und mach aus jeder entweder eine Karte, eine Ergänzung einer Wiki-Seite, oder lösche sie. Ein leerer Eingangskorb ist das Ziel.

## Zerlegen: Karten

Eine Karte enthält **eine** Sache. Wähle beim Schreiben die passende Vorlage:

- **Zitat** für etwas, das du gelesen hast, mit Quellenangabe.
- **Link** für eine Seite, die du dir merken willst, plus deine eigene Notiz dazu.
- **Definition** für einen Begriff und seine Bedeutung.
- **Frei** für einen einzelnen Gedanken.

Gib Karten gleich beim Schreiben **Kategorien** und **Schlagwörter**. Nimm einen **Stapel**, wenn Karten in eine bestimmte Reihenfolge gehören, etwa eine Leseliste oder Lernkarten.

## Bündeln: Wiki

Auf Wiki-Seiten werden aus vielen Karten Zusammenhänge. Eine Seite wie *Sauerteig-Ansatz* kann aus einem Dutzend Zitat-, Link- und Definitionskarten schöpfen, neu geschrieben als eine Erklärung.

- Leg **ein Wiki pro Bereich** deines Lebens oder deiner Arbeit an (zum Beispiel *Homelab*, *Kochen*, *Hubzilla*). Kleine, fokussierte Wikis sind leichter zu überblicken als ein großes.
- Bearbeite Seiten, wann immer du etwas dazulernst. Eine Wiki-Seite darf sich ändern.
- Gib jemandem Bearbeitungsrechte, wenn ihr gemeinsam an etwas schreibt.

## Veröffentlichen: Artikel

Ein Artikel ist eine **Momentaufnahme**: ein Text mit einer Haltung, einem Datum und einer Leserschaft im Blick. Schreib einen, wenn du etwas zu sagen oder eine Anleitung zu teilen hast, nicht für Nachschlagematerial.

- Nutze **Kategorien** für breite Themen und ein paar **Schlagwörter** für Details.
- Nutze eine **Serie**, wenn ein Thema mehrere Teile braucht, damit Leser ihnen der Reihe nach folgen können.
- Verlinke für Hintergründe aufs Wiki, statt sie zu wiederholen. Wer tiefer einsteigen will, folgt dem Link.
- Speichere während der Arbeit einen **Entwurf**. Entwürfe stehen auf deiner Artikelseite und im HQ-Widget Entwürfe, sodass du dort weitermachen kannst, wo du aufgehört hast.

Artikel haben einen Feed, sodass man deinen Texten in einem Feedreader folgen kann, auch ohne im Fediverse zu sein. Such auf deiner Artikelseite nach der Feed-Option.

## Rahmen: Webseiten

Webseiten sind für Dinge, die nicht in eine Zeitleiste gehören. Schon wenige reichen weit:

- **Startseite**: wer du bist und was es hier gibt.
- **Hier anfangen**: eine handverlesene Karte zu deinen besten Artikeln und Wiki-Seiten.
- **Über mich** und **Jetzt**: kurze Seiten, die du ab und zu aktualisierst.

Nutze die Werkzeuge für Menüs und Blöcke, damit alle Seiten dieselbe Navigation haben.

## Ankündigen: Beiträge

Wenn ein Artikel erschienen ist, schreib einen kurzen Beitrag mit einem Link darauf. Zwei Sätze genügen.

Du kannst über den Titel auf eigene Texte verlinken, zum Beispiel `[[article:mein-artikel-slug]]`. In Beiträgen werden solche Links beim Speichern in vollständige Webadressen umgewandelt, sodass sie auch für Leute auf anderen Servern funktionieren.

## Alles miteinander verlinken

Links machen aus einzelnen Apps ein System. Schreib einen Titel in doppelte eckige Klammern, um auf eine andere deiner Seiten zu verlinken:

```
Mehr dazu habe ich in [[Sauerteig-Ansatz]] geschrieben.
```

Ein paar Gewohnheiten, die sich lohnen:

- **Verlinken statt kopieren.** Verweise von einer Karte auf die Wiki-Seite, in die sie einfließt, und von einem Artikel auf die Wiki-Seite mit dem Hintergrund.
- **Verlinken, bevor die Seite existiert.** Ein ungeschriebener Titel erscheint im Graph als gestrichelter grauer Ring, eine eingebaute Liste der Seiten, die du schreiben wolltest.
- **Aus öffentlichen Texten nicht auf Notizen verlinken.** Notizen sind privat, niemand sonst kann sie öffnen.
- **„Verlinkt von“ prüfen.** Das Widget auf jeder Seite zeigt, was auf sie verweist, ein schneller Weg zu sehen, was du nachziehen musst, wenn du etwas änderst.

Die vollständige Syntax steht unter [Links und Graph](links-and-graph).

### Den Graph zum Aufräumen nutzen

Schalte den **Graph** unter **Einstellungen → Integrationen** ein und öffne ihn einmal pro Woche:

- **Einzelne Punkte** sind Texte, die mit nichts verbunden sind. Verlinke sie oder frag dich, ob du sie noch brauchst.
- **Große Punkte** sind deine Knotenpunkte. Sie sind gute Kandidaten für deine Seite „Hier anfangen“.
- **Gestrichelte graue Ringe** sind Seiten, auf die du verlinkt, die du aber noch nicht geschrieben hast.

## Wer was sieht

Dieselbe Idee kann auf drei Ebenen liegen, und du beförderst sie, indem du änderst, wer sie sehen darf:

1. **Privat**: Notizen, dazu jede Karte, Wiki-Seite oder jeder Artikel, die nur für dich freigegeben sind.
2. **Geteilt**: auf ausgewählte Leute beschränkt. Das ist praktisch, um Rückmeldung zu einem Entwurf zu bekommen.
3. **Öffentlich**: für alle sichtbar.

> **Tipp:** Halte Arbeitsmaterial privat und veröffentliche bewusst. Besucher sehen nur, was sie sehen dürfen, und ein Link erscheint im Graph nur für jemanden, der beide Enden sehen kann.

## Deinen Ablauf auf einer Kanban-Tafel führen

Wenn du die **Kanban-Tafel** für Karten einschaltest (**Einstellungen → Integrationen**, das Zahnrad in der Zeile Karten), kannst du deine eigenen Texte wie auf einer Aufgabentafel verfolgen. Eine Tafel ist eine Kategorie und eine Spalte ein Stapel, du musst also nichts Besonderes einrichten.

Eine einfache Redaktionstafel:

1. Leg eine Kartenkategorie `redaktion` an.
2. Füge Spalten hinzu: **Ideen**, **Gliederung**, **Entwurf**, **Durchsicht**, **Veröffentlicht**.
3. Schreib eine Karte pro Text, mit Arbeitstitel und einem Link zum Entwurf.
4. Zieh die Karten weiter, während sie vorankommen.

Halte diese Karten privat, wenn dein Ablauf nicht öffentlich sein soll. Eine zweite Tafel, etwa `lesen` mit den Spalten **Zu lesen**, **Am Lesen** und **Verarbeitet**, funktioniert genauso.

## Kalender, Fotos und Dateien

**Kalender.** Normale Termine, die du anlegst, werden auch in deinen Stream gepostet, nutze sie also für Dinge, die andere sehen sollen. Für private Fristen und Erinnerungen zur Durchsicht nimm einen eigenen CalDAV-Kalender und das Aufgaben-Widget.

**Fotos.** Fotos folgen der Sichtbarkeit ihres Albums. Leg ein öffentliches Album für Bilder in veröffentlichten Texten an und ein privates für Referenzmaterial.

**Dateien.** Lege PDFs, Datensätze und Downloads in Ordnern ab, die wie deine Wikis heißen, damit du sie beim Schreiben findest.

## Eine Wochenroutine

Eine kurze, regelmäßige Gewohnheit zählt mehr als eine perfekte Einrichtung.

1. **Notizen leeren.** Mach aus jeder Notiz eine Karte, eine Wiki-Ergänzung oder nichts.
2. **Den Graph öffnen.** Verlinke die einzelnen Punkte und schreib einen der grauen Ringe.
3. **Auf die Tafel schauen.** Bring einen Text einen Schritt näher an die Veröffentlichung.
4. **Einmal veröffentlichen.** Stell einen Artikel fertig und poste dann einen kurzen Link darauf.
5. **Einmal im Monat** deine Seite „Hier anfangen“ auffrischen und die Menüs aufräumen.

## Klein anfangen

Wenn dir das viel vorkommt, fang mit drei Schritten an:

1. Nutze eine Woche lang die **Notizen** für alles.
2. Mach aus den besten Notizen **Karten** und verlinke zusammengehörige mit `[[ ]]`.
3. Wenn ein Thema fünf oder mehr Karten hat, schreib die erste **Wiki-Seite** oder den ersten **Artikel** dazu.

## Siehe auch

- [Notizen](notepad), [Karten](cards), [Wiki](wiki), [Artikel](articles), [Webseiten](webpages)
- [Links und Graph](links-and-graph)
- [Suchen und springen](search): all das über Namen oder Text finden
