# Links und Graph

Verlinke deine Wiki-Seiten, Artikel, Karten, Webseiten, Notizen und Beiträge miteinander, und Solidified behält den Überblick. Jede Seite zeigt, was auf sie verlinkt, und der **Graph** zeichnet eine Karte davon, wie alle deine Texte zusammenhängen.

<!-- making_a_link -->
## Einen Link setzen

Es gibt zwei Wege, einen deiner Texte mit einem anderen zu verlinken.

<!-- by_title_double_brackets -->
### Über den Titel: `[[doppelte Klammern]]`

Setz einen Titel irgendwo in einem Beitrag, einer Notiz, einem Artikel, einer Karte oder einer Wiki-Seite in doppelte eckige Klammern:

```
Mehr dazu habe ich in [[Sauerteig-Ansatz]] geschrieben.
```

Um andere Wörter als den Titel zu zeigen, schreib sie nach einem `|`:

```
Siehe [[Sauerteig-Ansatz|meine Ansatz-Notizen]].
```

Der Link führt zu der Seite mit diesem Titel: zuerst eine Wiki-Seite, dann ein Artikel, eine Karte oder Webseite. Groß- und Kleinschreibung spielt keine Rolle. Innerhalb eines Wikis sucht `[[Titel]]` zuerst im selben Wiki, wie es Hubzillas Wikis schon immer tun.

Um genau zu sein oder etwas zu erreichen, was ein reiner Titel nicht kann, sag, was du meinst:

| Schreib | Verlinkt auf |
|-------|----------|
| `[[Titel]]` | Eine Seite in diesem Wiki (wenn du in einem bist), sonst jede Wiki-Seite, jeden Artikel, jede Karte oder Webseite mit diesem Titel |
| `[[Anderes Wiki/Seite]]` | Die Seite *Seite* im Wiki *Anderes Wiki* |
| `[[article:Titel]]` | Deinen Artikel mit diesem Titel oder diesem Linknamen (Slug), z. B. `[[article:homelab-overview]]` |
| `[[card:Titel]]` | Deine Karte mit diesem Titel oder Linknamen |
| `[[page:Titel]]` | Deine Webseite mit diesem Titel oder Seitenlink, z. B. `[[page:about/team]]` |

Alle nehmen auch eine Beschriftung: `[[article:homelab-overview|der Bauplan]]`. Ein Link auf einen Artikel oder eine Karte zeigt nur den Titel, ohne den Teil `article:`.

Das funktioniert überall: in Wiki-Seiten, Artikeln, Karten, Notizen, Webseiten und Beiträgen.

**In Beiträgen und Kommentaren** wird ein `[[ ]]`, das etwas trifft, beim Speichern in einen gewöhnlichen vollständigen Link (`https://dein-hub/…`) umgewandelt. Beiträge gehen an andere Hubs, die deine Titel nicht nachschlagen können; so funktioniert der Link für alle, auch für Leute mit klassischem Hubzilla. Ein `[[ ]]`, das noch nichts trifft, bleibt so, wie du es geschrieben hast. Links auf Notizen werden nicht umgewandelt, da niemand sonst deine Notizen öffnen kann.

Hat noch nichts diesen Titel, zeigt ein Klick auf den Link die Meldung, dass es noch keine solche Seite gibt, und der Graph kann ihn als Eintrag *Noch nicht geschrieben* zeigen (siehe *Entwürfe und Noch nicht geschrieben* unten). Eine praktische Erinnerung an Seiten, die du schreiben wolltest.

<!-- by_pasting_a_link -->
### Durch Einfügen eines Links

Füge die Adresse einer deiner eigenen Wiki-Seiten, Artikel, Karten, Webseiten oder Beiträge ein, als einfache URL oder mit der Link-Schaltfläche im Editor. Beides zählt.

In **Beiträgen** füge die vollständige Adresse ein (`https://dein-hub/articles/…`): Ein Beitrag reist zu anderen Hubs, wo eine kurze Adresse `/articles/…` auf *deren* Seite zeigen würde. In Wiki-Seiten, Artikeln und Karten, die nur auf deinem Hub erscheinen, reicht eine kurze Adresse.

Links auf die Kanäle anderer Leute oder auf andere Websites zählen nicht. Im Graph geht es um deine eigenen Texte.

<!-- linked_from -->
## „Verlinkt von“

Auf einer Wiki-Seite, einem Artikel, einer Karte oder einem Beitrag listet das Widget **Verlinkt von** in der rechten Seitenleiste alles, was darauf verlinkt. Klick einen Eintrag an, um dorthin zu gehen. Die Form daneben sagt dir, was für ein Eintrag es ist (siehe *Formen* unten). Das Widget ist ausgeblendet, wenn nichts auf die Seite verlinkt.

Du kannst es wie jedes andere Widget verschieben oder entfernen (siehe [Widgets](widgets)) und auch in den Fußbereich einer Seite setzen.

<!-- the_graph -->
## Der Graph

Der Graph ist eine optionale Funktion. Schalte ihn unter **Einstellungen → Integrationen** ein; danach erscheint er in deinem Menü und als Tab **Graph** auf deinem Kanal. Öffne **Graph** im Menü oder klick auf den Link **Graph** unten im Widget *Verlinkt von*. Du siehst eine Karte deiner Texte:

![Der Graph mit dem Filterfeld in der Seitenleiste](../../en/3-your-content/links-and-graph/graph.png)

- Jede **Form** ist eine Wiki-Seite, ein Artikel, eine Karte, Webseite, Notiz oder ein Beitrag (siehe *Formen* unten). Je größer die Form, desto mehr Links hat sie.
- Jede **Linie** ist ein Link zwischen zweien davon.
- Schalte im Feld *Graph-Filter* **Hashtags** oder **Kategorien** ein, um zu sehen, was deine Texte gemeinsam haben: Jeder Hashtag und jede Kategorie wird eine eigene Form, mit einer gestrichelten Linie zu jedem Eintrag, der sie trägt, sodass sich Verwandtes darum sammelt. Ein Hashtag oder eine Kategorie an nur einem Eintrag wird nicht gezeigt, da sie nichts verbindet. Klick eine an, um ihre Einträge zu listen, oder **Öffnen**, um die Beiträge deines Kanals danach gefiltert zu sehen.
- Wiki-Seiten, Artikel, Karten, Webseiten, Notizen und deine 500 neuesten Beiträge erscheinen immer, auch ohne Links. Ältere Beiträge erscheinen, wenn sie auf etwas verlinken oder etwas auf sie verlinkt.
- Schalte den Chip **Unverlinkte Beiträge** aus, um Beiträge ohne Links auszublenden (gezählt werden nur Links zu den gezeigten Arten, und Hashtags oder Kategorien, solange die an sind).
- Werden nur wenige Einträge gezeigt, ist jeder beschriftet. In einem größeren Graph nur die am stärksten verlinkten, damit sich die Namen nicht stapeln. Zoome hinein oder fahr darüber, um den Rest zu sehen.

| Um … | Tu das |
|-----|---------|
| die Details eines Eintrags zu sehen | Klick ihn an. Ein kleines Feld zeigt, worauf er verlinkt und was auf ihn verlinkt; klick dort einen Namen an, um hinzuspringen, oder **Öffnen**, um zum Eintrag zu gehen. **Esc** oder **×** schließt es. |
| die Nachbarn eines Eintrags zu sehen | Fahr darüber. Seine Links leuchten auf, alles andere verblasst, und sein Name erscheint direkt darüber. |
| Dinge zu verschieben | Zieh einen Eintrag |
| zu schwenken | Zieh den leeren Hintergrund |
| zu zoomen | Scroll mit dem Mausrad. Beim Hineinzoomen erscheinen Namen für jeden Eintrag. |
| alles zu sehen | Klick auf **Alles einpassen** (oben rechts auf der Karte), um so zu zoomen, dass alles hineinpasst |
| neu anzufangen | Klick auf **Ansicht zurücksetzen**, neben Alles einpassen |
| nur bestimmte Arten zu zeigen | Nutze das Feld **Graph-Filter** in der rechten Seitenleiste (am Handy öffnest du es mit **Bereich** in der unteren Leiste). Klick einen Chip an, um eine Art ein- oder auszuschalten; unter Hashtags und Kategorien lässt dich **Auswählen** einzelne ausblenden (etwa einen Tag, der an allem hängt). Deine Wahl wird in diesem Browser gespeichert. *Noch nicht geschrieben*, Hashtags und Kategorien starten ausgeschaltet. |
| etwas zu finden | Tippe in **Im Graph suchen…**. Passende Einträge bleiben hell, der Rest verblasst. |

<!-- shapes -->
### Formen

Jede Art von Eintrag hat ihre eigene Form und auch ihre eigene Farbe:

| Form | Art |
|-------|------|
| Kreis | Beitrag |
| Quadrat | Artikel |
| Raute | Karte |
| Sechseck | Webseite |
| Dreieck | Notiz |
| Stern | Wiki-Seite |
| Gestrichelter grauer Ring | Noch nicht geschrieben |
| Plus | Hashtag |
| Fünfeck | Kategorie |

Eine **gefüllte** Form ist veröffentlicht. Eine **hohle** Form (nur der Umriss) ist ein Entwurf.

<!-- drafts_and_not_yet_written -->
### Entwürfe und Noch nicht geschrieben

Die beiden können ähnlich aussehen, sind aber verschiedene Dinge.

- Ein **Entwurf** ist ein echter Eintrag, den du begonnen und gespeichert, aber noch nicht veröffentlicht hast: ein Beitrag, Artikel, eine Karte, Webseite, Notiz oder Wiki-Seite. Er hat einen Titel und Text, also erscheinen Links darin als Linien, die *von ihm aus* gehen. Entwürfe gehören nur dir: Sie erscheinen nur auf deinem eigenen Graph und nur, wenn du im Feld Graph-Filter **Meine Entwürfe anzeigen** einschaltest (anfangs aus). Besucher sehen sie nie, und sie erscheinen nie unter *Verlinkt von*. **Öffnen** führt dich zu der Seite, auf der diese Art Entwurf gelistet ist, z. B. deine Artikel-Seite für einen Artikelentwurf.
- **Noch nicht geschrieben** ist überhaupt kein Eintrag. Es ist ein Titel, auf den etwas mit `[[Titel]]` verlinkt, obwohl es noch nichts mit diesem Titel gibt. Er hat keinen Text, also kommen Linien immer nur *bei ihm an*, und es gibt nichts zu öffnen. Sobald du etwas mit diesem Titel schreibst, wird er zu diesem Eintrag.

Enthält zum Beispiel ein Artikelentwurf *Brau-Notizen* `[[Gärung]]` und du hast nichts namens *Gärung*, zeigt der Graph ein hohles Quadrat (den Entwurf) mit einer Linie zu einem gestrichelten grauen Ring (*Gärung*, noch nicht geschrieben). Ein Eintrag *Noch nicht geschrieben* kann auch aus veröffentlichten Texten kommen, nicht nur aus Entwürfen.

<!-- topic_pages -->
## Themenseiten

Eine Themenseite sammelt alles, was du unter einem Namen geschrieben hast: Artikel, Webseiten, Karten, Termine und Beiträge, jeweils in einem eigenen Abschnitt. Ein Hashtag und eine Kategorie mit demselben Namen teilen sich eine Seite.

- **Öffnen** kannst du sie vom Graphen aus: Wähle einen Hashtag oder eine Kategorie und klick auf **Öffnen**. Auch das Widget **Themen** verlinkt sie, und `/topic/<dein Kanalname>` listet alle auf.
- **Eingrenzen** kannst du mit den Schaltflächen oben oder mit **Alle zeigen** neben einem Abschnitt.
- **Einleitung hinzufügen**: **⋯ → Einleitungsseite wählen** setzt eine deiner Webseiten an den Anfang. Wer diese Seite nicht sehen darf, sieht die Einleitung nicht.
- Das Feed-Symbol liefert einen Feed der öffentlichen Inhalte, und das Graph-Symbol zeigt das Thema auf der Karte.

Besucher sehen nur, worauf sie ohnehin Zugriff haben. Deine Notizen zum Thema stehen in einem letzten Abschnitt, den nur du siehst. Themenseiten gehören zum Graphen: Schaltest du ihn aus, verschwinden sie.

<!-- what_visitors_see -->
## Was Besucher sehen

Solange der Graph eingeschaltet ist, können andere ihn über den Tab auf deinem Kanal (oder unter `/graph/<dein Kanalname>`) öffnen und das Widget *Verlinkt von* auf deinen Seiten sehen, aber nur für Dinge, die sie ohnehin sehen dürfen:

- Deine **Notizen** werden niemandem sonst gezeigt.
- Ein privater Artikel, eine private Karte, Wiki-Seite oder ein privater Beitrag erscheint nur den Leuten, mit denen er geteilt ist.
- Ein Link erscheint nur, wenn der Besucher beide Enden sehen kann.

<!-- good_to_know -->
## Gut zu wissen

- Ein neuer Link erscheint, sobald du speicherst. Bearbeitest du stattdessen in klassischem Hubzilla, kann es bis zu 15 Minuten dauern, bis er erscheint.
- Text im Stil `[[i]]` in alten BBCode-Listen gilt nicht als Link: Titel brauchen mindestens zwei Zeichen und dürfen nicht mit `/` beginnen.
- Einen deiner eigenen Beiträge in einem anderen zu teilen oder zu zitieren zählt als Link zwischen ihnen.

<!-- related_posts -->
## Ähnliche Beiträge

Unabhängig von Links kann beim Öffnen eines Beitrags (als Popup, seitlich angedockt oder in der Vollansicht) unten eine kurze Liste **Ähnliche Beiträge** erscheinen: bis zu drei Beiträge, die Hashtags oder Kategorien mit ihm teilen. Ist nichts verwandt, wird nichts gezeigt. In der Vollansicht steht sie unter dem Beitrag, die Kommentare in ihrer eigenen Spalte.

<!-- related -->
## Verwandt

- [Suchen und springen](search): jeden dieser Einträge nach Name oder Text finden
- [Wiki](wiki), [Artikel](articles), [Karten](cards), [Notizblock](notepad)
