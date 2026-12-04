# Warteschlangen-Worker

Der Bereich Warteschlangen-Worker zeigt Hubzillas **Hintergrund-Jobwarteschlange** – die Arbeit (Zustellungen, Benachrichtigungen, Importe, Aufräumarbeiten), die außerhalb von Seitenaufrufen läuft – und die Einstellungen der Worker, die sie abarbeiten.

![Bereich Warteschlangen-Worker mit Zahlen, Einstellungen und Jobliste](../../en/1-monitoring/queueworker/queueworker.png)

<!-- counts -->
## Zahlen

| Kennzahl | Bedeutung |
|------|---------|
| **Queue items** | Wartende oder laufende Jobs |
| **Active workers** | Gerade laufende Worker-Prozesse |

Stauen sich Jobs, während **Active workers** bei null bleibt, werden die Worker nicht gestartet – prüfe, ob Hubzillas Cron-Job läuft.

<!-- worker_settings -->
## Worker-Einstellungen

| Einstellung | Beschreibung |
|---------|-------------|
| **Max worker threads** | Wie viele Worker gleichzeitig laufen dürfen (mindestens 4) |
| **Assume workers dead after** | Sekunden, nach denen ein stummer Worker als tot gilt und sein Job neu vergeben wird (mindestens 120) |
| **Pause before next task** | Mikrosekunden, die ein Worker zwischen Jobs wartet (mindestens 100) |
| **Auto-adjust pause** | Hubzilla stellt die Pause selbst ein; das Feld darüber ist dann deaktiviert |

Klick auf **Einstellungen speichern**, um sie anzuwenden.

> Halte auf einem kleinen Server die Zahl der Worker niedrig: Jeder Worker ist ein PHP-Prozess, und zu viele gleichzeitig können den Speicher oder die Datenbankverbindungen erschöpfen.

<!-- job_list -->
## Jobliste

Jeder Job zeigt **ID**, **Befehl**, **Priorität** und **Status**. Mit **Aktualisieren** im Seitenkopf lädst du die Liste neu.
