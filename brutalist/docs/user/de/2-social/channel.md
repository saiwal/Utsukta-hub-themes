# Kanalseiten

Ein **Kanal** ist eine Hubzilla-Identität – dein öffentliches Profil und deine Pinnwand. Jede Person hat mindestens einen Kanal. Kanäle können Menschen, Projekte, Gemeinschaften oder alles andere darstellen.

<!-- visiting_a_channel -->
## Einen Kanal besuchen

Geh zu `/channel/<nick>` (z. B. `/channel/alice`). Du siehst:

- den **Profilkopf** des Kanals (Name, Foto, Beschreibung)
- einen Feed der **öffentlichen Beiträge** des Kanals
- die **Tabs** des Kanals (Fotos, Artikel, Wiki usw.), falls aktiviert

![Kanalseite mit Profilkopf und Beitrags-Feed](../../en/2-social/channel/channel.png)

<!-- profile_header -->
## Profilkopf

Der Profilkopf zeigt:
- **Titelbild** (Bannerbild)
- **Avatar** (Profilfoto)
- **Anzeigename** und Kanaladresse
- **Kurzbeschreibung**
- **Folgen-/Verbinden-Schaltfläche** (falls ihr noch nicht verbunden seid)

![Profilkopf mit Avatar, Titelbild, Name und Verbinden-Schaltfläche](../../en/2-social/channel/header.png)

<!-- channel_tabs -->
## Kanal-Tabs

Oben im Inhaltsbereich eines Kanals siehst du eventuell Tabs für installierte Apps:

- **Pinnwand** – die Beiträge des Kanals
- **Fotos** – Fotoalben
- **Artikel** – veröffentlichte Artikel
- **Wiki** – gemeinsame Wiki-Seiten
- **Dateien** – geteilte Dateien
- **Kalender** – Termine

Welche Tabs erscheinen, hängt davon ab, welche Apps die Kanalbesitzerin oder der Kanalbesitzer installiert und öffentlich gemacht hat.

![Die Tabs eines besuchten Kanals im linken Menü](../../en/2-social/channel/tabs.png)

<!-- viewing_your_own_channel -->
## Deinen eigenen Kanal ansehen

Besuchst du deinen eigenen Kanal (`/channel/<dein-nick>`), kannst du:
- genau sehen, was Besucher sehen
- deine kanalbezogenen Einstellungen und Tabs erreichen
- den Beitragseditor sehen, falls du ihn auf deiner Pinnwand eingerichtet hast

<!-- sort_order -->
## Sortierung

Die Werkzeugleiste der Pinnwand hat links eine Sortiersteuerung, rechts gruppiert den
Ansichtsumschalter und die Schaltflächen für Verfassen, Direktnachricht und Suche.

Auf deinem eigenen Kanal bestimmst du in den Einstellungen des Kanal-Feed-Widgets
(Bearbeitungsmodus, ⚙), welche Darstellungen der Umschalter anbietet – auch Zeitung und
Sammelalbum. Ist nur eine enthalten, gibt es keinen Umschalter.

Eine Kanal-Pinnwand bietet fünf Sortierungen:

- **Neueste** – neueste Beiträge zuerst. Der Standard.
- **Aktiv** – Threads mit der jüngsten Antwort zuerst.
- **Top** – die Beiträge mit den meisten „Gefällt mir“.
- **Meist diskutiert** – die Beiträge mit den meisten Antworten.
- **Ohne Threads** – eine flache, chronologische Liste aller Aktivitäten, mit Kommentaren und
  Reaktionen.

Top und Meist diskutiert nehmen auch einen Zeitraum – **Heute / Woche / Monat / Jahr /
Gesamt** –, der in der Bezeichnung erscheint, etwa *Top (Monat)*. Sie starten mit Heute;
auf Monat oder Gesamt zu erweitern ist ein guter Weg, die bestbewerteten Beiträge von
jemandem zu überfliegen.

Zwei Sortierungen aus dem Netzwerk-Stream fehlen hier bewusst: **Angesagt** und
**Kontrovers**. Beide sind dafür gebaut, die Beiträge vieler Leute gegeneinander zu ordnen,
und keine sagt über die Pinnwand einer einzelnen Person etwas Sinnvolles. Die ausführliche
Erklärung jeder Sortierung steht unter [Netzwerk](network).

Beachte: **Angeheftete Beiträge bleiben angeheftet** – unter jeder Sortierung außer Ohne Threads.

<!-- profile_detail -->
## Profildetails

Klick auf den Profilkopf oder einen eigenen Link **Über**, um das volle Profil zu sehen:
- Heimatort
- Homepage
- Geschlecht / Geburtstag (falls geteilt)
- Über-Text
- Schlagwörter / Interessen

![Vollständige Profildetailseite](../../en/2-social/channel/profile.png)

<!-- following_connecting -->
## Folgen / Verbinden

Bist du angemeldet und besuchst den Kanal von jemand anderem:
- Klick auf **Folgen** oder **Verbinden**, um eine Verbindungsanfrage zu schicken.
- Sobald sie angenommen ist, erscheinen die Beiträge im Netzwerk-Stream.

Verbindungen lassen sich in **Privatsphäre-Gruppen** ordnen – siehe [Verbindungen](connections).

<!-- connections_widget -->
## Widget Verbindungen

Zeigt einige Verbindungen des Kanals als Avatare, mit einem Link zur ganzen Liste. Erscheint auf Kanal- und Profilseiten.

<!-- popular_posts_widget -->
## Widget Beliebte Beiträge

Eine kurze Liste der Beiträge des Kanals mit den meisten „Gefällt mir“ oder Kommentaren, damit Besucher direkt zu den Höhepunkten springen.

<!-- categories_widget -->
## Widget Kategorien

Listet die Kategorien der Beiträge dieses Kanals. Klick eine an, um den Feed auf diese Kategorie zu filtern; ein zweiter Klick hebt den Filter auf.

<!-- tags_widget -->
## Widget Tags

Eine Tag-Wolke der Hashtags in den Beiträgen dieses Kanals – nach Häufigkeit skaliert. Klick einen Tag an, um den Feed darauf zu filtern.

<!-- archive_widget -->
## Widget Archiv

Eine aufklappbare Jahr/Monat-Liste der Beitragsgeschichte des Kanals. Klick einen Monat an, um den Feed auf Beiträge aus diesem Monat zu filtern.

<!-- pinned_post_widget -->
## Widget Angehefteter Beitrag

Eine optionale Schaukarte, die einen bestimmten Beitrag deiner Wahl hervorhebt, mit einem Link dorthin. Standardmäßig nicht sichtbar – füge sie über die Widget-Auswahl hinzu und wähle dann über ihr Zahnrad, welcher Beitrag gezeigt wird. Füge mehrere Kopien hinzu, um mehr als einen Beitrag anzuheften.

<!-- tag_list_widget -->
## Widget Tag-Liste

Eine alternative, schlichte Listendarstellung des Tags-Widgets, für Seiten, auf die eine Wolke nicht gut passt. Nur auf Wunsch – auch dort nicht standardmäßig sichtbar, wo das normale Tags-Widget es ist.

<!-- category_cloud_widget -->
## Widget Kategorie-Wolke

Eine alternative Wolkendarstellung des Kategorien-Widgets. Nur auf Wunsch, in der Auswahl als Alternative zur Standard-Liste angeboten.

<!-- archive_grid_widget -->
## Widget Archiv-Raster

Eine alternative Kalenderraster-Darstellung des Archiv-Widgets, die Monate als Raster statt als aufklappbare Liste zeigt. Nur auf Wunsch.
