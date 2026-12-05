# Diagramme

Du kannst Flussdiagramme, Sequenzdiagramme, Charts und mehr zeichnen, indem du sie als Text schreibst. Solidified nutzt [Mermaid](https://mermaid.js.org/), um diesen Text beim Anzeigen der Seite in ein Bild zu verwandeln.

![Ein in einer Notiz gezeichnetes Flussdiagramm](../../en/4-creative-tools/diagrams/rendered.png)

<!-- where_diagrams_work -->
## Wo Diagramme funktionieren

- **Wiki**-Seiten (Markdown- und BBCode-Wikis)
- **Artikel**
- **Karten**
- **Webseiten**
- **Notizblock**

Als Codeblock in einen Beitrag getippt, wird ein Diagramm im Netzwerk-Stream und in Kanalbeiträgen **nicht** gezeichnet – dort erscheint es als Code. Nutze stattdessen die Diagramm-Schaltfläche (unten).

<!-- the_diagram_button -->
## Die Diagramm-Schaltfläche

Schalte sie unter **Einstellungen → Funktionen** ein, unter **Editor → Diagrams** (standardmäßig aus; **LaTeX equations** steht daneben). Die Werkzeugleiste des Editors bekommt dann eine Diagramm-Schaltfläche, die ein Fenster öffnet, in dem du das Diagramm tippst und eine Live-Vorschau siehst.

![Das Fenster Diagramm einfügen mit Live-Vorschau](../../en/4-creative-tools/diagrams/dialog.png)

- **Beiträge, Kommentare und Direktnachrichten:** Das Diagramm wird in ein Bild verwandelt und hochgeladen, wie eine LaTeX-Gleichung. Alle sehen das Bild, auch auf anderen Hubs und auf Mastodon. Der Text des Diagramms steht darunter in einem eingeklappten Abschnitt **Diagrammquelle**, damit du oder andere ihn kopieren, ändern und erneut einfügen können.
- **Wiki, Artikel, Karten, Webseiten und Notizblock:** Die Schaltfläche fügt das Diagramm als Text ein, der bei jedem Anzeigen der Seite gezeichnet wird. Du kannst ihn später direkt bearbeiten.

Die Einstellung steuert nur die Schaltfläche. Diagramme, die andere geschrieben haben, werden immer gezeigt, egal ob du sie an hast oder nicht.

<!-- writing_a_diagram -->
## Ein Diagramm schreiben

Setz das Diagramm in einen Codeblock mit der Markierung `mermaid`.

**Markdown:**

````
```mermaid
flowchart LR
    A[Start] --> B{OK?}
    B -->|ja| C[Fertig]
    B -->|nein| A
```
````

**BBCode:**

```
[code=mermaid]
flowchart LR
    A[Start] --> B{OK?}
    B -->|ja| C[Fertig]
    B -->|nein| A
[/code]
```

Die erste Zeile des Blocks sagt, welche Art Diagramm es ist.

<!-- diagram_types -->
## Diagrammarten

| Art | Erste Zeile | Gut für |
|---|---|---|
| Flussdiagramm | `flowchart LR` (oder `graph TD`) | Abläufe, Entscheidungen |
| Sequenzdiagramm | `sequenceDiagram` | Wer wem was schickt, in Reihenfolge |
| Klassendiagramm | `classDiagram` | Datenstrukturen und ihre Beziehungen |
| Zustandsdiagramm | `stateDiagram-v2` | Dinge, die zwischen Zuständen wechseln |
| Gantt-Diagramm | `gantt` | Projektzeitpläne |
| Tortendiagramm | `pie` | Anteile an einem Ganzen |
| User Journey | `journey` | Schritte, die eine Person durchläuft, mit Bewertung |
| Git-Graph | `gitGraph` | Branches und Merges |

<!-- sequence_diagram -->
### Sequenzdiagramm

````
```mermaid
sequenceDiagram
    Alice->>Bob: Hello
    Bob-->>Alice: Hi!
```
````

<!-- class_diagram -->
### Klassendiagramm

````
```mermaid
classDiagram
    Animal <|-- Dog
    Animal : +String name
    Dog : +bark()
```
````

<!-- state_diagram -->
### Zustandsdiagramm

````
```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Published
    Published --> [*]
```
````

<!-- gantt_chart -->
### Gantt-Diagramm

````
```mermaid
gantt
    title Release
    dateFormat YYYY-MM-DD
    section Dev
    Build :a1, 2026-10-01, 10d
    Test  :after a1, 5d
```
````

<!-- pie_chart -->
### Tortendiagramm

````
```mermaid
pie title Pets
    "Dogs" : 386
    "Cats" : 85
```
````

<!-- user_journey -->
### User Journey

````
```mermaid
journey
    title Posting
    section Write
      Draft post: 5: Me
      Publish: 3: Me
```
````

<!-- git_graph -->
### Git-Graph

````
```mermaid
gitGraph
    commit
    branch feature
    commit
    checkout main
    merge feature
```
````

Die vollständige Syntax für jede Art steht in der [Mermaid-Dokumentation](https://mermaid.js.org/intro/syntax-reference.html).

<!-- good_to_know -->
## Gut zu wissen

- **Ein Fehler zerstört nur dieses Diagramm.** Hat der Text einen Syntaxfehler, zeigt dieser Block Mermaids Fehlerbild; der Rest der Seite bleibt unberührt. Bearbeite die Seite und korrigiere den Text.
- **Andere Hubs und Apps sehen den Text.** Wer deine Seite in klassischem Hubzilla oder auf einem anderen Server liest, sieht den Quelltext des Diagramms als Codeblock, nicht das Bild.
- **Farben folgen beim Laden der Seite deinem Theme.** Wechselst du zwischen hellem und dunklem Theme, lade die Seite neu, um schon angezeigte Diagramme neu einzufärben.
- **Das erste Diagramm braucht einen Moment.** Der Zeichencode wird erst heruntergeladen, wenn du zum ersten Mal eine Seite mit Diagramm öffnest, damit Seiten ohne Diagramm schnell bleiben.

Für handgezeichnete Skizzen statt Text siehe [Excalidraw](excalidraw).
