# Datenbank-Updates

Der Bereich DB-Updates zeigt den **Verlauf der Datenbankstruktur-Updates** – die Schemaänderungen, die Hubzilla als auf deine Datenbank angewendet verzeichnet hat. Er ist schreibgeschützt.

![Bereich DB-Updates mit dem Update-Verlauf](../../en/1-monitoring/db-updates/db-updates.png)

<!-- what_you_see -->
## Was du siehst

Die Zahl der Einträge, dann eine Tabelle mit einer Zeile pro verzeichnetem Update, neueste zuerst (höchstens 100):

| Spalte | Beschreibung |
|--------|-------------|
| **Update** | Die Nummer des Updates |
| **Status** | **Angewendet** oder ein rotes Abzeichen **Fehlgeschlagen** |

„Keine DB-Update-Einträge.“ heißt, dass noch kein Update verzeichnet wurde – normal bei einem Hub, der aus einer aktuellen Version installiert wurde, wo das Schema gleich auf dem neuesten Stand angelegt wurde.

<!-- running_updates -->
## Updates ausführen

Updates werden nicht von dieser Seite aus ausgeführt. Hubzilla wendet ausstehende Schema-Updates selbst an, wenn der Code aktualisiert wird: Sie laufen automatisch beim nächsten Aufruf oder Cron-Lauf nach einem `git pull` / `util/udall`.

Schlägt ein Update fehl, benachrichtigt Hubzilla den Admin, und du kannst es auf der klassischen Admin-Seite `/admin/dbsync` erneut versuchen – oder als erfolgreich markieren, falls du es von Hand angewendet hast.

<!-- after_an_upgrade -->
## Nach einem Upgrade

**Empfohlene Checkliste nach dem Upgrade:**
1. Öffne diesen Bereich – prüfe, dass das neueste Update **Angewendet** ist.
2. Öffne **Protokolle** – prüfe auf neue Fehler (z. B. fehlende Spalten oder Tabellen).
3. Öffne **Übersicht** – bestätige, dass Version und Zahlen stimmen.
4. Teste eine Anmeldung als normaler Nutzer.
