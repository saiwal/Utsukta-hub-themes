# Spiele

Der Bereich Spiele (`/games`) bietet Simon Tathams Portable Puzzle Collection – 41 Logikrätsel, nach WebAssembly kompiliert und vollständig in deinem Browser laufend. Ist die Seite geladen, brauchst du zum Spielen weder Konto noch Internetverbindung.

<!-- overview -->
## Überblick

Durchstöbere die Spieleliste links und klick einen Titel an, um zu spielen. Jedes Rätsel erzeugt bei jedem Klick auf **New game** ein neues Zufallsspiel. Dein Spielstand wird zwischen Sitzungen nicht gespeichert.

![Spiele: die Rätselliste links, Net wird gerade gespielt](../../en/5-extras/games/games.png)

**Tipp:** Schalte den Hilfemodus ein (das ?-Symbol in der Navigation) und klick in den Spielbereich, um eine Beschreibung des aktuellen Rätsels zu sehen.

<!-- controls -->
## Bedienung

Alle Spiele haben dieselbe Oberfläche (die Menüs des Spiels sind englisch):

- **Spielmenü** – obere Leiste mit New, Restart, Undo, Redo, Solve, Type und spielspezifischen Menüs
- **Größengriff** – zieh das Dreieck in der unteren rechten Ecke des Rätsels, um es größer oder kleiner zu machen
- **Undo / Redo** – Züge zurück- und vorgehen
- **Solve** – zeigt die Lösung (in den meisten Spielen verfügbar)
- **Enter game ID / Random seed** – ein bestimmtes Rätsel über seine ID oder seinen Seed erneut spielen
- **Save / Load** – eine Spielstanddatei herunter- oder hochladen, um ein Rätsel später fortzusetzen
- **Preferences** – spielspezifische Anzeige- und Verhaltenseinstellungen
- **Permalink** – ein Link, den du merken oder teilen kannst, um genau zu diesem Rätsel zurückzukehren

Tastenkürzel funktionieren in den meisten Spielen (Pfeiltasten, Enter, Escape). Am besten funktioniert es, wenn die Spielfläche den Tastaturfokus hat.

<!-- blackbox -->
## Blackbox

Schieß Strahlen in eine Kiste mit versteckten Kugeln. Strahlen treten an den Rändern ein und kommen entweder woanders heraus, werden verschluckt oder zurückgeworfen. Ermittle allein aus Ein- und Austrittspunkten die genaue Lage jeder Kugel. Markiere, wo du Kugeln vermutest, und bestätige, wenn du so weit bist.

<!-- bridges -->
## Bridges

Verbinde Inseln so mit Brücken, dass jede Insel so viele Brücken hat, wie ihre Zahl angibt. Brücken verlaufen waagerecht oder senkrecht, dürfen sich nicht kreuzen, und alle Inseln müssen eine zusammenhängende Gruppe bilden.

<!-- cube -->
## Cube

Roll einen Würfel über ein Raster. Felder auf den Würfelseiten sind gefärbt; das Rollen färbt die Rasterfelder. Bring jedes Rasterfeld auf die richtige Farbe, indem du den Würfel so rollst, dass die richtige Seite auf jedem Feld landet.

<!-- dominosa -->
## Dominosa

Ein Raster ist mit Zahlen gefüllt. Leg Dominosteine über benachbarte Zahlenpaare, sodass jeder mögliche Stein (z. B. 0-0, 0-1, … bis n-n) genau einmal vorkommt. Ermittle logisch, welches Paar wohin gehört.

<!-- fifteen -->
## Fifteen

Ein klassisches Schiebepuzzle. Ordne die Steine 1–15 der Reihe nach (von links nach rechts, von oben nach unten), mit dem leeren Feld unten rechts. Klick einen Stein neben dem leeren Feld an, um ihn zu verschieben.

<!-- filling -->
## Filling

Füll jede Zelle mit einer positiven ganzen Zahl. Jede maximale zusammenhängende Region mit derselben Zahl muss genau so viele Zellen haben, wie die Zahl angibt. Vorgegebene Hinweiszellen sind fest.

<!-- flip -->
## Flip

Ein Raster aus zweiseitigen Plättchen liegt verdeckt. Ein Klick dreht ein Plättchen und alle seine Nachbarn um. Dreh alle auf die Vorderseite, um zu gewinnen. Plane deine Züge, damit du frühere Arbeit nicht wieder zunichtemachst.

<!-- flood -->
## Flood

Die obere linke Ecke hat eine Farbe. In jedem Zug wählst du eine Farbe, die von dieser Ecke aus geflutet wird und ihre Region vergrößert. Färbe das ganze Raster innerhalb der Zuggrenze einheitlich.

<!-- galaxies -->
## Galaxies

Teil das Raster in Regionen, eine pro Galaxienpunkt. Jede Region muss um ihren Punkt 180°-drehsymmetrisch sein. Jede Zelle gehört zu genau einer Region.

<!-- group -->
## Group

Füll ein Raster so, dass es eine gültige mathematische Gruppe (abstrakte Algebra) bildet. Jede Zeile und Spalte muss jedes Symbol genau einmal enthalten (wie ein lateinisches Quadrat), und die Verknüpfungstafel muss die Gruppenaxiome erfüllen. Schwerere Stufen verlangen, die richtige Symmetrie zu finden.

<!-- guess -->
## Guess

Ein Codeknacker-Spiel im Stil von Mastermind. Errate die versteckte Farbfolge. Nach jedem Versuch sagt dir das Spiel, wie viele Stecker die richtige Farbe an der richtigen Stelle haben und wie viele die richtige Farbe an der falschen Stelle. Ermittle die genaue Folge innerhalb der erlaubten Versuche.

<!-- inertia -->
## Inertia

Führ eine Kugel über ein Raster und sammle alle Edelsteine. Die Kugel rollt geradeaus, bis sie an eine Wand stößt oder von selbst anhält. Meide Minen – eine zu treffen beendet das Spiel. Plane eine Route, die jeden Edelstein ohne tödlichen Zusammenstoß einsammelt.

<!-- keen -->
## Keen

Füll ein Raster mit den Ziffern 1 bis N (wie Sudoku: jede Ziffer einmal pro Zeile und Spalte). Zellen sind in Käfige mit Zielzahl und Rechenzeichen (×, ÷, +, −) gruppiert. Die Ziffern jedes Käfigs müssen mit diesem Rechenzeichen verknüpft die Zielzahl ergeben.

<!-- lightup -->
## Lightup

Setz Glühbirnen in leere Zellen. Jede leere Zelle muss beleuchtet sein (in derselben Zeile oder Spalte wie eine Birne, ohne Wand dazwischen). Keine zwei Birnen dürfen sich gegenseitig beleuchten. Nummerierte schwarze Felder geben an, wie viele Birnen sie waagerecht oder senkrecht berühren.

<!-- loopy -->
## Loopy

Zeichne eine einzige geschlossene Schleife durch das Raster, entlang der Punkte. Nummerierte Felder geben an, wie viele ihrer vier Seiten Teil der Schleife sind. Die Schleife darf sich weder verzweigen noch kreuzen.

<!-- magnets -->
## Magnets

Setz magnetische Dominosteine in ein Raster von Plätzen. Jeder Stein hat einen Plus- (+) und einen Minuspol (−); er kann auch neutral (leer) gesetzt werden. Zeilen- und Spaltensummen sagen dir genau, wie viele Plus- und Minuspole vorkommen. Keine zwei benachbarten Zellen dürfen dieselbe Polarität haben.

<!-- map -->
## Map

Färbe eine Landkarte so, dass keine zwei benachbarten Regionen dieselbe Farbe haben, mit möglichst wenigen Farben (höchstens vier). Zieh oder klick, um Farben zu vergeben. Ein klassisches Rätsel zum Vierfarbensatz.

<!-- mines -->
## Mines

Klassisches Minesweeper. Klick, um Felder aufzudecken; markierte Felder sind Minen. Zahlen sagen dir, wie viele Minen ein aufgedecktes Feld berühren. Deck alle sicheren Felder auf, ohne eine Mine zu treffen. Der erste Klick ist immer sicher.

<!-- mosaic -->
## Mosaic

Eine Minesweeper-Variante, bei der jede Zelle entweder gefüllt oder leer ist. Jede nummerierte Zelle gibt die Zahl der gefüllten Zellen in ihrer 3×3-Nachbarschaft an (sie selbst eingeschlossen). Ermittle, welche Zellen gefüllt werden.

<!-- net -->
## Net

Dreh einzelne Kacheln, um alle Endpunkte in einem durchgehenden Netz mit dem zentralen Knoten zu verbinden. Keine losen Enden und keine Schleifen. In schwereren Modi laufen die Kacheln über die Ränder hinweg.

<!-- netslide -->
## Netslide

Wie Net, aber statt Kacheln einzeln zu drehen, schiebst du ganze Zeilen oder Spalten (die Kachel an einem Ende kommt am anderen wieder herein). Verbinde alle Endpunkte mit dem Knoten.

<!-- palisade -->
## Palisade

Teil das Raster in zusammenhängende Regionen gleicher Größe (die Zielgröße ist vorgegeben). Zieh Zäune entlang der Zellkanten, um Regionen zu trennen. Nummerierte Zellen geben an, wie viele ihrer vier Kanten Zäune sind.

<!-- pattern -->
## Pattern

Ein Nonogramm (Picross). Füll Zellen eines Rasters anhand von Zahlenhinweisen an jeder Zeile und Spalte. Jeder Hinweis nennt die Längen der aufeinanderfolgenden gefüllten Abschnitte dieser Zeile oder Spalte, der Reihe nach.

<!-- pearl -->
## Pearl

Zeichne eine einzige geschlossene Schleife durch das Raster. Schwarze Kreise müssen auf einer Ecke der Schleife liegen (dort biegt sie ab). Weiße Kreise müssen auf einem geraden Stück liegen (dort biegt sie nicht ab). Die Schleife führt durch jeden Kreis.

<!-- pegs -->
## Pegs

Klassisches Solitär (Steckspiel). Ein Stift kann über einen benachbarten Stift in ein leeres Loch springen und entfernt dabei den übersprungenen. Räum so viele Stifte wie möglich ab; Ziel ist, genau einen übrig zu lassen (oder die Zielstellung zu erreichen).

<!-- range -->
## Range

Füll Zellen mit schwarzen Feldern. Jede weiße Zelle muss genau so viele andere weiße Zellen „sehen“, wie ihre Zahl angibt, in alle vier Himmelsrichtungen bis zu einer schwarzen Zelle oder dem Rand. Schwarze Zellen dürfen nicht aneinandergrenzen, und alle weißen Zellen müssen zusammenhängen.

<!-- rect -->
## Rect

Teil das Raster in Rechtecke. Jedes Rechteck enthält genau eine Zahl, und diese Zahl ist seine Fläche (Breite × Höhe). Ermittle aus den gegebenen Zahlen die Grenzen jedes Rechtecks.

<!-- samegame -->
## Samegame

Klick Gruppen aus zwei oder mehr sich berührenden gleichfarbigen Kugeln an, um sie zu entfernen. Größere Gruppen bringen mehr Punkte. Räum so viele Kugeln wie möglich ab. Einzelne Kugeln lassen sich nicht entfernen.

<!-- signpost -->
## Signpost

Füll ein Raster mit den Zahlen 1 bis N (N = Rasterfläche). Jede Zelle enthält einen Pfeil. Die Zahl, die du in eine Zelle setzt, muss um eins kleiner sein als die Zahl in der Zelle, auf die der Pfeil zeigt, sodass eine einzige Kette von 1 bis N entsteht. Manche Zahlen sind als Hinweise vorgegeben.

<!-- singles -->
## Singles

Markiere einige Zellen schwarz. Unter den weißen (unmarkierten) Zellen darf keine Ziffer zweimal in einer Zeile oder Spalte vorkommen. Schwarze Zellen dürfen waagerecht oder senkrecht nicht aneinandergrenzen, und alle weißen Zellen müssen eine zusammenhängende Region bilden.

<!-- sixteen -->
## Sixteen

Ein Schiebepuzzle auf einem 4×4-Raster, bei dem ganze Zeilen und Spalten verschoben werden (die Kachel an einem Ende kommt am anderen wieder herein). Ordne die Kacheln der Zahl nach.

<!-- slant -->
## Slant

Zeichne in jede Zelle eine Diagonale, entweder / oder \\. Die Diagonalen müssen einen Wald bilden (keine geschlossenen Schleifen), und die Zahl an jedem Gitterpunkt gibt an, wie viele der bis zu vier angrenzenden Diagonalen diesen Punkt berühren.

<!-- solo -->
## Solo

Klassisches Sudoku. Füll ein 9×9-Raster (oder eine andere Größe), sodass jede Zeile, Spalte und jeder fett umrandete Block jede Ziffer genau einmal enthält. Schwerere Varianten haben unregelmäßige Blöcke, Killer-Käfige oder zusätzliche Bedingungen.

<!-- tents -->
## Tents

Setz Zelte in leere Rasterzellen. Jeder Baum muss genau ein Zelt neben sich haben (waagerecht oder senkrecht). Keine zwei Zelte dürfen aneinandergrenzen (auch nicht diagonal). Zeilen- und Spaltenzahlen sagen dir genau, wie viele Zelte jeweils vorkommen.

<!-- towers -->
## Towers

Füll ein Raster mit Gebäudehöhen (1 bis N). Jede Zeile und Spalte muss jede Höhe genau einmal enthalten. Zahlen an den Außenrändern sagen dir, wie viele Gebäude aus dieser Richtung sichtbar sind (höhere Gebäude verdecken niedrigere dahinter).

<!-- tracks -->
## Tracks

Zeichne ein Bahngleis vom gegebenen Eingang zum Ausgang. Zeilen- und Spaltenzahlen sagen dir, wie viele Gleisstücke jeweils vorkommen. Manche Stücke sind als Hinweise vorgegeben. Das Gleis darf sich nicht verzweigen.

<!-- twiddle -->
## Twiddle

Dreh 2×2-Gruppen von Kacheln in einem Raster, um alle Kacheln der Zahl nach zu ordnen. Jeder Zug wählt einen 2×2-Block und dreht seine vier Kacheln um 90° im oder gegen den Uhrzeigersinn.

<!-- undead -->
## Undead

Setz Geister, Vampire und Zombies in Rasterzellen. Jede Monsterart ist sichtbar oder unsichtbar, je nachdem, ob sie in Spiegeln (Diagonalen in manchen Zellen) gesehen wird. Zeilen-, Spalten- und Spiegelzählungen müssen alle zu den gegebenen Zahlen passen.

<!-- unequal -->
## Unequal

Wie Sudoku: Ziffern 1 bis N einmal pro Zeile und Spalte. Zusätzliche Ungleichheitszeichen (< >) zwischen benachbarten Zellen müssen ebenfalls erfüllt sein. In schwereren Modi sind nur die Ungleichungen gegeben, ohne Eindeutigkeit pro Zeile/Spalte.

<!-- unruly -->
## Unruly

Füll ein binäres Raster mit Nullen und Einsen. Jede Zeile und Spalte muss gleich viele Nullen und Einsen haben. Keine drei aufeinanderfolgenden Zellen einer Zeile oder Spalte dürfen denselben Wert haben. Manche Zellen sind als Hinweise vorgegeben.

<!-- untangle -->
## Untangle

Ein Graph aus Knoten und Kanten ist gezeichnet. Manche Kanten kreuzen sich. Zieh die Knoten an neue Positionen, bis sich keine Kanten mehr schneiden. Jeder planare Graph lässt sich entwirren.
