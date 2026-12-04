# Umstieg von anderen PHP-Themes (Redbasic, AdminLTE usw.)

Wenn du Hubzilla schon lange nutzt und deinen Kanal von einem PHP-basierten Theme (Redbasic, AdminLTE usw.) auf Solidified umstellst, solltest du einige Punkte kennen. Manche Funktionen sind gegenseitig kompatibel und werden nahtlos übernommen, manche aber nicht, und über die solltest du Bescheid wissen.


<!-- posts_you_write_here_read_elsewhere -->
## Hier geschriebene Beiträge, anderswo gelesen

Alles, was du veröffentlichst, wird als BBCode gespeichert, egal worin du es getippt hast.
Schreibst du in Markdown, wird es beim Veröffentlichen umgewandelt. Ein hier geschriebener
Beitrag liest sich also in Redbasic, in jedem anderen Theme deines Hubs und in anderen
Netzwerken richtig – es gibt kein Beitragsformat „nur für Solidified“.

Ein paar Einzelheiten:

- **Fett, kursiv, unterstrichen, durchgestrichen, Hervorhebung, Farbe, Größe, Schrift,
  Zitate, Code, Spoiler, Tabellen, Listen und Checklisten** werden genau übernommen.
- **Bilder und Dateien**, die du in den Editor einfügst oder hineinziehst, werden in deinen
  Cloud-Speicher hochgeladen und als Links eingefügt, damit sie für alle laden. (Manche
  Editoren betten ein Bild stattdessen direkt in den Text ein – das wird in den klassischen
  Themes nicht dargestellt, und dieser Editor tut das nie.)
- **Fußnoten** in Markdown werden mit einer Einschränkung übernommen: Der Notiztext
  erscheint als nummerierte Liste am Ende des Beitrags, aber die kleinen Sprunglinks zur
  Notiz funktionieren außerhalb dieses Themes nicht. Hubzillas BBCode kann keine Stelle in
  einem Beitrag als Sprungziel markieren, also gibt es nichts, worin man sie umwandeln
  könnte. Der Text geht nie verloren.

<!-- posts_written_elsewhere_read_here -->
## Anderswo geschriebene Beiträge, hier gelesen

Beiträge, die in Redbasic oder einem anderen Theme verfasst wurden, sind einfacher BBCode
und werden hier normal angezeigt. Ein Beitrag, den du in Markdown geschrieben und dann in
einem klassischen Theme bearbeitet hast, verliert seinen Markdown-Quelltext – ab dann wird
er als BBCode bearbeitet.
