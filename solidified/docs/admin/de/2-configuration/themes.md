# Themes

Der Bereich Themes listet jedes im Ordner `view/theme` des Servers installierte Theme und entscheidet, **welche davon Nutzer wählen dürfen**.

![Bereich Themes mit den installierten Themes](../../en/2-configuration/themes/themes.png)

<!-- the_theme_list -->
## Die Theme-Liste

Jedes Theme ist eine Karte mit Name, Beschreibung und Version sowie Abzeichen:

| Abzeichen | Bedeutung |
|-------|---------|
| **Standard** | Das Standard-Theme der Seite |
| **Mobil** | Ein Theme für kleine Bildschirme |
| **Experimentell** | Vom Autor nicht als stabil betrachtet |
| **Inkompatibel** | Funktioniert nicht mit dieser Hubzilla-Version – kann nicht gewählt werden |

Der Schalter rechts steuert, ob Nutzer das Theme wählen dürfen. Schalte ihn aus, um ein Theme aus der Auswahl der Nutzer zu nehmen, ohne es zu deinstallieren.

<!-- theme_settings -->
## Theme-Einstellungen

Themes mit seitenweiten Optionen zeigen eine Schaltfläche **Einstellungen**. Sie öffnet das Einstellungsformular des Themes in seiner Karte; dort speicherst du es.

<!-- setting_the_default_theme -->
## Das Standard-Theme festlegen

Das Standard-Theme – für Besucher und für Nutzer, die keines gewählt haben – wird unter [Seite](site) → **Default theme** festgelegt.

<!-- installing_new_themes -->
## Neue Themes installieren

Leg den Ordner des Themes auf dem Server in `view/theme/` (oder `extend/theme/`) und lade diese Seite neu. Für ein Theme-Repository nimm `util/add_theme_repo`; zu den Utsukta-Themes siehe [Installation auf einem Server](bare-metal).

<!-- after_upgrading_this_interface -->
## Nach einem Upgrade dieser Oberfläche

Manche Funktionen hängen sich in Hubzillas Server ein, und diese Hooks werden nur registriert, wenn das Theme aktiviert wird. Nach einem Upgrade, das einen solchen hinzufügt, **schalte das Theme hier einmal aus und wieder an**. Aktuelle Hooks: Web-Push-Benachrichtigungen, Chat-Hinweise zwischen Hubs (Ungelesen-Punkte für auf einem anderen Hub gemerkte Räume), der Ablauf von Shop-Abonnements und das Veröffentlichen der Chat-Adressen von Nutzern.

<!-- user_theme_choice -->
## Theme-Wahl der Nutzer

Nutzer wählen ihr Theme unter **Einstellungen → Anzeige**, aus den hier erlaubten Themes.
