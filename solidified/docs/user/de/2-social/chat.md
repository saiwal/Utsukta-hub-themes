# Chat

Die Chat-App (`/chat/<nick>`) bietet Echtzeit-Chaträume, die an einen Kanal gebunden sind. Ein Kanal kann mehrere Chaträume haben, jeder mit eigenem Thema und eigenen Zugriffseinstellungen.

![Seite mit der Liste der Chaträume](../../en/2-social/chat/rooms.png)

<!-- chatroom_list -->
## Liste der Chaträume

Die Chat-Hauptseite zeigt alle Chaträume dieses Kanals:
- Raumname
- Beschreibung (falls gesetzt)
- Zahl der aktuellen Teilnehmer (falls sichtbar)

Klick auf einen Raumnamen, um ihn zu betreten.

![Liste der Chaträume mit Namen und Beschreibungen](../../en/2-social/chat/rooms.png)

<!-- inside_a_chatroom -->
## In einem Chatraum

Im Raum siehst du:
- **Nachrichtenverlauf** – scrollbares Protokoll der letzten Nachrichten
- **Eingabefeld** – unten, zum Tippen und Senden
- **Teilnehmerliste** – der Personen-Knopf in der Titelleiste zeigt, wer im Raum ist

Fahre mit der Maus über Bild oder Namen eines Absenders oder über jemanden in der Teilnehmerliste (am Handy: tippen), um die Karte der Person zu sehen: Profil-Link, Verbinden, Nachricht und die anderen Aktionen, die du von Beiträgen kennst. Direktnachrichten im Messenger funktionieren genauso.

![Chatraum mit Nachrichtenverlauf, Eingabefeld und Teilnehmerliste](../../en/2-social/chat/room.png)

<!-- sending_a_message -->
## Eine Nachricht senden

Tippe ins Eingabefeld unten und drück **Enter** (oder klick die Senden-Schaltfläche), um deine Nachricht zu schicken. Nachrichten erscheinen sofort für alle im Raum.

<!-- new-message_alerts -->
## Hinweise auf neue Nachrichten

Jedes Chatfenster hat in seiner Titelleiste eine Glocken-Schaltfläche, die für diesen Raum durch drei Modi schaltet:
- **Ton** – ein kurzer Klang, wenn jemand anderes schreibt
- **Push** – eine Browser-Benachrichtigung (dein Browser fragt beim ersten Mal nach der Erlaubnis)
- **Stumm** – kein Hinweis (der Standard)

Hinweise kommen nur, solange du nicht auf den Raum schaust – der Tab im Hintergrund ist, der Browser nicht im Fokus oder das Fenster minimiert – und nur, solange das Chatfenster offen ist. Deine Wahl wird pro Raum in diesem Browser gespeichert.

<!-- unread_rooms -->
## Ungelesene Räume

Ein Raum mit Nachrichten, die du noch nicht gesehen hast, bekommt einen kleinen farbigen Punkt neben seinem Namen – in der Raumliste der Chat-Seite, im Widget Chatrooms und im Widget Räume mit Lesezeichen. Das Öffnen des Raums entfernt ihn. Deine eigenen Nachrichten zählen nie als ungelesen.

Der Eintrag **Chat** in der Navigation zeigt außerdem, wie viele *deiner eigenen* Räume ungelesene Nachrichten haben. Er prüft etwa einmal pro Minute, solange der Tab sichtbar ist, also kann eine neue Nachricht bis zu einer Minute brauchen, bis sie erscheint.

Der Ungelesen-Stand liegt in deinem Browser: Liest du einen Raum am Handy, verschwindet der Punkt am Laptop nicht. Räume, die du vor Einführung dieser Funktion nie geöffnet hattest, gelten anfangs als gelesen.

<!-- leaving_a_room -->
## Einen Raum verlassen

Verlass die Chatraum-Seite, um den Raum zu verlassen. Du kannst jederzeit zurückkehren und den jüngsten Verlauf lesen.

<!-- visiting_someone_elses_chat -->
## Den Chat von jemand anderem besuchen

Geh zu `/chat/<deren-nick>`, um die öffentlichen Chaträume eines anderen Kanals zu sehen. Mit Berechtigung kannst du beitreten und mitmachen.

> **Hinweis:** Die Chat-App muss auf dem Kanal installiert sein. Die Raumbesitzerin oder der Raumbesitzer kann den Zugang auf bestimmte Verbindungen oder Gruppen beschränken.

<!-- invitations_and_rooms_on_other_hubs -->
## Einladungen und Räume auf anderen Hubs

Legt die Besitzerin oder der Besitzer einen Raum an, der auf bestimmte Leute beschränkt ist, kann sie **Notify invited members** anhaken – jede eingeladene Person bekommt einen privaten Beitrag mit einem Link zum Raum. Der Link meldet dich beim Folgen auf dem Hub der Besitzerin an, sodass der Raum dich erkennt, auch wenn dein Kanal woanders lebt.

Um den Raum für später zu behalten, klick auf das Lesezeichen-Symbol neben dem Raumlink (**Diesen Link als Lesezeichen speichern**): Er wird direkt in deine **Räume mit Lesezeichen** gespeichert. (Bei einer älteren Einladung heißt das gespeicherte Lesezeichen „Join here“ – benenne es auf der Lesezeichen-Seite um.) Du kannst auch den Raum öffnen und seine Lesezeichen-Schaltfläche klicken. Besuchst du einen Raum auf dem Hub von jemand anderem, öffnet diese Schaltfläche **deinen eigenen Hub** in einem neuen Tab mit einer Karte „Diesen Chatraum als Lesezeichen speichern“: prüfe den Titel, klick auf **Speichern**, dann **Zurück zum Raum**.

Ein Chatfenster hier kann nur Räumen auf deinem eigenen Hub beitreten. Ein gemerkter Raum auf einem anderen Hub öffnet sich auf diesem Hub in einem neuen Tab, angemeldet als du – direkt im Raum, ganzseitig, wenn auch dieser Hub diese Oberfläche nutzt.

Gemerkte Räume auf einem anderen Hub bekommen ebenfalls einen Ungelesen-Punkt und zählen zum Chat-Zähler, **wenn dieser Hub auch diese Oberfläche nutzt**: Das Merken des Raums bittet den Hub der Besitzerin, deinem Bescheid zu geben, wenn jemand schreibt. Das passiert höchstens alle 5 Minuten pro Raum und nicht, während du im Raum bist. Ein Klick auf das Lesezeichen entfernt den Punkt. Räume auf einem Hub, der nur klassisches Hubzilla nutzt, bekommen nie einen Punkt.

Für so einen Raum kannst du auch eine **Push-Benachrichtigung** bekommen: Klick auf die Glocke in seiner Zeile im Widget Räume mit Lesezeichen. Beim ersten Mal fragt dein Browser nach der Erlaubnis für Benachrichtigungen. Push ist standardmäßig aus, wird pro Raum eingestellt und folgt derselben 5-Minuten-Grenze. Ein Tipp auf die Benachrichtigung öffnet den Raum auf seinem Hub, angemeldet als du.

<!-- matrix_in_messenger -->
## Matrix im Messenger

Der Messenger kann auch deine [Matrix](https://matrix.org)-Unterhaltungen aufnehmen. Schalte **Matrix** unter **Einstellungen → Integrationen** ein, öffne im Messenger den Tab **Matrix** und melde dich mit deinem Matrix-Konto an. Das Konto bleibt in diesem Browser: Der Hub sieht weder dein Passwort noch deine Nachrichten.

- **Emojis** – der Smiley-Knopf öffnet dieselbe Auswahl wie bei Beiträgen, mit denselben zuletzt benutzten, und `:` plus ein paar Buchstaben schlägt beim Tippen welche vor. Die eigenen Emojis des Hubs fehlen, weil andere Matrix-Apps sie nicht anzeigen könnten.
- **Reaktionen** – fahre mit der Maus über eine Nachricht (am Handy sind die Knöpfe immer da) und wähle eine der schnellen Reaktionen oder **Weitere Emojis** für alle.
- **Dateien senden** – von deinem Gerät, aus Dateien und Fotos oder direkt von der Kamera; Einfügen und Hineinziehen geht auch. Die andere Seite bekommt eine **Kopie**: Deine eigene Datei bleibt so privat, wie sie war, aber wenn du sie später löschst, holt das die Kopie nicht zurück.
- **In Dateien speichern** – das **⋯** neben einem empfangenen Anhang speichert ihn in deinen Dateien im Ordner `matrix`, den nur du öffnen kannst. Gibst du diesen Ordner frei, wird dort nichts mehr gespeichert, bis er wieder privat ist. Ein verschlüsselter Anhang liegt dort *unverschlüsselt*, wer diesen Hub betreibt, könnte ihn also lesen; mit **Herunterladen** kommt er nicht auf den Hub.
- **In Matrix senden** – solange du angemeldet bist, gibt es diesen Eintrag unter **Teilen** bei Beiträgen, Fotos und Dateien. Ein Beitrag geht als Link, ein Foto oder eine Datei als Kopie – oder ebenfalls als Link, wenn du vorher einen Gast-Link gewählt hast.
- **Ungelesen** – die Zahl am Messenger im Menü zählt die Unterhaltungen mit etwas Neuem, Chaträume und Matrix zusammen. Eine unbeantwortete Einladung zählt mit.
- **Hinweise** – die Glocke über der Liste funktioniert wie die eines Chatraums (Ton, Push oder stumm, das ist der Standard), und zwar für ganz Matrix. Die Glocke in einer Unterhaltung schaltet nur diese stumm, in allen deinen Matrix-Apps; was du in Element stummgeschaltet hast, bleibt auch hier still. Den Ton spielen Browser erst ab, wenn du einmal auf die Seite geklickt hast.
- **Verbunden bleiben** – Matrix verbindet sich, wenn du es öffnest, und bleibt verbunden, bis du die Seite schließt oder neu lädst. Soll es sich von selbst verbinden, wähle im **⋯**-Menü **Beim Öffnen des Hubs verbinden**. Für Hinweise muss ein Tab des Hubs offen sein.
- **Ein Tab zur Zeit** – öffnest du Matrix in einem zweiten Tab, wechselt es dorthin. **Hier verwenden** holt es zurück.
- **Abmelden** – meldest du dich vom Hub ab, wirst du in diesem Browser auch von Matrix abgemeldet, und seine Schlüssel für verschlüsselte Nachrichten werden gelöscht. Um ältere verschlüsselte Nachrichten nach einer neuen Anmeldung zu lesen, brauchst du den Wiederherstellungsschlüssel, den du in einer anderen Matrix-App gespeichert hast, oder eine andere Sitzung, die noch angemeldet ist.

<!-- bookmarked_rooms_widget -->
## Widget Räume mit Lesezeichen

Listet die Chaträume, die du dir gemerkt hast, mit einem schnellen Link zurück in jeden davon. Räume zeigen einen Ungelesen-Punkt (auf einem anderen Hub nur, wenn er auch diese Oberfläche nutzt); Räume auf anderen Hubs öffnen sich dort in einem neuen Tab. Nur für dich sichtbar, nicht für Besucher.

<!-- room_card_widget -->
## Widget Chatroom-Karte

Eine optionale Schaukarte, die einen bestimmten Chatraum deiner Wahl hervorhebt – seinen Namen und wer gerade drin ist, mit einem Beitreten-Link. Füge sie über die Widget-Auswahl hinzu und wähle über ihr Zahnrad den Raum; füge mehrere Kopien hinzu, um mehr als einen Raum vorzustellen.

<!-- pinned_rooms_widget -->
## Widget Angeheftete Räume

Ein kleines, immer aktives Widget, das dir auf jede Seite folgt, nicht nur in den Chat. Hefte einen Raum an, um ihn hier als einklappbares Mini-Chatfeld zu behalten – klapp es auf, um neue Nachrichten zu lesen und zu schreiben, ohne die aktuelle Seite zu verlassen. Es ist angeheftet, hat also keine Werkzeugleiste und lässt sich in der Widget-Auswahl weder entfernen noch umsortieren.
