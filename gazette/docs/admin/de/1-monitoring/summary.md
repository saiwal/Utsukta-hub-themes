# Übersicht

Der Bereich Übersicht gibt eine Momentaufnahme von Zustand und Größe deiner Hubzilla-Installation. Mit dieser Seite öffnet sich `/admin`.

![Bereich Übersicht mit Kennzahlen und Versionsinfo](../../en/1-monitoring/summary/summary.png)

<!-- accounts -->
## Konten

| Kennzahl | Bedeutung |
|------|---------|
| **Gesamt** | Alle registrierten Konten |
| **Blockiert** | Konten, die blockiert wurden |
| **Abgelaufen** | Konten, deren Ablaufdatum verstrichen ist |
| **Läuft bald ab** | Konten mit einem Ablaufdatum, das noch vor ihnen liegt |

Ein Ablaufdatum wird pro Konto gesetzt (siehe [Konten](accounts) → **Bearbeiten** → **Testzeitraum endet**). Konten ohne eines zählen nie als abgelaufen oder ablaufend.

**Aktion:** Sind die Zahlen für blockierte oder abgelaufene Konten unerwartet hoch, prüfe den Bereich **Konten**.

<!-- key_counts -->
## Wichtige Zahlen

| Kennzahl | Bedeutung |
|------|---------|
| **Kanäle** | Alle Kanäle auf diesem Hub |
| **Ausstehende Registrierungen** | Registrierungen, die auf Freigabe warten (unter **Konten** annehmen oder ablehnen) |
| **Wartende Nachrichten** | Ausgehende Nachrichten, die auf Zustellung warten – hervorgehoben, wenn nicht null |

> Eine Zahl ungleich null bei **Wartende Nachrichten** ist bei hoher Aktivität normal. Eine dauerhaft große Warteschlange (Hunderte oder Tausende, nicht sinkend) bedeutet, dass die Zustellung in der Föderation kaputt ist. Prüfe **Protokolle** auf Zustellfehler und den Bereich **Warteschlangen-Worker**, um zu sehen, ob die Worker laufen.

<!-- version -->
## Version

Die installierte Hubzilla-Version. Vergleiche sie mit den offiziellen Release Notes, um zu wissen, ob deine Installation aktuell ist.

<!-- active_plugins -->
## Aktive Plugins

Jedes aktivierte Plugin als kleines Abzeichen, mit der Anzahl in der Überschrift. Das ist eine schnelle Bestandsaufnahme – aktivieren, deaktivieren und konfigurieren kannst du Plugins unter **Addons**.
