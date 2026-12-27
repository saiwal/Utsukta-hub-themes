# Warenkorb

Die Cart-App macht aus einem Kanal einen kleinen Shop. Besucher stöbern im Katalog, füllen einen Warenkorb und bezahlen; die Kanalbesitzerin oder der Kanalbesitzer verwaltet Produkte, Bestellungen und Abonnenten auf derselben Seite. Neben gewöhnlichen Waren kann ein Produkt **Zugang** gewähren (Mitgliedschaft in einer deiner Privatsphäre-Gruppen oder eine Verbindung) und ein **Abonnement** sein, das für einen bezahlten Zeitraum gilt.

Der Shop liegt unter `/cart/<kanal>`. Die Tabs oben sind **Katalog**, **Warenkorb**, **Meine Bestellungen** (wenn du im Shop von jemand anderem angemeldet bist) und **Mein Shop** (in deinem eigenen).

![Der Katalog eines Shops](../../en/5-extras/cart/shop.png)

<!-- buying -->
## Kaufen

1. Öffne **Katalog** und drück **In den Warenkorb**. Du musst angemeldet sein, entweder auf diesem Hub oder als Besucher von deinem eigenen Hub.
2. Öffne **Warenkorb**. Ändere Mengen oder entferne Artikel. Stellt der Verkäufer zu einem Artikel eine Frage (ein Name zum Gravieren, eine Größe), erscheint das Feld unter diesem Artikel; mit `*` markierte Felder müssen vor dem Bezahlen ausgefüllt sein.
3. Bezahl mit einer der angebotenen Methoden (PayPal, Razorpay, Cashfree, UPI) oder gib die Bestellung auf und vereinbare die Zahlung direkt mit dem Verkäufer.

Der Warenkorb zeigt Zwischensumme, eventuelle Steuer und den Gesamtbetrag, der berechnet wird. Ein Warenkorb, den du 30 Tage nicht anrührst, wird geleert.

<!-- products_that_grant_access -->
### Produkte, die Zugang gewähren

Ein Produkt mit **Enthält Mitgliederzugang** fügt dich zu etwas auf dem Kanal des Verkäufers hinzu (etwa einer Gruppe, die Beiträge nur für Mitglieder sehen kann). Der Zugang wird automatisch gewährt, sobald deine Zahlung bestätigt ist. Du kannst nur eines davon gleichzeitig im Warenkorb haben, denn Zugang hat man oder hat man nicht.

Bezahlst du den Verkäufer direkt statt über einen Zahlungsanbieter, beginnt der Zugang, wenn der Verkäufer deine Bestellung als bezahlt markiert.

<!-- subscriptions -->
### Abonnements

Ein Preis „pro Monat“ oder „alle 3 Monate“ ist ein Abonnement. Eine Zahlung kauft einen Zeitraum.

- Um weiterzumachen, kauf dasselbe Produkt erneut. Verlängerst du **bevor** es abläuft, wird der neue Zeitraum ans Ende des aktuellen gehängt, du verlierst also nichts durch frühes Verlängern.
- Endet der bezahlte Zeitraum ohne Verlängerung, wird der damit gewährte Zugang entfernt. Ein späterer Kauf startet einen neuen Zeitraum.
- Verlängerung ist nie automatisch: Es wird nichts berechnet, solange du keine Bestellung aufgibst.

<!-- my_orders -->
### Meine Bestellungen

**Meine Bestellungen** listet deine Abonnements in diesem Shop (mit dem Datum, bis zu dem jedes läuft, und einer Schaltfläche **Verlängern**) und jede Bestellung, die du aufgegeben hast, mit der Angabe, ob sie bezahlt ist und ob jeder Artikel erfüllt bzw. sein Zugang gewährt wurde.

<!-- selling -->
## Verkaufen

Öffne deinen eigenen `/cart/<du>` und wähle **Mein Shop**. Die drei Symbole oben rechts öffnen **Abonnenten**, **Katalog verwalten** und **Zahlungseinstellungen**; ist keines davon offen, siehst du deine Verkaufszahlen und Bestellungen.

<!-- products -->
### Produkte

**Katalog verwalten → Artikel hinzufügen** öffnet das Produktformular:

| Feld | Was es tut |
|---|---|
| Beschreibung | Der Name des Produkts im Katalog. |
| Preis, Steuer % | Der Preis und ein Steuersatz, der an der Kasse aufgeschlagen wird. |
| Foto | Eine URL, ein Upload oder ein Bild aus deinen Alben. |
| Abrechnung | Für einen einmaligen Verkauf aus lassen. Für ein Abonnement **Wiederkehrend** einschalten und „alle N Tage / Wochen / Monate / Jahre“ festlegen. |
| Käufer fragen | Fragen, die der Käufer im Warenkorb beantwortet. Markiere eine als **Lange Antwort** für ein mehrzeiliges Feld oder als **Pflichtfeld**, um die Kasse zu sperren, bis es ausgefüllt ist. |
| Was der Käufer erhält | Privatsphäre-Gruppen, zu denen der Käufer hinzugefügt wird, und ob er als Verbindung hinzugefügt wird. |
| Aktiv | Haken entfernen, um es aus dem Verkauf zu nehmen, ohne es zu löschen. |

Die Mitgliedschaft in einer Privatsphäre-Gruppe lässt einen Käufer eingeschränkte Inhalte sehen, wenn er deinen Kanal besucht. Damit private Beiträge einem Käufer auf einem anderen Hub **zugestellt** werden, muss er außerdem eine Verbindung sein, also hake bei Produkten, wo das wichtig ist, „Käufer als Verbindung hinzufügen“ an. Käufer sehen nie, zu welcher Gruppe ein Produkt sie hinzufügt, nur, dass es Zugang enthält.

<!-- orders -->
### Bestellungen

Jede Bestellung zeigt den Käufer, den Gesamtbetrag, wie bezahlt wurde, und ihre Artikel mit den Antworten des Käufers auf deine Fragen.

- **Als bezahlt markieren** erfasst eine Zahlung, die du außerhalb der App erhalten hast. Über einen Zahlungsanbieter bezahlte Bestellungen werden automatisch markiert.
- Wird eine Bestellung bezahlt, werden Zugangsprodukte und Abonnements sofort erfüllt. Physische Artikel warten auf dich: Drück **Erfüllen**, wenn du sie geliefert hast.
- **Abbrechen** an einem erfüllten Artikel macht ihn rückgängig; bei einem Zugangsprodukt heißt die Schaltfläche **Zugang entziehen**. Weggenommen wird nur, was dieser Kauf hinzugefügt hat: Ein Käufer, der schon vor dem Kauf in der Gruppe oder schon eine Verbindung war, bleibt es.
- Konnte der Zugang nicht gewährt werden (etwa weil die Privatsphäre-Gruppe inzwischen gelöscht wurde), wird der Artikel mit dem Grund markiert. Behebe die Ursache und drück **Erfüllen**, um es erneut zu versuchen.
- Notizen, die du einer Bestellung hinzufügst, sind für deine eigenen Unterlagen.

<!-- subscribers -->
### Abonnenten

**Abonnenten** listet alle, die abonniert haben, mit dem Datum, bis zu dem ihr Zeitraum läuft, oder wann er endete.

- **Verlängern** schenkt einen weiteren Zeitraum (und stellt den Zugang wieder her, falls er abgelaufen war).
- **Zugang entziehen** beendet ein Abonnement sofort.

Das Abbrechen des Bestellartikels, mit dem ein Abonnement bezahlt wurde, beendet es ebenfalls.

<!-- sales_figures -->
### Verkaufszahlen

Über der Bestellliste: Umsatz aus bezahlten Bestellungen (eine Zahl pro Währung), die Zahl der Bestellungen, wie viele unbezahlt sind, wie viele bezahlte Artikel noch auf Erfüllung warten, und deine aktiven Abonnenten.

<!-- payment_settings -->
### Zahlungseinstellungen

Wähle die Währung des Shops und schalte die Zahlungsmethoden ein, die du nutzt, jeweils mit den Schlüsseln aus dem Dashboard des Anbieters. „Verkäufer zur Zahlung kontaktieren“ ist immer verfügbar: Der Käufer gibt die Bestellung auf, und ihr vereinbart die Zahlung selbst.

Razorpay rechnet in der Währung ab, die in seinem eigenen Abschnitt eingestellt ist, nicht in der Shop-Währung.

<!-- widgets -->
## Widgets

- **Warenkorb**: für Käufer eine Übersicht des Warenkorbs mit einem Link zur Kasse; für die Besitzerin oder den Besitzer die Zahl der unbezahlten und unerfüllten Bestellungen.
- **Meine Abonnements**: deine Abonnements im Shop des Kanals, den du gerade ansiehst, mit **Verlängern**. Ausgeblendet, wenn du dort keine hast.
- **Shop-Abonnenten** (nur Besitzer): wie viele aktive Abonnenten du hast und wessen Zeitraum am ehesten endet.
- **Shop-Artikelkarte**: eine optionale Schaukarte für einen Katalogartikel mit schnellem **In den Warenkorb**. Füge sie über die Widget-Auswahl hinzu und wähle über ihr Zahnrad den Artikel (nach SKU); füge mehrere Kopien hinzu, um mehr als ein Produkt vorzustellen.

<!-- good_to_know -->
## Gut zu wissen

- Die Cart-App braucht das `cart`-Addon des Hubs. Produkte, Bestellungen und Einstellungen werden mit den klassischen Cart-Seiten geteilt, mit zwei Ausnahmen: Ein hier angelegtes Abonnement erscheint dort als gewöhnlicher Einmalartikel, und in den klassischen Seiten angelegte Abonnements werden hier nicht gelistet.
- Der Ablauf von Abonnements wird vom geplanten Hintergrundjob des Hubs geprüft, also endet der Zugang kurz nach dem Zeitraum statt auf die Sekunde.
