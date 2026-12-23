# Widgets

<!-- widgets -->

Die rechte Seitenleiste (und einige andere Bereiche, etwa über dem Inhalt, Kopf- und Fußbereich) zeigt **Widgets** – kleine Felder wie Benachrichtigungen, Verbindungen, Kategorien oder Anstehende Termine. Welche Widgets erscheinen, hängt von der Seite ab, aber deine eigenen Seiten kannst du anpassen: Widgets hinzufügen, entfernen, umsortieren und konfigurieren, wie es dir passt.

![Rechte Seitenleiste mit mehreren gestapelten Widgets](../../en/1-getting-around/widgets/sidebar.png)

<!-- entering_edit_mode -->
## Bearbeitungsmodus starten

Klick auf jeder Seite, die dir gehört, auf das **Stift-Symbol** (**Layout bearbeiten**) bei den Symbolen oben auf der Seite (am Handy in der App-Schublade). Jeder Widget-Bereich bekommt einen gestrichelten Rahmen, und jedes Widget zeigt eine kleine Werkzeugleiste mit Breite, Verschieben, Entfernen und (bei manchen Widgets) Einstellungen, dazu eine Schaltfläche **Widget hinzufügen** am Ende der Liste. Klick auf das **✓** (**Bearbeitung beenden**), wenn du fertig bist.

![Rechte Seitenleiste im Bearbeitungsmodus mit Werkzeugleisten und der Schaltfläche Widget hinzufügen](../../en/1-getting-around/widgets/edit-mode.png)

Nur die Besitzerin oder der Besitzer einer Seite kann ihre Widgets bearbeiten – Besucher und andere Nutzer sehen immer die Anordnung, die du hinterlassen hast.

<!-- adding_a_widget -->
## Ein Widget hinzufügen

Klick auf **Widget hinzufügen**, um alle Widgets zu sehen, die auf der aktuellen Seite verfügbar sind. Klick eines an, um es ans Ende der Liste zu setzen. Angeboten werden nur Widgets, die auf diese Seite und in diesen Bereich passen.

![Auswahlliste Widget hinzufügen](../../en/1-getting-around/widgets/picker.png)

<!-- removing_a_widget -->
## Ein Widget entfernen

Klick auf das **✕** in der Werkzeugleiste eines Widgets, um es von der Seite zu nehmen. Es wird nicht gelöscht – es kommt nur zurück in die Liste unter Widget hinzufügen, falls du es später wieder willst.

<!-- reordering_widgets -->
## Widgets umsortieren

Mit den Pfeilen **↑ / ↓** (**Nach oben** / **Nach unten**) in der Werkzeugleiste verschiebst du ein Widget im Stapel nach oben oder unten. Das oberste Widget wird zuerst dargestellt.

<!-- widget_width -->
## Widget-Breite

Widgets in den Bereichen über und unter dem Seiteninhalt (Kopfbereich, über dem Inhalt, Fußbereich) sitzen in einem 12-Spalten-Raster. Das Menü **Breite** in der Werkzeugleiste legt fest, wie viel einer Zeile es einnimmt: voll, drei Viertel, zwei Drittel, halb, ein Drittel oder ein Viertel. Schmalere Widgets stehen nebeneinander, also teilen sich zwei „halbe“ Widgets eine Zeile. Widgets in der Seitenleiste sind immer voll breit.

<!-- widgets_with_multiple_instances -->
## Widgets mit mehreren Instanzen

Einige Widgets lassen sich mehrmals auf derselben Seite einsetzen, jedes mit eigenen Einstellungen. Zum Beispiel kann die Artikelkarte des Warenkorb-Moduls mehrfach hinzugefügt werden, jede mit einem anderen Produkt. Unterstützt ein Widget das, bleibt es auch nach dem ersten Hinzufügen in der Liste – klick es erneut an, um eine weitere Kopie einzufügen.

Widgets, die mehrere Instanzen unterstützen, zeigen ein **Zahnrad-Symbol** in ihrer Werkzeugleiste. Klick darauf, um die Einstellungen dieser Instanz zu öffnen (z. B. welcher Artikel gezeigt wird), ohne andere Kopien desselben Widgets zu ändern.

![Ein Widget im Bearbeitungsmodus mit geöffnetem Zahnrad und seinen Einstellungen](../../en/1-getting-around/widgets/configure.png)

<!-- pinned_widgets -->
## Angeheftete Widgets

Ein paar Widgets – etwa Benachrichtigungen – sind **angeheftet**: Sie erscheinen automatisch auf jeder Seite und haben keine Werkzeugleiste, da sie sich nicht entfernen oder umsortieren lassen. Angeheftete Widgets stehen nicht in der Liste unter Widget hinzufügen.

<!-- resetting_to_defaults -->
## Auf Standard zurücksetzen

Hast du eine Seite angepasst, erscheint unter der Widget-Liste die Schaltfläche **Auf Standard zurücksetzen**. Klick darauf, um deine Änderungen für diese Seite zu verwerfen und zur Standardauswahl zurückzukehren.

<!-- saving_syncing -->
## Speichern & Synchronisieren

Jede Änderung (hinzufügen, entfernen, umsortieren oder konfigurieren) wird sofort gespeichert – es gibt keine eigene Speichern-Schaltfläche. Dein Layout liegt auf dem Server, folgt dir also auf alle Geräte, und auf deinem eigenen Kanal sehen Besucher dieselbe Anordnung, die du eingerichtet hast.

<!-- widget_overview -->

Widgets mit einem ⚙ im Bearbeitungsmodus haben eigene Einstellungen: Kategorien, Tags, Archiv, Artikel-Teaser, RSS-Feed, HTML-Block, Uhr, Pomodoro, Wetter, Einbettung, Menüleiste, Menüliste, Linkliste, Termin-Karte, Karten-Schaukasten, Shop-Artikelkarte, Kanal-Feed, Chatroom-Karte, Fotoalbum-Leiste, Foto-Diaschau, Beiträge einer gespeicherten Suche, Gefilterte Beiträge, Nachrichten und Leistung. Die Beschreibung jedes Widgets unten sagt, was du einstellen kannst.


<!-- widget_overview -->
## Widget-Übersicht

| Widget                | Module                                         | Bereiche (Slots)                           | Global | Mehrfach |
| --------------------- | ---------------------------------------------- | ------------------------------------------ | ------ | -------- |
| about site            | siteinfo*                                      | contentTop                                 | -      | -        |
| activity heatmap      | channel, profile, hq                           | right, contentTop                             | -      | -        |
| addons info           | siteinfo*                                      | contentTop                                 | -      | -        |
| admin info            | siteinfo*                                      | contentTop                                 | -      | -        |
| album strip           | channel, profile, photos                       | right                                      | -      | ✅       |
| albums                | photos*                                        | right                                      | -      | -        |
| archive               | articles, channel, profile, notepad            | right, footer                              | -      | -        |
| article series        | articles                                       | right                                      | -      | -        |
| article teaser        | channel, profile, articles                     | right                                      | -      | ✅       |
| bookmarked rooms      | chat*                                          | right                                      | -      | -        |
| categories            | articles, cards, channel, profile, notepad     | right, footer                              | -      | -        |
| channel feed          | channel                                        | contentTop                                 | -      | -        |
| chat room card        | channel, profile, chat                         | right                                      | -      | ✅       |
| clock                 | any                                            | right, contentTop                             | -      | ✅       |
| connections           | channel, profile                               | right                                      | -      | -        |
| contact card          | any                                            | right                                      | -      | -        |
| direct message panel  | hq*                                            | contentTop                                    | -      | -        |
| drafts                | articles, hq, wiki, webpages, notepad, network | right                                      | -      | -        |
| embed                 | any                                            | right, contentTop, footer                     | -      | ✅       |
| event card            | channel, profile, cal                          | right                                      | -      | ✅       |
| federation            | siteinfo*                                      | contentTop                                 | -      | -        |
| filters               | network                                        | right                                      | -      | -        |
| guided tours          | help                                           | right                                      | -      | -        |
| html block            | any                                            | right, footer, contentTop, header | -      | ✅       |
| linked from           | wiki, articles, cards, post                    | right, footer                              | -      | -        |
| links list            | any                                            | right, footer                              | -      | ✅       |
| menu_bar              | any                                            | header                                     | -      | ✅       |
| menu_tree             | any                                            | right, footer                              | -      | ✅       |
| my subscriptions      | cart*, channel, profile                        | right                                      | -      | -        |
| navigation tree       | help*                                          | right                                      | -      | -        |
| notices panel         | hq                                             | contentTop                                    | -      | -        |
| notifications         | any                                            | right                                      | ✅     | -        |
| pinned chat rooms     | any                                            | right                                      | ✅     | -        |
| pomodoro              | any                                            | right, contentTop                             | -      | ✅       |
| popular posts         | channel, profile, articles                     | right                                      | -      | -        |
| popular articles      | channel, profile                               | right                                      | -      | -        |
| quick actions         | hq                                             | contentTop                                 | -      | -        |
| quick compose buttons | any                                            | contentTop                                    | -      | -        |
| quick composer        | any (hq*, network*)                            | contentTop                                    | -      | -        |
| quick note            | any (hq*)                                      | right                                      | -      | -        |
| quotes                | any                                            | right, contentTop, footer                     | -      | ✅       |
| recent posts          | hq*                                            | contentTop                                    | -      | -        |
| rss                   | any                                            | right                                      | -      | ✅       |
| saved search          | network                                        | right                                      | -      | -        |
| scheduled posts       | any (hq*)                                      | right                                      | -      | -        |
| service_classes       | siteinfo*                                      | contentTop                                 | -      | -        |
| shop item card        | channel, profile, cart                         | right                                      | -      | ✅       |
| shop subscribers      | cart*, channel                                 | right                                      | -      | -        |
| tags                  | articles, cards, channel, profile, notepad     | right, footer                              | -      | -        |
| themes info           | siteinfo*                                      | contentTop                                 | -      | -        |
| upcoming events       | hq*                                            | contentTop                                    | -      | -        |
| usage quotas          | hq                                             | contentTop                                    | -      | -        |
| welcome               | hq*                                            | header                                     | -      | -        |
| weather               | any                                            | right, contentTop                             | -      | ✅       |
| wiki list             | any (wiki*)                                    | right                                      | -      | -        |

\* : _in diesem Modul standardmäßig platziert_

<!-- widget_descriptions -->
## Widget-Beschreibungen

<!-- about_site -->

### Über die Seite

Zeigt eine kurze Beschreibung des Hubs.
<!-- activity_heatmap -->

### Aktivitäts-Heatmap

Zeigt die Aktivität eines Kanals (verfasste Beiträge) als Heatmap. Eine Aktivitäts-Heatmap ist ein Diagramm, das mit der Farbintensität zeigt, wann jemand besonders aktiv war. Dunklere oder wärmere Farben stehen für mehr Aktivität, hellere oder kühlere für weniger.
<!-- bonsai -->

### Bonsai

Die zweite Ansicht der Aktivitäts-Heatmap: Öffne im Bearbeitungsmodus die Einstellungen des Widgets und wähle unter *Ansicht* den *Bonsai*. Auf HQ und ganz oben in der rechten Seitenleiste der Kanalseite startet es als Bonsai. Ein kleiner ASCII-Bonsai, der mit den Beiträgen des Kanals wächst. Seine Form ist für jeden Kanal eigen, er wächst mit dem Alter des Kanals (anfangs ein Setzling, nach etwa drei Jahren ausgewachsen), die Beiträge des Jahres lassen ihn etwas mehr verzweigen, die letzten 30 Tage bestimmen, wie dicht sein Laub ist, und die Blätter folgen der Jahreszeit. Nach einem ruhigen Monat ist er kahl, aber er stirbt nie.
<!-- addons_info -->

### Addons-Info

Zeigt eine Liste der auf dem Hub aktiven Addons.
<!-- admin_info -->

### Admin-Info

Zeigt Informationen über den Administrator des Hubs und wie er erreichbar ist.
<!-- photo_slideshow -->

### Foto-Diaschau

Zeigt deine Fotos einzeln, alle paar Sekunden wechselnd. Füge sie über die Auswahl hinzu, so oft du willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle ein **Album** (oder **Alle Alben**) und die **Sekunden pro Foto**.
<!-- album_strip -->

### Fotoalbum-Leiste

Zeigt die neuesten Vorschaubilder aus einem gewählten Fotoalbum in einem kleinen Raster, das zur vollen Galerie verlinkt. Füge eines pro Album hinzu, das du zeigen willst; setz mehrere ein, um mehr als eines vorzustellen.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle das **Album**.

<!-- albums -->

### Fotos

Durchblätterbares Raster der neuesten Fotos und Alben eines Kanals, mit einer Lightbox, um Bilder in voller Größe anzusehen und durch ein Album zu blättern.
<!-- archive -->

### Archiv

Durchstöbere die Geschichte des Kanals nach Datum. Die Einstellung **Stil** wählt die Darstellung:

- **Liste** – ein aufklappbarer Jahr/Monat-Baum mit der Anzahl der Beiträge neben jedem Monat. Ein Monat filtert auf diesen Zeitraum.
- **Kalender** – ein Monatsraster mit einem Punkt unter jedem Tag mit Beitrag, dazu Steuerung für vorherigen/nächsten Monat und Jahr. Ein Klick auf einen Tag mit Punkt filtert auf genau diesen Tag.

Ein erneuter Klick auf den aktiven Monat oder Tag hebt den Datumsfilter auf.

Diese Einstellungen liegen im Bearbeitungsmodus unter dem ⚙ (**Konfigurieren**) des Widgets. Jede Kopie behält ihre eigenen.

<!-- article_series -->

### Artikelserie

Listet die Artikelserien des Kanals mit der Anzahl der Einträge. Anders als Kategorie- oder Tag-Filter führt ein Klick auf eine Serie zu ihrer eigenen Serienseite, statt die aktuelle Liste zu filtern, denn eine Serie ist eine geordnete Folge und kein Filterkriterium.
<!-- article_teaser -->

### Artikel-Teaser

Eine Vorschaukarte für einen einzelnen Artikel mit Titel, kurzem Auszug und Weiterlesen-Link. Füge eine pro Artikel hinzu, den du hervorheben willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle den **Artikel**.

<!-- birthdays -->

### Geburtstage

Die Geburtstage deiner Verbindungen in den nächsten 30 Tagen, die nächsten zuerst, mit Markierung für „heute“. Es kennt nur Geburtstage, die Leute mit dir teilen, und blendet sich aus, wenn es keine gibt. Füge es über die Auswahl in HQ, Netzwerk oder Kalender hinzu.
<!-- bookmarked_files -->

### Dateien mit Lesezeichen

Verknüpfungen zu den Dateien und Ordnern, die du in deinem Cloud-Speicher mit einem Lesezeichen versehen hast. Klick eine an, um sie zu öffnen, oder **Lesezeichen entfernen**, um sie zu streichen. Nur du siehst dieses Widget.
<!-- bookmarked_rooms -->

### Räume mit Lesezeichen

Listet die Chaträume, die du dir für den schnellen Zugriff gemerkt hast, mit der Möglichkeit, direkt in einen Raum zu springen oder ein Lesezeichen zu entfernen. Ein Punkt markiert Räume auf diesem Hub mit ungelesenen Nachrichten; Räume öffnen sich in einem angedockten Chatfenster. Das gilt auch für einen Raum auf einem anderen Hub (kann der Hub das nicht, erscheint ein Link dorthin); er zeigt nur dann einen Punkt, wenn auch dieser Hub diese Oberfläche nutzt; seine Glocke schaltet Push-Benachrichtigungen für diesen Raum ein.
<!-- card_deck -->

### Kartenstapel

Listet die Kartenstapel des Kanals mit der Anzahl für jeden, als kleiner Stapel gezeichnet. Ein Klick auf einen Stapel öffnet seine eigene geordnete Seite; die Mischen-Schaltfläche springt direkt zu einer zufälligen Karte daraus – der schnellere Weg, wenn die Reihenfolge egal ist.
<!-- card_showcase -->

### Karten-Schaukasten

Eine einzelne Karte, als echte Karte dargestellt statt als Textvorschau – sie dreht sich beim Darüberfahren auf ihre Rückseite, oder beim Antippen, wo es keinen Mauszeiger gibt. Füge einen pro Karte hinzu, die du hervorheben willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle die **Karte**.

<!-- categories -->

### Kategorien

Die Kategorien, die in den Beiträgen des Kanals vorkommen. Ein Klick filtert darauf; ein zweiter Klick hebt den Filter auf. Zwei Einstellungen:

- **Stil** – *Liste* zeigt Zeilen mit Anzahl und Anteilsbalken und scrollt innerhalb des Widgets, sobald es mehr sind, als hineinpassen. *Wolke* zeigt Pillen, deren Größe der Anzahl der Einträge entspricht, mit der Zahl beim Darüberfahren.
- **Regenbogenfarben** – gibt jedem Kategorienamen eine eigene Farbe, aus dem Namen abgeleitet, damit sie bei jedem Besuch gleich bleibt.

Im Notizblock heißt dieses Widget **Notizbücher**, denn die Kategorien einer Notiz sind ihre Notizbücher.

Diese Einstellungen liegen im Bearbeitungsmodus unter dem ⚙ (**Konfigurieren**) des Widgets. Jede Kopie behält ihre eigenen.

<!-- channel_activities -->

### Kanal-Aktivität

Deine neuesten Artikel, Karten, Webseiten, Wiki-Seiten, Dateien und Fotos an einem Ort, ein Tab pro Art. Klick einen Eintrag an, um ihn zu öffnen, oder die Überschrift des Tabs, um die App zu öffnen. Tabs für nicht installierte Apps sind ausgeblendet.
<!-- channel_feed -->

### Kanal-Feed

Die Beiträge des Kanals. Klick im Bearbeitungsmodus auf das ⚙ (**Konfigurieren**) des Widgets und wähle die **Enthaltenen Darstellungen**:

- **Feed** – ganze Beiträge untereinander
- **Raster** – ein Mauerwerk-Raster aus Karten
- **Liste** – kompakte Zeilen
- **Zeitstrahl** – eine senkrechte Zeitleiste
- **Zeitung** – eine Titelseite mit Zeitungskopf; unter **Rubriken** wählst du die Kategorien, die eine eigene Rubrik mit ihren neuesten Beiträgen bekommen
- **Sammelalbum** – eine bildbetonte Darstellung rund um das erste Foto jedes Beitrags

Sind zwei oder mehr ausgewählt, zeigt die Werkzeugleiste einen Umschalter, und die Wahl jedes Besuchers wird auf seinem Gerät gemerkt. Ist nur eine ausgewählt, zeigt der Kanal immer diese Darstellung, ohne Umschalter. Solange du nichts änderst, sind Feed, Raster, Liste und Zeitstrahl enthalten.
<!-- chat_room_card -->

### Chatroom-Karte

Eine Schaukarte für einen einzelnen Raum mit Raumnamen und wer gerade drin ist, mit einem Link zum Beitreten. Füge eine pro Raum hinzu, den du hervorheben willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle den **Chatroom**.

<!-- chatrooms_list -->

### Chatrooms

Listet die Chaträume des Kanals mit der Zahl der Leute darin und einem Punkt bei ungelesenen Nachrichten; klick einen an, um ihm in einem Chatfenster beizutreten, das du andocken, maximieren oder minimieren kannst, während du weitersurfst. Auf deinen eigenen Seiten folgen die Räume, die du bei anderen Kanälen und auf anderen Hubs als Lesezeichen gespeichert hast (ein Globus markiert einen anderen Hub), mit demselben Punkt für Ungelesenes. Standardmäßig in der Seitenleiste deines Dashboards, kann aber auch in die Hauptspalte einer Seite gesetzt werden.
<!-- clock_card -->

### Uhr-Widget

Zeigt die aktuelle Uhrzeit (und optional das Datum) für eine gewählte Zeitzone. Füge eines pro Zeitzone hinzu, die du verfolgen willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle den **Modus**: **Uhr** (eine **Zeitzone**), **Countdown** (bis zu einem **Zieldatum & -zeit**) oder **Weltuhr** (**Zeitzone hinzufügen** für jede Stadt, jede mit eigener Bezeichnung). Die **Bezeichnung** ist optional.

<!-- connections -->

### Verbindungen

Zeigt ein Raster der Verbindungen des Kanals (mit Fotos und Namen) und einen Link zur vollständigen Verbindungsliste.
<!-- contact_card -->

### Kontaktkarte

Eine Mini-Profilübersicht des Kanals der aktuellen Seite – Foto, Name, Ort und eine Verbinden-Schaltfläche –, mit denselben Daten wie im vollen Profilkopf.
<!-- direct_message_panel -->

### Direktnachrichten-Feld

Zeigt die privaten (direkten) Unterhaltungen im Nachrichten-Feed deines Dashboards, getrennt vom allgemeinen Aktivitäts-Feed und den Seitenhinweisen.
<!-- delivery_health -->

### Zustellung

Wie gut deine neuesten Beiträge andere Hubs erreicht haben: der Anteil der zuletzt angekommenen Zustellungen (Hubzilla behält etwa zehn Tage Zustellberichte) und eine Liste **Fehlerhafte Seiten** mit der Zahl der fehlgeschlagenen Zustellungen je Seite. „Keine fehlerhaften Seiten“ heißt, alles ist angekommen. Das Widget bleibt verborgen, bis es etwas zu melden gibt.

Eine Seite, die dauerhaft fehlschlägt, ist meist ausgefallen, geschlossen oder lehnt deinen Hub ab. Die Leute dort sehen deine Beiträge nicht, bis sie sich erholt. Um einen einzelnen Beitrag zu prüfen, nutze **Zustellbericht** im **⋮**-Menü des Beitrags.
<!-- drafts -->

### Entwürfe

Listet gespeicherte Entwürfe aus den Editoren für Beiträge, Artikel, Webseiten, Wikis und Notizen an einem Ort und lässt dich jeden fortsetzen oder verwerfen.
<!-- embed -->

### Einbettungs-Widget

Bettet eine externe http(s)-Seite in einen abgeschotteten iframe mit einer von dir gewählten Höhe ein, sodass der eingebettete Inhalt die umgebende Seite weder per Skript steuern noch umleiten kann.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: füge die **Einbettungs-URL** ein (eine https-Seite oder ein Video), optional mit **Titel** und **Höhe** in Pixeln.

<!-- event_card -->

### Termin-Karte

Eine Schaukarte für einen einzelnen anstehenden Kalendertermin mit Datum, Uhrzeit und Ort. Füge eine pro Termin hinzu, den du hervorheben willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle den **Termin**.

<!-- file_categories -->

### Dateikategorien

Die Kategorien deiner Dateien. Klick eine an, um nur die Dateien im geöffneten Ordner (und seinen Unterordnern) zu zeigen, die sie tragen.
<!-- federation -->

### Föderation

Zeigt, welche Föderationsprotokolle den Hub antreiben, mit Links zum zugrunde liegenden Projekt, damit Besucher sehen, wie der Hub mit dem übrigen Netzwerk verbunden ist.
<!-- filter_posts -->

### Gefilterte Beiträge

Eine kleine Liste von Beiträgen aus deinem Stream, die zu einem Filter passen, etwa **Markiert**, **Folge ich**, **Persönliche Beiträge**, **Direktnachrichten**, **Termine**, **Umfragen** oder **RSS-Feeds**. Füge es mehrmals für mehrere Filter hinzu. Im Bearbeitungsmodus legt das Zahnrad den **Filter** fest, worauf **Beschränken auf** begrenzt (alle, eine Privatsphäre-Gruppe, alle Foren oder ein Forum), wie viele **Angezeigte Beiträge** und **Nur ungelesene**.
<!-- filters -->

### Stream-Filter

Filterfeld in der Seitenleiste für den Netzwerk-Stream – grenzt Beiträge nach Verbindung, Gruppe, Art der Unterhaltung, Tag, Zeitraum und mehr ein, mit einer Option, alles zurückzusetzen.
<!-- guided_tours -->

### Geführte Touren

Listet die interaktiven Schritt-für-Schritt-Touren der App. Klick neben einer Tour auf **Start**, um sie zu beginnen – die App wechselt bei Bedarf auf die richtige Seite und führt dich dann Element für Element hindurch, mit Zurück/Weiter. Klick bei einem Schritt auf **✕** oder daneben, um die Tour vorzeitig zu beenden.
<!-- html_block -->

### HTML-Block-Widget

Zeigt einen Block aus rohem HTML, den du selbst schreibst. Praktisch, um ein Abzeichen, eigene Links oder alles andere einzubetten, was die eingebauten Widgets nicht abdecken.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: gib ihm optional einen **Titel** und wähle die **Inhaltsquelle**: **Eigenes HTML** (eingetippt in **HTML-Inhalt**; Skripte werden entfernt) oder einen **Gespeicherten Block** aus Webseiten → Blöcke.

<!-- backlinks -->

### Verlinkt von

Listet die Wiki-Seiten, Artikel, Karten, Notizen und Beiträge, die per `[[Titel]]` oder eingefügtem Link auf den gerade gelesenen verweisen. Auf Seiten, auf die nichts verweist, ist es ausgeblendet, und Besucher sehen nur Einträge, die sie sehen dürfen. Der Link **Graph** unten öffnet die Karte des ganzen Kanals. Siehe [Links und Graph](links-and-graph).
<!-- content_list -->

### Inhaltsliste

Zeigt deine eigenen Artikel, Webseiten, Karten, Termine und Beiträge nach einer Regel, die du im Bearbeitungsmodus festlegst: welche Arten, ein Hashtag, eine Kategorie oder alles, die Reihenfolge, wie viele und das Aussehen (Liste, Vorschaubilder oder Kacheln). Sie aktualisiert sich selbst, und Besucher sehen nur, worauf sie ohnehin Zugriff haben. Eine leere Liste ist für Besucher ausgeblendet. Du kannst mehrere platzieren, auf jeder Seite. Eine Liste in einer Webseite: siehe [Eigene Inhalte einfügen](composing-posts#inserting-your-own-content).
<!-- topics -->

### Themen

Listet die Hashtags und Kategorien, die du am meisten verwendest. Jeder Eintrag öffnet seine [Themenseite](links-and-graph#topic-pages), und **Alle Themen** zeigt die ganze Liste. Im Bearbeitungsmodus wählst du, wie viele erscheinen und ob als Liste oder Wolke. Du kannst es auf jeder Seite platzieren. Auf einer Themenseite listet **Verwandte Themen** die Namen auf, die bei denselben Inhalten vorkommen.
<!-- graph_filters -->

### Graph-Filter

Sitzt neben dem Graph und entscheidet, was er zeigt: Chips für jede Art von Eintrag, **Unverlinkte Beiträge**, Schalter für **Hashtags** und **Kategorien** (mit **Auswählen**, um einzelne auszublenden) und **Meine Entwürfe anzeigen** auf deinem eigenen Graph. Es lässt sich verschieben, aber nicht entfernen, weil der Graph keinen anderen Platz für diese Einstellungen hat. Siehe [Links und Graph](links-and-graph).
<!-- link_list -->

### Linklisten-Widget

Eine kurze, von Hand gepflegte Liste beschrifteter Links – praktisch für einen Kasten „Ressourcen“ oder „Anderswo“ in deiner Seitenleiste.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: gib ihm optional einen **Titel** und füge dann **Links** hinzu: eine **Bezeichnung** und Adresse für jeden. **Link hinzufügen** fügt eine Zeile hinzu, **Entfernen** löscht eine.

<!-- menu_bar -->

### Menüleiste

Waagerechte Navigationsleiste aus einem deiner gespeicherten Menüs, gedacht für den Bereich oben auf der Seite. Untermenüs öffnen sich am Desktop als Klick-Dropdowns und klappen auf schmalen Bildschirmen in ein Hamburger-Menü zusammen.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle das **Menü** (Menüs entstehen unter Webseiten → Menüs), optional mit **Titel**.

<!-- menu_tree -->

### Menüliste

Senkrechte, mehrstufige Menükarte aus einem deiner gespeicherten Menüs, gedacht für die Seitenleiste. Untermenüs klappen eingerückt als Akkordeon auf.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle das **Menü** (Menüs entstehen unter Webseiten → Menüs), optional mit **Titel**.

<!-- my_subscriptions -->

### Meine Abonnements

Deine eigenen Abonnements im Shop des Kanals, den du gerade ansiehst: was du abonniert hast, bis wann, und eine Schaltfläche **Verlängern**. Es erscheint nur, wenn du dort ein Abonnement hast (oder hattest). Siehe [Warenkorb](cart).
<!-- navigation_tree -->

### Navigation

Aufklappbarer Inhaltsverzeichnis-Baum zum Durchstöbern der Dokumentationsbereiche und -seiten, der beim Lesen deine aktuelle Position hervorhebt.
<!-- notices_panel -->

### Hinweis-Feld

Zeigt System- und Seitenbenachrichtigungen im Nachrichten-Feed deines Dashboards, getrennt von Direktnachrichten und dem allgemeinen Aktivitäts-Feed.
<!-- notifications -->

### Benachrichtigungen

Live-Feed deiner Benachrichtigungen (Erwähnungen, „Gefällt mir“, Kommentare, Verbindungsanfragen und mehr), mit Zähler und schnellem Zugriff, um Einträge als gelesen zu markieren.
<!-- pomodoro -->

### Pomodoro-Widget

Ein einfacher Arbeits-/Pausen-Timer für die Seitenbesitzerin oder den Seitenbesitzer. Da es ein persönliches Werkzeug und kein Seiteninhalt ist, wird es Besuchern nie gezeigt.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: stelle **Fokus-Minuten** und **Pausen-Minuten** ein.

<!-- places -->

### Orte

Eine Karte der Beiträge des Kanals, die einen Ort angehängt haben. Klick einen Marker an, um den Beitrag zu öffnen. Füge es über die Auswahl einer Kanal- oder Profilseite hinzu.
<!-- popular_posts -->

### Beliebte Beiträge

Listet die Beiträge des Kanals mit der meisten Resonanz („Gefällt mir“ und Kommentare), damit Besucher die meistdiskutierten Inhalte finden.
<!-- popular_articles -->

### Beliebte Artikel

Listet die Artikel des Kanals mit der meisten Resonanz und hebt die meistgelesenen oder meistdiskutierten Texte hervor.
<!-- popular_cards -->

### Beliebte Karten

Listet die Karten des Kanals mit der meisten Resonanz und hebt die hervor, auf die Leute am meisten reagiert oder über die sie am meisten gesprochen haben.
<!-- quick_actions -->

### Schnellaktionen

Einschritt-Abkürzungen auf HQ (standardmäßig eine Viertelzeile breit): **Beitrag importieren** holt einen Beitrag von einem anderen Hubzilla- oder Fediverse-Server über seinen Link und öffnet ihn samt Antworten; **Verbinden** schickt eine Verbindungsanfrage an eine Adresse; **Datei hochladen** legt Dateien im obersten Ordner deiner Cloud ab; **Foto aufnehmen** öffnet die Kamera und speichert die Aufnahme ebenfalls dort; **Link merken** speichert einen Link in deinen Lesezeichen; **Neuer Chatraum** erstellt einen Raum und öffnet ihn. Jede Kachel erscheint nur, solange ihre App installiert ist. Für neue Beiträge, Artikel und Notizen gibt es **Schnell verfassen**.
<!-- quick_compose_btns -->

### Schnell verfassen

Eine Reihe von Schnellstart-Schaltflächen für einen neuen Beitrag, eine Direktnachricht, einen Artikel, eine Karte, Notiz oder einen Termin – jede Schaltfläche erscheint nur, wenn die passende App installiert ist.
<!-- quick_composer -->

### Beitragseditor

Ein immer verfügbares Editorfeld für das Dashboard, mit dem du einen neuen Beitrag veröffentlichst, ohne einen eigenen Editor-Bildschirm zu öffnen.
<!-- quick_note -->

### Schnellnotiz

Ein kleines, immer sichtbares Notizfeld, um schnell etwas festzuhalten, ohne die ganze Notizblock-App zu öffnen.
<!-- quotes -->

### Zitat des Tages

Zeigt ein Zitat des Tages, am selben Tag für alle gleich, mit einer Mischen-Schaltfläche für ein zufälliges anderes.
<!-- recet_posts -->

### Neueste Beiträge

Zeigt die neuesten Beiträge eines Kanals von einer entfernten Verbindung und gibt Besuchern einen schnellen Blick auf deren letzte Aktivität, ohne die Seite zu verlassen.
<!-- rss -->

### RSS-Feed-Widget

Zeigt die neuesten Einträge eines RSS- oder Atom-Feeds, den du einrichtest. Füge mehrere Kopien hinzu, um mehr als einem Feed zu folgen.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: setz die **Feed-URL** (eine RSS- oder Atom-Adresse) und wie viele **Anzuzeigende Einträge**.

<!-- saved_searches -->

### Gespeicherte Suchen

Listet die gespeicherten Suchen im Netzwerk-Stream, damit du eine gefilterte Suche mit einem Klick erneut ausführen und nicht mehr benötigte entfernen kannst.
<!-- saved_search_posts -->

### Beiträge einer gespeicherten Suche

Die neuesten Beiträge, die zu einer deiner gespeicherten Suchen passen (speichere vorher eine auf der Netzwerk-Seite). Füge es mehrmals hinzu, eines pro Suche. Das Zahnrad wählt die **Gespeicherte Suche**, wie viele **Angezeigte Beiträge** und **Nur ungelesene**.
<!-- scheduled_posts -->

### Geplante Beiträge

Zeigt Beiträge, die du zur verzögerten Veröffentlichung eingeplant hast, mit ihrem geplanten Zeitpunkt. Das Widget bleibt verborgen, wenn gerade nichts geplant ist.
<!-- service_classes -->

### Diensteklassen

Zeigt die verfügbaren Diensteklassen des Hubs mit ihren Grenzen für Speicher, Kanäle und Verbindungen.
<!-- shop_item_card -->

### Shop-Artikelkarte

Eine Schaukarte für einen einzelnen Artikel aus dem Shop des Kanals, mit einer Schaltfläche zum In-den-Warenkorb-Legen. Füge eine pro Artikel hinzu, den du vorstellen willst.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: wähle den Shop-**Artikel**.

<!-- shop_subscribers -->

### Shop-Abonnenten

Nur für den Shop-Inhaber: die Zahl der aktiven Abonnenten und die, deren bezahlter Zeitraum am ehesten abläuft, mit einem Link zu Mein Shop. Besucher sehen es nie. Siehe [Warenkorb](cart).
<!-- themes_info -->

### Themes-Info

Listet die auf diesem Hub installierten Themes.
<!-- tasks -->

### Aufgaben

Deine To-do-Liste: die Aufgaben deines Kanals plus die To-dos in deinen CalDAV-Kalendern, zwischen denen du mit **Liste** wechselst. Tippe in **Aufgabe hinzufügen…**, um eine anzulegen. Hake eine Aufgabe ab, um sie zu erledigen, und **Erledigt** zeigt die abgeschlossenen. **Aufgabe bearbeiten** setzt ein **Fällig am** und eine **Priorität**. Nur du siehst es.
<!-- tags -->

### Tags

Die Hashtags, die in den Beiträgen des Kanals vorkommen. Ein Klick filtert darauf; ein zweiter Klick hebt den Filter auf. Zwei Einstellungen:

- **Stil** – *Wolke* zeigt Pillen, deren Größe der Häufigkeit des Tags entspricht. *Liste* zeigt Zeilen mit Anzahl und Nutzungsbalken und scrollt innerhalb des Widgets, sobald es mehr sind, als hineinpassen.
- **Regenbogenfarben** – gibt jedem Tag eine eigene Farbe, aus dem Tag-Namen abgeleitet, damit sie bei jedem Besuch gleich bleibt.

Diese Einstellungen liegen im Bearbeitungsmodus unter dem ⚙ (**Konfigurieren**) des Widgets. Jede Kopie behält ihre eigenen.

<!-- upcoming_events -->

### Anstehende Termine

Listet deine Termine der nächsten 30 Tage, mit schnellem Zugriff auf Details oder einen neuen Termin.
<!-- usage_quotas -->

### Nutzung & Kontingente

Zeigt die Ressourcennutzung deines Kontos auf einen Blick – Speicher, Kanäle, Verbindungen und andere Grenzen der Diensteklasse –, mit einem Link zu den vollständigen Konto-Einstellungen.
<!-- welcome -->

### Willkommen

Begrüßt dich mit dem Anzeigenamen deines Kanals. Nur für dich sichtbar – Besucher deines
Kanals sehen es nie.
<!-- weather -->

### Wetter

Zeigt die aktuellen Bedingungen an einem Ort deiner Wahl, mit Temperatur, Wind und einem Wettersymbol, in Celsius oder Fahrenheit.

Im Bearbeitungsmodus klickst du auf das ⚙ (**Konfigurieren**) des Widgets, um es zu ändern: setz den **Ort** und die **Einheiten** (Celsius oder Fahrenheit).

<!-- wiki_list -->

### Wiki-Liste

Listet die Wikis des Kanals, die du sehen darfst, mit Links hinein. Blendet sich ganz aus, wenn du keines der Wikis des Kanals sehen kannst.
