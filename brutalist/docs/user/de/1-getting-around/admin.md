# Seitenverwaltung

Der Admin-Bereich (`/admin`) ist nur für Hub-Administratoren sichtbar. Seine Bereiche
stehen links. Die meisten Formulare haben eine Schaltfläche **Speichern**. Änderungen betreffen
alle auf dem Hub, also lohnt es sich, den Hinweis zu einer Einstellung zu lesen, bevor du sie änderst.

![Der Admin-Bereich, geöffnet auf Übersicht](../../../admin/en/index/admin.png)

<!-- summary -->
## Übersicht

Ein Überblick über den Hub: Kontosummen (**Gesamt**, **Blockiert**, **Abgelaufen**,
**Läuft bald ab**), **Kanäle**, **Ausstehende Registrierungen**, **Wartende Nachrichten**,
die auf Zustellung warten, die Hubzilla-**Version** und die **Aktiven Plugins**. Eine wachsende
Warteschlange oder ein Stapel ausstehender Registrierungen braucht meist Aufmerksamkeit.

<!-- site -->
## Seite

Hub-weite Konfiguration, in Gruppen:

- **Identität**: **Site name**, Ort, Banner/Logo, die Texte **Admin info** und **Seiteninfo** auf der Seiteninfo-Seite, die Systemsprache und das **Default theme**.
- **Registrierung**: die **Registration policy** (offen, mit Freigabe, geschlossen), Tages- und Pro-IP-Grenzen, Mindestalter, E-Mail-Bestätigung, Einladungscodes und ob automatisch ein Kanal angelegt wird. **Default permission role for new accounts** bestimmt, mit welcher Kanalart Neue starten.
- **Besucher und Startseite**: was abgemeldete Besucher sehen – das Anmeldefeld, die Besucher-Startseite, der öffentliche Stream (**firehose**) und ob Besucher ihn ohne Anmeldung öffnen dürfen, sowie die Community-/Entdecken-Seiten.
- **Verzeichnis**: **Force-publish all profiles to site directory** und der zu nutzende **Directory server**.
- **E-Mail**: Absendername und -adressen für Systemmails.
- **Leistung und Zustellung**: Netzwerk-Timeout, Zustellintervall, Zustellungen pro Prozess, Abrufintervall und **Maximum load average** (darüber pausieren Hintergrundjobs), dazu Bildgrößengrenzen und wie lange importierte Inhalte aufbewahrt werden.
- **Netzwerk**: SSL-Prüfung, ein ausgehender Proxy sowie Freundes-Domain- oder Beitragsfilter.

<!-- accounts -->
## Konten

Jedes registrierte Konto mit E-Mail, Kanälen, Erstellungsdatum, Dienstklasse und Ablauf.

- **Approve** nimmt eine ausstehende Registrierung an. Mit **Unverified** markierte Zeilen haben ihre E-Mail noch nicht bestätigt.
- **Blockieren** / **Blockierung aufheben** sperrt die Anmeldung für das Konto oder gibt sie wieder frei.
- **Bearbeiten** ändert die **Dienstklasse** des Kontos, setzt ein Datum **Testzeitraum endet** (danach fällt das Konto auf die Standardklasse zurück) oder setzt sein Passwort zurück. **Generieren** erzeugt ein starkes Passwort.
- **Löschen** entfernt das Konto mit allen seinen Kanälen.

<!-- service-classes -->
## Dienstklassen

Dienstklassen sind Vorlagen für Ressourcengrenzen, etwa wie viele Kanäle, wie viel Speicher
und wie viele Verbindungen ein Konto haben darf. 0 heißt unbegrenzt.

- **Dienstklasse erstellen**, dann ihre Grenzen ausfüllen. Namen dürfen Buchstaben, Ziffern, `_` und `-` enthalten.
- **Als Standard festlegen** gibt diese Klasse neuen Konten.
- Eine Klasse weist du einem Konto unter **Konten → Bearbeiten** zu.

<!-- channels -->
## Kanäle

Alle Kanäle auf dem Hub. **Filter by name or address…** findet einen.

- **Censor** / **Uncensor** verbirgt die Inhalte eines Kanals auf diesem Hub oder stellt sie wieder her.
- **Allow code** / **Disallow code** erlaubt einem Kanal, ausführbare Inhalte zu veröffentlichen, etwa PHP oder JavaScript in Webseiten. Gib das nur Leuten, denen du vollständig vertraust.
- **Delete** entfernt den Kanal.

<!-- security -->
## Sicherheit

- **Block public access**: Besucher müssen sich anmelden, um irgendetwas zu sehen.
- **Allowed sites** / **Blockierte Seiten**: eine Erlaubnis- oder Sperrliste für die Föderation. Hat die Erlaubnisliste Einträge, dürfen sich nur diese Hubs verbinden.
- **Allowed** / **Blocked channels** und **email domains**: wer sich verbinden und wer sich registrieren darf.
- **Allowed** / **Blocked embed domains**, **Only allow HTTPS embeds**: von welchen Seiten Medien in Beiträge eingebettet werden dürfen.
- **Trusted directory servers**: Verzeichnisserver, denen dieser Hub vertraut.
- **Send Content Security Policy header** und **Send Transport Security header (HSTS)**: Sicherheits-Header für Browser.
- **Provide cloud root directory** und **Show total disk space in cloud**: was die gemeinsame `/cloud`-Wurzel zeigt.

<!-- features -->
## Funktionen

Optionale Funktionen, die Kanäle unter **Einstellungen → Funktionen** einschalten können. Für
jede kannst du den Standard ändern oder sie sperren (**Vom Administrator gesperrt**), sodass
jeder Kanal dieselbe Einstellung bekommt.

<!-- addons -->
## Addons

Die Plugins im Addon-Verzeichnis des Hubs. Abzeichen zeigen, ob jedes **Installiert** und
**Aktiv** ist. Klick ein Addon an, um es zu installieren oder zu entfernen und seine
**Einstellungen** zu öffnen, falls es welche hat.

<!-- themes -->
## Themes

Die Themes im Theme-Verzeichnis des Hubs. Abzeichen markieren den **Standard**, Themes für
**Mobil**, **Experimentelle** und alle, die mit dieser Hubzilla-Version **Inkompatibel** sind.
Manche Themes haben eigene **Einstellungen**.

<!-- inspect-queue -->
## Warteschlange prüfen

Ausgehende Nachrichten, die noch nicht zugestellt wurden, nach Ziel-Hub gruppiert. Ein paar
sind normal. Ein großer oder wachsender Stapel für einen Hub heißt, dass er ausgefallen ist
oder Zustellungen ablehnt.

Für jeden Hub kannst du **Zustellung an diesen Hub erneut versuchen**, **Warteschlange dieses Hubs leeren**
(seine Nachrichten verwerfen) oder **Hub dauerhaft als offline markieren**, um es nicht weiter
zu versuchen. **Expertenmodus** zeigt jede Nachricht. **Aktualisieren** lädt die Liste neu.

<!-- queueworker -->
## Warteschlangen-Worker

Die Hintergrund-Worker, die Beiträge zustellen und geplante Jobs ausführen.

- **Queue items**: was wartet, nach Befehl aufgeschlüsselt.
- **Max worker threads**: wie viele Worker gleichzeitig laufen dürfen. Mehr heißt schnellere Zustellung, aber ein stärker ausgelasteter Server.
- **Pause before next task**: der Abstand zwischen Jobs. **Auto-adjust pause** stellt ihn automatisch ein.
- **Assume workers dead after**: wie lange es dauert, bis der Job eines hängenden Workers an einen anderen geht.

<!-- profile-fields -->
## Profilfelder

Welche Felder auf den Profil-Bearbeitungsformularen erscheinen. Verschiebe Felder aus
**All available fields** in **Basic Profile Fields** (immer gezeigt) oder **Advanced Profile
Fields** (im vollständigen Formular gezeigt).

**Custom Fields** fügt ein eigenes Feld hinzu, mit einem **Field nickname** (klein geschrieben,
wie `my_custom_field`), einem sichtbaren **Field Name**, **Help text** und einem
**Input type**. Ein Feld mit Auswahlmöglichkeiten braucht außerdem seine **Choices**.

<!-- dbsync -->
## DB-Updates

Die Geschichte der Datenbank-Strukturupdates mit dem Ergebnis jedes einzelnen. Prüfe nach
einem Hubzilla-Upgrade hier, dass jedes Update erfolgreich war.

<!-- logs -->
## Protokolle

Eine Live-Ansicht des Hub-Protokolls, neueste zuerst.

- **Pausieren** / **Fortsetzen** hält die Live-Ansicht an, damit du lesen kannst. Ein Zähler zeigt, wie viele Einträge inzwischen ankamen.
- **Nachrichten durchsuchen…**, die Stufen- und Dateifilter, oder klick einen Request- oder Funktionsnamen an, um nur dessen Einträge zu zeigen. **Filter zurücksetzen** setzt sie zurück.
- Einen Eintrag **Kopieren** oder das ganze Protokoll **Herunterladen**.
- **Einstellungen**: **Debugging** ein- oder ausschalten und **Protokollstufe** und **Protokolldatei** wählen. Solange Debugging aus ist, wird nichts protokolliert. Hohe Stufen lassen die Datei schnell wachsen, also dreh sie zurück, wenn du fertig bist.

<!-- live -->
## Live

Ein optionales Hilfsprogramm, der *Live-Dienst*, durch den Chat, Direktnachrichten
und Benachrichtigungen sofort ankommen statt alle paar Sekunden und mit dem
Wiki-Seiten und Notizen gemeinsam live bearbeitet werden können. Ohne ihn
funktioniert der Hub genau wie bisher.

- Die obere Karte zeigt, ob der Dienst **läuft** und wie viele Personen verbunden sind.
- **Live-Dienst verwenden** schaltet ihn für alle ein. Clients nutzen ihn nur, solange er läuft, und fragen sonst wie gewohnt regelmäßig nach.
- **Live-Funktionen** legt fest, wofür er genutzt wird.
- **Den Dienst betreiben** liefert fertige Einrichtung für deinen Server: einen systemd-Dienst und die Regel für nginx oder Apache. Dafür muss [Bun](https://bun.sh) installiert sein. Der Dienst enthält das Geheimnis des Hubs, halte ihn privat; **Neues Geheimnis** ersetzt es, danach muss der Dienst damit neu gestartet werden.

Bei einer Docker-Installation (solidified-plus) ist der Dienst schon eingerichtet. Installation: siehe Admin-Handbuch, [Live-Dienst](/help/admin/live-sidecar).
