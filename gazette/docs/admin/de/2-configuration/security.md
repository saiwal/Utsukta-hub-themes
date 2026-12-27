# Sicherheit

Der Bereich Sicherheit steuert Zugangsbeschränkungen, Registrierungs- und Föderationsfilter, Einbettungen und HTTP-Sicherheits-Header. Seine Feldbezeichnungen sind in der Oberfläche englisch und stehen hier ebenso.

![Formular der Sicherheitseinstellungen](../../en/2-configuration/security/security.png)

<!-- access -->
## Zugang (Access)

| Einstellung | Beschreibung |
|---------|-------------|
| **Block public access** | Alle persönlichen Seiten erfordern eine Anmeldung. Anonyme Besucher sehen statt öffentlicher Kanalinhalte eine Anmeldeaufforderung. Nützlich für private oder Firmen-Hubs |
| **Provide cloud root directory** | Ist es an, listet `/cloud` jeden Kanal mit öffentlichen Dateien. Ausschalten, um diese Liste zu unterbinden |
| **Show total disk space in cloud** | Nutzern ihren gesamten Speicherverbrauch in der Cloud zeigen |

<!-- email_domains -->
## E-Mail-Domains (Email Domains)

Steuert per E-Mail-Adresse, wer sich registrieren darf. Beides sind kommagetrennte Listen.

| Feld | Beschreibung |
|-------|-------------|
| **Allowed email domains** | **Nur** diese Domains dürfen sich registrieren. Leer = alle |
| **Blocked email domains** | Diese Domains werden immer abgelehnt |

```
Allowed: mycompany.com
Blocked: mailinator.com, trashmail.com
```

<!-- federation -->
## Föderation (Federation)

| Feld | Beschreibung |
|-------|-------------|
| **Allowed sites (federation whitelist)** | Eine URL pro Zeile. Ist sie nicht leer, können **nur** diese Seiten mit deinem Hub föderieren |
| **Blocked sites (federation blacklist)** | Eine URL pro Zeile. Diese Seiten können nicht mit deinem Hub föderieren |
| **Allowed channels** / **Blocked channels** | Dasselbe für einzelne Kanäle |

> Setzt du eine Erlaubnisliste, ist die Sperrliste überflüssig – alles andere ist bereits gesperrt. Nutze das eine oder das andere.

<!-- embeds -->
## Einbettungen (Embeds)

| Einstellung | Beschreibung |
|---------|-------------|
| **Only allow HTTPS embeds** | Nur `https://`-Inhalte dürfen eingebettet werden. Vermeidet Mixed-Content-Warnungen |
| **Allowed embed domains** | Eine pro Zeile. Inhalte von dort werden mit ungefiltertem HTML eingebettet |
| **Blocked embed domains** | Eine pro Zeile. Nie eingebettet |

<!-- http_headers_and_directory -->
## HTTP-Header und Verzeichnis (HTTP Headers and Directory)

| Einstellung | Beschreibung |
|---------|-------------|
| **Send Transport Security header (HSTS)** | Weist Browser an, immer HTTPS zu nutzen. **Nur einschalten, wenn dein Hub vollständig über HTTPS läuft** – sonst sperrt es Nutzer aus |
| **Send Content Security Policy header** | Beschränkt, welche Skripte und Ressourcen laden dürfen, und senkt das XSS-Risiko. Kann manche Einbettungen stören – vor dem Einschalten auf einem Live-Hub testen |
| **Trusted directory servers** | Eine URL pro Zeile |

<!-- saving -->
## Speichern

Klick auf **Speichern** (unten rechts auf der Seite; am Handy in den Seitenaktionen der unteren Leiste), um alle Änderungen anzuwenden.
