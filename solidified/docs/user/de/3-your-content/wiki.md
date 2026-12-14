# Wiki

Die Wiki-App bietet gemeinsam bearbeitbare Seiten, die an einen Kanal gebunden sind. Sie eignet sich für Dokumentation, Projektnotizen, FAQs oder alle Inhalte, die mit der Zeit wachsen sollen.

Geh zu `/wiki/<nick>`, um die Wikis eines Kanals zu sehen.

![Wiki-Liste mit den verfügbaren Wiki-Namen](../../en/3-your-content/wiki/wikis.png)

<!-- wiki_structure -->
## Aufbau eines Wikis

Ein Kanal kann **mehrere Wikis** haben – jedes Wiki ist wie eine Mini-Website mit eigenen Seiten.

- Die **Wiki-Liste** (`/wiki/<nick>`) zeigt alle Wikis dieses Kanals.
- Klick einen Wiki-Namen an, um es zu öffnen und seine Seiten zu sehen.
- Die **Seitenansicht** listet alle Seiten des Wikis.
- Klick einen Seitentitel an, um die Seite zu lesen.

![Seitenliste innerhalb eines Wikis](../../en/3-your-content/wiki/pages.png)

<!-- reading_a_wiki_page -->
## Eine Wiki-Seite lesen

Wiki-Seiten werden in BBCode oder Markdown geschrieben und als formatiertes HTML dargestellt. Eine Brotkrumenleiste oben zeigt, wo du bist. Mermaid-Codeblöcke werden als Diagramme gezeichnet – siehe [Diagramme](diagrams).

![Einzelne Wiki-Seite mit dargestelltem Inhalt und Brotkrumenleiste](../../en/3-your-content/wiki/page.png)

<!-- editing_pages -->
## Seiten bearbeiten

Hast du die Berechtigung (Kanalbesitzer oder freigegebene Bearbeiter), klick auf einer Seite auf **Bearbeiten**, um ihren Inhalt zu ändern. Änderungen werden beim Absenden sofort gespeichert.

Auf Hubs mit dem Live-Dienst bearbeiten alle, die dieselbe Seite bearbeiten, einen gemeinsamen **Live-Entwurf**: Ihr seht das Tippen der anderen sofort, und eine Zeile unter dem Text nennt, wer sonst dabei ist. Der Entwurf ist geteilt, nicht veröffentlicht: Ins Wiki kommt er, wenn jemand auf **Speichern** klickt, als eine Revision. Beim Live-Bearbeiten kannst du in der visuellen Ansicht bleiben, außer die Seite enthält Formatierungen, die diese Ansicht umschreiben würde; dann wechselt sie in die Quelltextansicht. Rückgängig nimmt nur deine eigenen Änderungen zurück.

![Bearbeitungsansicht einer Wiki-Seite mit Texteditor](../../en/3-your-content/wiki/edit.png)

<!-- creating_new_pages -->
## Neue Seiten anlegen

Mit der Schaltfläche **Neue Seite** (falls du die Berechtigung hast) fügst du dem aktuellen Wiki eine Seite hinzu. Gib ihr einen Titel und schreib den Inhalt.

> **Hinweis:** Die Wiki-App muss auf dem Kanal installiert sein. Siehst du auf einem Kanal keinen Wiki-Tab, ist die App dort nicht aktiv.

<!-- wiki_list_widget -->
## Widget Wiki-Liste

Eine Verknüpfung in der rechten Seitenleiste mit allen Wikis des aktuellen Kanals. Klick einen Namen an, um direkt zu den Seiten dieses Wikis zu springen; ein Schloss-Symbol markiert Wikis mit eingeschränktem Zugang. Auf Wiki-Seiten standardmäßig sichtbar.
