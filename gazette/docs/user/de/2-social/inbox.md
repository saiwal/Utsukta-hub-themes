# Posteingang – deine Nachrichten, offline

Der Posteingang ist ein Mail-artiger Reader für alles, was an dich gerichtet ist: alle Nachrichten, Direktnachrichten, markierte Beiträge, Hinweise und jeder Ordner, in den du Nachrichten abgelegt hast. Er ist der eine Ort in Solidified, der bewusst eine **vollständige lokale Kopie** deiner Nachrichten behält, damit du sie ganz ohne Verbindung lesen kannst.

![Posteingang: Bereiche links, Nachrichten in der Mitte, Filter in der Seitenleiste](../../en/2-social/inbox/inbox.png)

Fehlt der Posteingang in deiner Navigation, schalte ihn unter **Einstellungen → Integrationen** ein, neben Werkzeuge und Spiele.

<!-- the_section_list -->
## Die Bereichsliste

Am Desktop stehen die Bereiche links untereinander, am Handy als Liste, die du antippst – dieselbe Anordnung wie in den Einstellungen.

- **Nachrichten** – alles, neueste zuerst.
- **Direkt** – nur private Unterhaltungen.
- **Markiert** – Beiträge, die du markiert hast.
- **Hinweise** – Benachrichtigungen.
- **Deine Ordner** – ein Bereich pro Ordner, in den du Nachrichten abgelegt hast, unter der Trennlinie.

Nachrichten sind nach Alter gruppiert (Gerade eben, Heute, Gestern, Diese Woche, Älter), und ungelesene sind hervorgehoben, mit der Zahl ungelesener Antworten. Klick eine Nachricht an, um den ganzen Thread zu öffnen. Scrollen ans Ende lädt mehr.

Mit der Tastatur: **j** / **k** gehen durch die Liste oder von einer geöffneten
Nachricht zur nächsten, **Enter** öffnet. **s** markiert eine Nachricht, **e** legt sie
in den Papierkorb, **U** setzt sie auf gelesen oder ungelesen: die, die du gerade
liest, oder in der Liste alle ausgewählten oder die aktuelle. **x** wählt sie aus,
und **Escape** hebt die Auswahl auf oder schließt die Nachricht. Die Zeile unter der Liste zeigt, welche Tasten
gerade wirken. Wie alle Tastenkürzel kannst du sie unter **Einstellungen →
Tastatur** ändern.

Zum Filtern nutzt du das Feld **Posteingangsfilter** in der rechten Seitenleiste (am Handy die Panel-Schaltfläche). Es funktioniert wie das im Netzwerk: Die Schalter unter *Anzeigen* (Ungelesen, Erwähnt mich, Folge ich, Anhang) grenzen die Liste jeweils weiter ein, *Beitragsart* trifft eine von Termine und Umfragen, *Von* ist jeweils eine Verbindung, Gruppe oder ein Forum, und *Eingrenzen* fügt Tag, Sprache und Daten hinzu. Sein Suchfeld nimmt auch getippte Operatoren – `from:alice`, `is:liked`, `in:"ordner 1"`, `after:2026-01-01`. Filtern braucht eine Verbindung – es läuft auf dem Server, nicht auf deiner gespeicherten Kopie.

<!-- message_rules -->
## Nachrichtenregeln

**Regeln** (am Ende der Bereichsliste) zeigt alles, was bestimmt, welche Beiträge dich erreichen
und wo sie landen, in drei Gruppen:

- **Alles, was ich empfange** – kanalweite Regeln, die einen eingehenden Beitrag **behalten** oder **überspringen**. Sie greifen beim Eintreffen, eine Änderung wirkt also nur auf neue Beiträge.
- **Pro Verbindung** – dieselbe Art Regel für eine einzelne Verbindung (in deren Verbindungseinstellungen). Siehst du *Verbindungsfilterung ist aus*, werden diese ignoriert, bis du auf **Einschalten** klickst.
- **Automatisch ablegen** – Ablageregeln, die passende Nachrichten in einen deiner Ordner verschieben.

Klick auf **Bearbeiten** oder **Regel hinzufügen**, um den Regel-Baukasten zu öffnen. Wähle
**Treffer: eines davon** oder **alle davon**, dann **Bedingung hinzufügen** für jeden Test: Text,
ein Muster, ein Hashtag, eine Erwähnung, eine Kategorie, eine Sprache, Name oder Adresse des
Absenders, oder ein Datum, bis zu dem die Regel läuft (**Nur bis**). **Als Text bearbeiten** zeigt
dieselbe Regel als Ausdruck, für fortgeschrittene Filter.

Die automatische Ablage läuft, wenn der Posteingang lädt, und gilt für Nachrichten, die ab dann
eintreffen. **Auf vorhandene Nachrichten anwenden** legt auch ab, was du schon hast – Beiträge,
die du von Hand aus einem Ordner genommen hast, können dabei erneut abgelegt werden.

<!-- what_gets_saved_for_offline -->
## Was offline gespeichert wird

**Das Öffnen des Posteingangs baut deine Offline-Kopie auf.** Solange er offen ist, lädt Solidified deine Nachrichten still im Hintergrund herunter: zuerst die Liste jedes Bereichs und Ordners, dann die Nachrichten selbst, beginnend mit denen, die du behalten hast – markierte und abgelegte. Lass ihn bei guter Verbindung ein, zwei Minuten offen, bevor du erwartest, offline lesen zu können.

Wenn du weggehst, stoppt der Download, wo er ist; nichts läuft im Hintergrund weiter, sobald du die Seite verlassen hast. Beim Zurückkommen geht es dort weiter, und schon gespeicherte Nachrichten werden nie zweimal geholt.

**Wie viel behalten wird:**

- Jeder Bereich und Ordner behält seine neuesten 30 Nachrichten, auch bei den markierten und abgelegten.
- Eine Nachricht wird erst entfernt, wenn kein Bereich und kein Ordner sie mehr listet.

Anderswo in Solidified – HQ und dein Netzwerk-Stream – wird nichts im Voraus heruntergeladen. Dort bleibt einfach erhalten, was du schon angesehen hast: Beiträge, an denen du in deinem Stream vorbeigescrollt bist, und Threads, die du geöffnet hast, bleiben offline lesbar, ohne Zusatzkosten, aber sie holen nichts im Voraus.

<!-- reading_offline -->
## Offline lesen

Verlierst du die Verbindung, erscheint in der Werkzeugleiste über der Liste ein Abzeichen **Offline**, und die Nachrichtenlisten funktionieren mit deiner gespeicherten Kopie weiter.

Was offline geht:

- Jeden Bereich und Ordner durchstöbern.
- Gespeicherte Nachrichten öffnen und lesen.
- **Beiträge, Kommentare und Direktnachrichten schreiben.** Sie warten auf diesem Gerät und werden gesendet, sobald die Verbindung wieder da ist, Solidified geöffnet ist und du mit dem Kanal angemeldet bist, der sie geschrieben hat.
- **Einen neuen Beitrag unfertig schließen.** Der nächste neue Beitrag beginnt mit seinem Text.

Was nicht geht:

- **Suche** – sie läuft auf dem Server.
- **Ältere Nachrichten laden** über das Gespeicherte hinaus. Die Liste endet einfach.
- **Kommentare** – ein Thread öffnet sich mit der Nachricht selbst; Antworten erscheinen nur, wenn dieser Thread schon einmal geöffnet war.
- **„Gefällt mir“, markieren oder ablegen.** Diese Aktionen schlagen fehl, bis du wieder online bist.

Die Aktualisieren-Schaltfläche erzwingt eine frische Synchronisierung, sobald du wieder eine Verbindung hast.

<!-- storage -->
## Speicher

Deine gespeicherten Nachrichten liegen im Browser-Speicher für diese Seite, neben zwischengespeicherten Bildern und der App selbst. Das Löschen der Website-Daten im Browser entfernt sie, das Abmelden ebenso, zusammen mit allem, was noch auf das Senden wartet. Erneutes Öffnen des Posteingangs baut die Kopie wieder auf.

Hast du die App auf deinem Startbildschirm installiert, gilt alles oben genauso – der Posteingang macht sie im Flugzeug oder in der U-Bahn wirklich benutzbar.
