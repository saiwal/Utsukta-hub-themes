# Konten

Der Bereich Konten listet jedes registrierte Konto auf deinem Hub und die Registrierungen, die auf Freigabe warten. Hier nimmst du Konten an, blockierst, bearbeitest oder entfernst sie.

![Kontoliste mit einer ausstehenden Registrierung darüber](../../en/3-people/accounts/accounts.png)

<!-- pending_registrations -->
## Ausstehende Registrierungen

Ist die Registrierungsregel **Open with approval** (siehe [Seite](site)), erscheinen neue Anträge oben unter **Pending registrations**, mit Anzahl. Jeder zeigt die E-Mail-Adresse, die Nachricht des Antragstellers (falls er eine geschrieben hat), wann er sich beworben hat, seine IP-Adresse und ein Status-Abzeichen (**Unverified** – E-Mail noch nicht bestätigt; **Expired** – der Antrag ist abgelaufen).

Klick auf **Approve**, um das Konto anzulegen, oder auf **Deny**, um es abzulehnen.

<!-- the_account_list -->
## Die Kontoliste

Die Zeile über der Liste zeigt deine Position, z. B. „Showing 1–20 of 347“. Jedes Konto zeigt:

| Feld | Beschreibung |
|-------|-------------|
| **E-Mail** | Die E-Mail-Adresse des Kontos, mit rotem Abzeichen **Blockiert**, wenn es blockiert ist |
| **Kanäle** | Die Kanäle, die dieses Konto besitzt |
| **Erstellt** | Wann das Konto registriert wurde |
| **Last login** | Wann es sich zuletzt angemeldet hat |
| **Dienstklasse** | Seine [Dienstklasse](service-classes), oder – für keine |
| **Läuft ab** | Sein Ablaufdatum, falls vorhanden |

Mit **Zurück** und **Weiter** unter der Liste blätterst du durch.

<!-- actions -->
## Aktionen

Jedes Konto hat ein Menü **Aktionen**:

![Das Menü Aktionen eines Kontos](../../en/3-people/accounts/actions.png)

<!-- block_unblock -->
### Blockieren / Blockierung aufheben

**Blockieren** sperrt das Konto sofort: Der Nutzer kann sich nicht anmelden. Das Konto bekommt ein rotes Abzeichen **Blockiert**, und der Menüpunkt wird zu **Blockierung aufheben**.

**Blockiere, wenn:** ein Nutzer gegen deine Regeln verstößt, du ihn aber später wiederherstellen oder seine Inhalte prüfen können willst.

<!-- edit -->
### Bearbeiten

**Bearbeiten** öffnet ein Feld mit:

| Feld | Beschreibung |
|-------|-------------|
| **Dienstklasse** | Die Ressourcengrenzen des Kontos, oder **Unbeschränkt (keine Klasse)** |
| **Testzeitraum endet** | Ein Datum, nach dem das Konto auf die Standardklasse zurückfällt (das erledigt ein täglicher Serverjob). **Löschen** entfernt es |
| **Passwort zurücksetzen** | Ein neues Passwort ohne das alte setzen. **Generieren** erzeugt ein zufälliges und zeigt es an; leer lassen, um das aktuelle Passwort zu behalten |

![Das Feld Konto bearbeiten](../../en/3-people/accounts/edit.png)

<!-- delete -->
### Löschen

**Löschen** fragt nach einer Bestätigung:

> **Dieses Konto löschen? Dies kann nicht rückgängig gemacht werden.**

Bestätige, um das Konto, alle seine Kanäle, ihre Beiträge und alle zugehörigen Daten von deinem Hub zu entfernen. Löschhinweise werden an andere Server geschickt.

**Lösche bei:** Spam-Konten, offensichtlich unrechtmäßigen Konten oder auf Wunsch des Nutzers selbst.

> ⚠ Löschen ist unumkehrbar. Blockiere zuerst, wenn du unsicher bist.
