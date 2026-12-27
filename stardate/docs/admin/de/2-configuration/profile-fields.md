# Profilfelder

Der Bereich Profilfelder entscheidet, welche Felder in Profilen erscheinen, und lässt dich **eigene Profilfelder** für deinen Hub definieren – zusätzliche Angaben über die eingebauten hinaus. Die Bezeichnungen dieses Bereichs sind in der Oberfläche englisch.

![Bereich Profilfelder mit den Feldlisten und eigenen Feldern](../../en/2-configuration/profile-fields/profile-fields.png)

<!-- field_lists -->
## Feldlisten

| Kasten | Beschreibung |
|-----|-------------|
| **Basic Profile Fields** | Feldnamen, die jedem Kanal gezeigt werden |
| **Advanced Profile Fields** | Weitere Felder, die nur Kanälen mit eingeschalteter Funktion „Advanced profiles“ gezeigt werden |

Klick auf **Submit**, um die Listen zu speichern.

<!-- what_custom_profile_fields_are -->
## Was eigene Profilfelder sind

Eigene Felder erscheinen im Profileditor jedes Nutzers und auf seiner Profilseite. Zum Beispiel:

- „Beruf“
- „Pronomen“
- „Programmiersprachen“
- „Forschungsinteressen“

Sie sind nützlich für thematische oder spezialisierte Communities (akademische Hubs, Berufsnetzwerke, Hobbygruppen).

<!-- adding_a_field -->
## Ein Feld hinzufügen

Ein Feld hinzuzufügen braucht **zwei Schritte** – es definieren und es dann listen.

1. Klick im Seitenkopf auf **Create Custom Field**.
2. Fülle aus:
   - **Field nickname** – der Systemname (z. B. `occupation`); den trägst du in Schritt 4 ein
   - **Input type** – text, textarea, checkbox oder select
   - **Choices** – bei select: eine Option pro Zeile
   - **Field Name** – die Bezeichnung in Profilen (z. B. „Beruf“)
   - **Help text** – optionaler Hinweis unter dem Eingabefeld
3. Speichern.
4. Füge den **Nickname** des Felds der Liste **Basic** oder **Advanced** oben hinzu und klick auf **Submit**.

Schritt 4 ist nicht optional: Ein Feld, das in keiner Liste steht, bleibt unsichtbar – kein Eingabefeld im Profileditor und nichts auf der Profilseite.

![Der Dialog Create Custom Field](../../en/2-configuration/profile-fields/new.png)

<!-- editing_and_removing_fields -->
## Felder bearbeiten und entfernen

Klick unter **Custom Fields** auf ✏ neben einem Feld, um es zu ändern, oder auf **Delete**, um es zu entfernen. Löschen wirkt sofort, ohne Rückfrage.

Das Löschen eines Felds entfernt seine Definition; bereits gegebene Antworten bleiben in der Datenbank, werden aber nicht mehr gezeigt. Entferne auch seinen Nickname aus den Listen oben.

<!-- user_experience -->
## Was Nutzer sehen

Sobald es gelistet ist, füllen Nutzer das Feld unter **Profile → Bearbeiten** im Abschnitt „Zusätzliche Informationen“ aus. Ausgefüllte Werte erscheinen auf der Profilseite und der Profilkarte des Kanals; bestehende Profile zeigen es leer, bis es ausgefüllt wird.

Werte werden pro Profil gespeichert, also kann ein Kanal mit mehreren Profilen in jedem eine andere Antwort geben.
