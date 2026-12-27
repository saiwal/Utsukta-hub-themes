# Nachrichtenwarteschlange

Der Bereich **Warteschlange prüfen** zeigt **nicht zugestellte ausgehende Nachrichten** – Föderationsaktivität, die dein Hub zu senden versucht, aber noch nicht an entfernte Server zugestellt hat.

![Bereich Warteschlange mit Gesamtzahl und Nachrichtentabelle](../../en/1-monitoring/queue/queue.png)

<!-- what_the_queue_is -->
## Was die Warteschlange ist

Wenn dein Hub Inhalte veröffentlicht oder einem entfernten Kanal folgt bzw. entfolgt, schickt Hubzilla Föderationsnachrichten an entfernte Server. Ist ein entfernter Server vorübergehend ausgefallen oder nicht erreichbar, wird die Nachricht in der Warteschlange gehalten und später erneut versucht.

Eine **gesunde Warteschlange** ist klein und schrumpft. Nachrichten kommen und gehen schnell.
Eine **ungesunde Warteschlange** wächst stetig oder leert sich nie.

<!-- queue_table -->
## Warteschlangentabelle

Die Zeile über der Tabelle zeigt die Gesamtzahl nicht zugestellter Nachrichten (und wie viele gelistet sind, falls nicht alle).

| Spalte | Beschreibung |
|--------|-------------|
| **Ziel** | Die URL des entfernten Servers, an den die Nachricht gerichtet ist (für die volle URL darüberfahren) |
| **Aktualisiert** | Wann der letzte Zustellversuch stattfand |
| **Priorität** | Priorität der Nachricht |

<!-- interpreting_the_queue -->
## Die Warteschlange deuten

**Leere Warteschlange** → „Warteschlange ist leer.“ Alle Nachrichten zugestellt. Die Föderation ist gesund.

**Kleine Warteschlange (< ~20)** → Normal. Ein paar Nachrichten sind immer unterwegs.

**Große oder wachsende Warteschlange** → Problem. Häufige Ursachen:
- Ein bestimmter entfernter Server ist ausgefallen – prüfe, ob die meisten Einträge dasselbe Ziel haben
- Die Hintergrund-Worker laufen nicht – siehe [Warteschlangen-Worker](queueworker)
- Ein Netzwerk-/Firewall-Problem verhindert ausgehende Verbindungen deines Servers

<!-- expert_mode -->
## Expertenmodus

Hake **Expertenmodus** an, um jeder Zeile drei Schaltflächen hinzuzufügen, die auf alle Nachrichten für dieses Ziel wirken:

| Schaltfläche | Aktion |
|--------|--------|
| ↻ | **Zustellung an diesen Hub erneut versuchen**, sofort |
| 🗑 | **Warteschlange dieses Hubs leeren** – seine wartenden Nachrichten verwerfen |
| ✕ | **Hub dauerhaft als offline markieren** und seine wartenden Nachrichten verwerfen (fragt nach Bestätigung) |

Nutze die letzten beiden nur für Server, von denen du sicher weißt, dass sie weg sind; verworfene Nachrichten werden nicht erneut gesendet.

<!-- refresh -->
## Aktualisieren

Die Liste lädt beim Öffnen der Seite. Mit **Aktualisieren** im Seitenkopf lädst du sie neu.

<!-- queue_worker_health -->
## Zustand der Worker

Die Warteschlange wird von Hubzillas Hintergrund-Workern abgearbeitet, die sein Cron-Job startet. Läuft Cron nicht, sammeln sich Nachrichten unbegrenzt an.

**Zum Prüfen:**
- Sieh in der Cron-Konfiguration deines Servers (`crontab -l` oder `/etc/cron.d/`) nach dem Hubzilla-Eintrag (typischerweise alle paar Minuten)
- Öffne den Bereich [Warteschlangen-Worker](queueworker) und prüfe **Active workers**
