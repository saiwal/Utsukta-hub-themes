# Karten

Karten sind kurze, in sich geschlossene Notizen auf deinem Kanal – ein Zitat, das du behalten willst, ein Link, den du dir merken möchtest, eine Definition, ein Textschnipsel. Sie liegen unter `/cards/<nick>`, getrennt von deinen Stream-Beiträgen, und föderieren wie alles andere in Hubzilla.

Anders als Artikel haben Karten keine Lesereihenfolge. Die Kartenseite ist eine Pinnwand, keine Liste.

![Kartentafel mit einer Mischung aus Zitat-, Link- und Definitionskarten](../../en/3-your-content/cards/cards.png)

<!-- the_four_kinds_of_card -->
## Die vier Kartenarten

Beim Schreiben einer Karte wählst du eine Vorlage, und die Karte wird für ihren Inhalt gestaltet:

- **Freiform** – normaler Text. Gibst du ihr einen Titel, steht der Titel vorn und der Text folgt als Teaser; eine Karte ohne Titel ist nur ihr Text.
- **Zitat** – das Zitat wird als hervorgehobenes Zitat gesetzt, mit der Quellenangabe darunter.
- **Link** – der Seitentitel, eine anklickbare gekürzte URL, deine Notiz dazu und das Bild der Seite, falls es eines gibt.
- **Definition** – der Begriff als Überschrift mit der vollen Definition darunter.

Die Vorlage ist nur eine Form. Jede Karte wird als gewöhnliches Hubzilla-Markup gespeichert, also lesen sich deine Karten auch in der klassischen Oberfläche und auf anderen Servern richtig.

Jede Karte hat eine Schaltfläche **Teilen** und einen Link **Ganze Karte lesen**, dazu ihre Kategorien, Tags und ihren Stapel.

<!-- decks -->
## Stapel

Ein **Stapel** (oder Regal) ist eine geordnete Gruppe von Karten – eine Folge, die in Reihenfolge gelesen werden soll, wie ein Satz nummerierter Lernkarten. Stapelname und Position legst du beim Schreiben der Karte fest.

- `/cards/<nick>/deck` listet alle Stapel mit ihrer Kartenzahl.
- `/cards/<nick>/deck/<name>` zeigt einen Stapel in Reihenfolge und lässt die Besitzerin oder den Besitzer ihn umsortieren.
- Das Widget **Stapel** in der rechten Seitenleiste listet sie alle, mit einer Mischen-Schaltfläche, die eine zufällige Karte aus diesem Stapel öffnet.

<!-- kanban_boards -->
## Kanban-Tafeln

Der Stapel einer Karte kann auch eine *Spalte* sein. Schalte das ein, und deine Kartenseite bekommt eine zweite Ansicht: eine Kanban-Tafel, in der jede Spalte ein Stapel ist und du Karten zwischen ihnen ziehst.

<!-- turning_it_on -->
### Einschalten

Geh zu **Einstellungen → Integrationen**, such die Zeile **Karten** und klick ihr Zahnrad. Schalte **Kanban-Tafel** ein und speichere.

![Zeile Karten in Integrationen mit Zahnrad und Kanban-Schalter](../../en/3-your-content/cards/integrations.png)

Oben auf deiner Kartenseite erscheint dann ein Umschalter **Tafel / Kanban**.

<!-- how_a_board_is_put_together -->
### Wie eine Tafel entsteht

Zwei Dinge, die du schon hast, entscheiden alles:

- **Eine Tafel ist eine Kategorie.** Eine Karte steht auf der Tafel namens `kanban`, weil sie `kanban` als eine ihrer Kategorien trägt. Eine Karte mit der Kategorie `roadmap` steht auf der Roadmap-Tafel.
- **Eine Spalte ist ein Stapel.** Innerhalb einer Tafel ist der Stapelname der Karte ihre Spalte und ihre Stapelposition ihr Platz in dieser Spalte.

Eine Karte auf eine Tafel zu setzen heißt also nur, ihr eine Kategorie und einen Stapel zu geben – beides gewöhnliche Felder im Karteneditor. An einer Kanban-Karte ist nichts Besonderes, deshalb liest sie sich überall sonst als normale Karte.

<!-- using_the_board -->
### Die Tafel benutzen

![Kanban-Tafel mit drei Spalten und einer Karte beim Ziehen](../../en/3-your-content/cards/kanban.png)

- **Tabs** oben wechseln zwischen Tafeln. Die aktuelle Tafel steht in der Seitenadresse, also kannst du einen Link direkt auf eine Tafel merken oder teilen.
- **Zieh am Griff** oben rechts in einer Karte, um sie zu verschieben – an eine andere Stelle ihrer Spalte oder in eine ganz andere Spalte. Beim Loslassen wird gespeichert.
- **+ im Spaltenkopf** schreibt eine neue Karte, schon mit der Kategorie der Tafel und dem Stapel der Spalte ausgefüllt.
- **Spalte hinzufügen** am rechten Rand legt eine neue leere Spalte an, in die du ziehen kannst.
- **Umbenennen / Entfernen** an einer Spalte: Umbenennen verschiebt alle Karten darin; Entfernen nimmt die Spalte von der Tafel, und ihre Karten landen unter **Nicht zugeordnet**, wo du sie neu einordnen kannst. Nichts wird gelöscht.
- **Nicht zugeordnet** sammelt Karten dieser Tafel ohne Stapel oder mit einem Stapel, der keine ihrer Spalten ist – so ist eine Karte nie unsichtbar.

Das Entfernen einer *Tafel* funktioniert genauso: Die Tafel verschwindet aus den Tabs, aber ihre Karten behalten ihre Kategorie und kommen sofort zurück, wenn du die Tafel wieder hinzufügst.

<!-- visitors -->
### Besucher

Besucher sehen deine Tafeln auch, mit deinen Spalten – aber nur die Karten, die sie sehen dürfen. Eine Karte, deren Privatsphäre jemanden ausschließt, fehlt einfach in dessen Version der Spalte. Nur du kannst Karten ziehen oder Spalten und Tafeln ändern.

<!-- right_sidebar -->
## Rechte Seitenleiste

Die Kartenseite hat dieselben Seitenleisten-Widgets wie der Rest der App:

- **Stapel** – alle Stapel, mit Zahl und Mischen.
- **Kategorien** und **Tags** – klick eines an, um die Tafel zu filtern.
- **Kartenentwürfe** – Karten, die du begonnen und nicht beendet hast (nur du siehst das).
- **Beliebte Karten** und **Karten-Schaukasten** – optional, über die Widget-Auswahl hinzugefügt.

<!-- going_back_to_the_classic_interface -->
## Zurück zur klassischen Oberfläche

Deine Karten, Stapel und Tafeln bleiben im klassischen Hubzilla erhalten: Eine Kanban-Karte erscheint als gewöhnliche Karte mit ihrer Kategorie, und ihr Stapel bleibt erhalten, auch wenn du sie dort bearbeitest.

Ein Vorbehalt – bearbeitest du eine Karte in der klassischen Oberfläche, **während die Funktion „Kategorien“ deines Kanals ausgeschaltet ist**, hat dieser Editor kein Kategoriefeld, und das Speichern entfernt die Kategorien der Karte, was sie von ihrer Tafel nimmt. Der Stapel bleibt unberührt, und das erneute Hinzufügen der Kategorie bringt sie sofort zurück.
