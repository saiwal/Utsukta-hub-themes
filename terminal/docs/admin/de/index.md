# Hubzilla *Solidified* – Admin-Handbuch

Dieses Handbuch behandelt den Admin-Bereich unter `/admin`. Er ist nur für Konten mit Administratorrechten sichtbar.

<!-- contents -->
## Inhalt

<!-- installation -->
### Installation

- [Docker](docker): Ein Hub mit dieser Oberfläche aus dem Image hubzilla-docker
- [Auf einem Server](bare-metal): Hubzilla auf einem Linux-Server, dann die Utsukta-Themes; auch um diese Oberfläche zu einem bestehenden Hub hinzuzufügen
- [Live-Dienst](live-sidecar): Das optionale Echtzeit-Hilfsprogramm, mit und ohne Docker

<!-- monitoring -->
### Überwachung

- [Übersicht](summary): Seitenüberblick: Kontozahlen, Warteschlange, Version, Plugins
- [Protokolle](logs): Live-Protokollansicht mit Suche, Stufen- und Dateifiltern und Protokolleinstellungen
- [Warteschlange](queue): Nicht zugestellte ausgehende Nachrichten (Warteschlange prüfen)
- [Warteschlangen-Worker](queueworker): Hintergrund-Jobwarteschlange und Worker-Einstellungen
- [Datenbank-Updates](db-updates): Verlauf der Datenbankstruktur-Updates

<!-- configuration -->
### Konfiguration

- [Seite](site): Seitenname, Registrierung, Zugangsregeln, Streams, E-Mail, Zustellung
- [Sicherheit](security): Sperrlisten, Erlaubnislisten, Einbettungen, HTTP-Sicherheits-Header
- [Funktionen](features): Standardzustand optionaler Kanalfunktionen
- [Themes](themes): Welche Themes Nutzer wählen dürfen, und Theme-Einstellungen
- [Addons](addons): Plugins aktivieren, deaktivieren und konfigurieren
- [Profilfelder](profile-fields): Definitionen eigener Profilfelder

<!-- people -->
### Personen

- [Konten](accounts): Registrierte Konten und ausstehende Registrierungen
- [Dienstklassen](service-classes): Ressourcengrenzen, die du Konten zuweisen kannst
- [Kanäle](channels): Alle Kanäle auf diesem Hub: zensieren, Code erlauben, löschen

<!-- integrations -->
### Integrationen

- [Jellyfin](jellyfin): Der Jellyfin-Player pro Nutzer: was den Hub erreicht, was er speichert, Hinweise zu CSP und SyncPlay

<!-- accessing_the_admin_panel -->
## Den Admin-Bereich öffnen

Der Admin-Bereich ist nur erreichbar, wenn dein Konto das Administrator-Flag hat. Geh zu `/admin` oder nutze den Link **Admin** im Aktionsmenü (unten in der linken Seitenleiste).

Der Admin-Bereich nutzt dasselbe Unterseiten-Layout wie die Einstellungen – links eine Liste der Bereiche, rechts der Inhalt. Am Handy kommt zuerst die Bereichsliste; wähle einen Bereich, um ihn zu öffnen.

![Admin-Bereich mit Bereichsliste](../en/index/admin.png)

<!-- saving -->
## Speichern

Formulare mit vielen Feldern (Seite, Sicherheit, Funktionen) haben eine **Speichern**-Schaltfläche, die unten rechts auf der Seite schwebt. Am Handy liegt sie in den Seitenaktionen der unteren Leiste. Kleinere Formulare (Protokolleinstellungen, Worker-Einstellungen, Profilfeldlisten) haben ihre eigene Schaltfläche neben den Feldern.

<!-- quick_health_check -->
## Schneller Gesundheitscheck

1. Öffne **Übersicht** – prüfe **Wartende Nachrichten**. Eine große und wachsende Zahl bedeutet Zustellprobleme.
2. Öffne **Protokolle** – stell den Stufenfilter auf **Fehler**. Anhaltende Fehler hier brauchen Aufmerksamkeit.
3. Öffne **Konten** – prüfe ausstehende Registrierungen und blockierte oder abgelaufene Konten.
