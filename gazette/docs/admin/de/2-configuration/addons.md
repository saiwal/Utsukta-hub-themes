# Addons (Plugins)

Der Bereich Addons listet jedes Plugin im Addon-Ordner des Servers und lässt dich sie aktivieren, deaktivieren und konfigurieren.

![Bereich Addons mit Plugins und ihren Schaltern](../../en/2-configuration/addons/addons.png)

<!-- the_addon_list -->
## Die Addon-Liste

Die Zahl oben sagt, wie viele Addons gefunden wurden. Jedes Addon ist eine Karte mit:

- seinem **Namen** und einem Abzeichen **Aktiv**, wenn es läuft
- einer kurzen **Beschreibung**, der **Version** und dem **Autor**
- **Installiert** oder **Nicht installiert** – ob Hubzilla es je installiert hat
- einem **Schalter** zum Aktivieren oder Deaktivieren
- einer Schaltfläche **Einstellungen** für aktive Addons mit seitenweiten Optionen

<!-- enabling_an_addon -->
## Ein Addon aktivieren

Schalte seinen Schalter ein. Hubzilla installiert das Addon bei Bedarf und aktiviert es sofort – seine Funktionen stehen allen Nutzern zur Verfügung. Manche Addons sind auch *Apps*, die dann jeder Nutzer für sich installieren muss.

<!-- disabling_an_addon -->
## Ein Addon deaktivieren

Schalte den Schalter aus. Das Addon läuft nicht mehr, aber seine Daten und Einstellungen bleiben; du kannst es jederzeit wieder einschalten.

**Deaktivieren, wenn:** du testest, ob ein Plugin ein Problem verursacht, oder eine Funktion stilllegen willst, ohne ihre Daten zu verlieren.

> Ob die Daten eines Addons entfernt werden, liegt beim Addon. Lies seine Dokumentation, bevor du seinen Ordner vom Server löschst.

<!-- addon_settings -->
## Addon-Einstellungen

Klick auf **Einstellungen**, um das Einstellungsformular des Addons in seiner Karte zu öffnen; dort speicherst du es. Es ist immer nur das Formular eines Addons offen.

<!-- installing_new_addons -->
## Neue Addons installieren

Neue Addons werden auf dem Server hinzugefügt, meist mit Hubzillas Skripten `util/add_addon_repo` und `util/update_addon_repo`. Lade diese Seite danach neu und schalte das neue Addon ein.

Die Liste der aktiven Addons steht auch auf der Seite **Übersicht**.
