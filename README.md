# Blackjack 1.1 für TYPO3

Spieltisch und öffentliche Ranglisten für das Bootstrap Package. Konten, abgeschlossene Runden und Kennzahlen findest du als Administrator unter **Site → Blackjack**. Alle Chips sind Spielpunkte ohne Geldwert.

## Schnellstart

1. [Extension installieren oder aktualisieren](#installation-und-update) und die Datenbank aktualisieren.
2. In der Website-Konfiguration das Site Set **Blackjack – Spieltisch und Ranglisten** hinzufügen.
3. Auf einer öffentlichen Standardseite das Inhaltselement **Blackjack – Spieltisch** einfügen. Ohne Benutzerordner und Gruppe kannst du sofort als Gast spielen.
4. Für gespeicherte Spiele unter **Site → Blackjack → Einrichtung** den Benutzerordner, die Gruppe und die Anmeldung einrichten. Die Selbstregistrierung ist optional.
5. Für eine eigene Bestenseite **Blackjack – Ranglisten** einfügen. Am Tisch kannst du die integrierten Ranglisten dann ausblenden.

| Ziel | Was du brauchst | Verhalten |
| --- | --- | --- |
| Gastspiel | Spieltisch auf einer Seite mit Bootstrap Package | 1.000 Chips, Spielstand in der TYPO3-Sitzung, keine Wertung |
| Geschlossener Spielerkreis | Benutzerordner, Spielergruppe und Frontend-Login | Persönliches Profil, gespeicherte Partie und öffentliche Top 10 |
| Offene Registrierung | Zusätzlich eine freigegebene Absenderadresse und funktionsfähiger Mailversand | Bestätigungscode per E-Mail und anschließende Anmeldung über TYPO3 |
| Bestenseite | Konfigurierte Spielergruppe und Inhaltselement Ranglisten | Auch für Besucher ohne Konto sichtbar |

## Installation und Update

Vorausgesetzt sind TYPO3 14.3 LTS im Composer-Modus, PHP ab 8.2, Bootstrap Package 16, Extbase, Fluid, Backend und felogin. Composer löst die Abhängigkeiten aus `composer.json` auf. Die drei Tabellen der Extension und `fe_users` müssen dieselbe Datenbankverbindung verwenden. Für den Betrieb HTTPS und einen eigenen TYPO3-Verschlüsselungsschlüssel einrichten.

### Neuinstallation

Im TYPO3-Projektstamm ausführen. Die ZIP-Datei enthält die Extension direkt ab Paketwurzel. In ein leeres Verzeichnis entpacken. Wenn es schon ein Path-Repository für `packages/*` gibt, entfällt `composer config`.

```bash
mkdir -p packages/blackjack
unzip -n blackjack_1.1.0.zip -d packages/blackjack
composer config repositories.blackjack '{"type":"path","url":"packages/blackjack","options":{"symlink":true}}'
composer require 'd3werk/blackjack:^1.1'
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Das optionale Sitepackage `d3werk/ahd` wird als Site Set mitgeladen, wenn es installiert ist. Ohne AHD bindet die Extension direkt `bootstrap-package/full` und `typo3/felogin` ein. Die Theme-Einstellungen der Website gelten weiterhin, einschließlich der eigenen Konfiguration von Webfonts. Das Spiel lädt selbst keine externen Fonts oder Skripte.

### Update von 1.0

1. Datenbank, lokale Anpassungen und Projektdateien sichern. Das Update zunächst in einer Testinstallation durchführen.
2. **Bei AHD-Websites** sicherstellen, dass das Projekt `d3werk/ahd` selbst per Composer anfordert. Bisher konnte es ausschließlich über Blackjack installiert worden sein. Das bisherige Path-Repository für AHD beibehalten.
3. Den Inhalt des lokalen Extension-Pakets durch Version 1.1 ersetzen. Individuelle Anpassungen abgleichen. Alte Kopien der Templates im Sitepackage prüfen. Der frühere Pfad `Resources/Public/Css/table.css` entfällt.
4. Im Projektstamm `composer update d3werk/blackjack --with-dependencies` ausführen. Bei einer festen Bindung an 1.0 zuerst die Anforderung auf `^1.1` umstellen. Änderungen an `composer.lock` prüfen.
5. `vendor/bin/typo3 extension:setup` und `vendor/bin/typo3 cache:flush` ausführen. Die Datenbankanalyse muss die neue Tabelle `tx_blackjack_round` und die neuen Zähler in `tx_blackjack_player` erkennen. Keine fremden Tabellen auf Verdacht löschen.
6. Unter **Site → Blackjack** die richtige Website wählen und die Einrichtung prüfen. Das bisherige Inhaltselement `blackjack_table` bleibt gültig. Bestehende Konten, Spielstände und Chiprekorde bleiben erhalten. Die neuen Summen und der Rundenverlauf beginnen mit der ersten nach dem Update abgeschlossenen Runde. Alte Zähler einzelner Serien werden nicht als Historie übernommen.

## Spielerkonten einrichten

### Website und Berechtigungen

1. In der Website-Konfiguration unter **Sets** das Set `d3werk/blackjack` aktivieren. Vorhandene benötigte Sets beibehalten. Das AHD-Set darf nicht selbst von Blackjack abhängen.
2. Im Seitenbaum einen Ordner vom Typ **Ordner** für Website-Benutzer anlegen. Darin eine aktive Website-Benutzergruppe für das Spiel erstellen. **Keine Gruppe mit zusätzlichen Zugriffsrechten** für die Selbstregistrierung einsetzen.
3. In **Site → Blackjack → Einrichtung → Einstellungen bearbeiten** unter **Blackjack** den Ordner auswählen und die UID der Gruppe eintragen. Bei unbekannter Gruppen-UID zuerst den Ordner speichern. Danach zeigt die Einrichtung die aktiven Gruppen mit ihren UIDs. Das Modul verknüpft keine Konten automatisch.
4. **Frontend-Login** aus felogin über dem Spieltisch einfügen und denselben Ordner auswählen. Alternativ eine eigene Login-Seite mit diesem Inhaltselement anlegen und unter **Seite mit Frontend-Login** auswählen. Anmelden, Abmelden und Passwortwiederherstellung erfolgen über felogin. Die ausgewählte Seite muss öffentlich erreichbar sein. Wer bereits andere Benutzerordner nutzt, konfiguriert den Ordner am Login-Element statt global.
5. Optional unter **Selbstregistrierung** eine für den SMTP-Versand freigegebene E-Mail-Adresse eintragen. Mit einem Testempfänger prüfen. Ein leerer oder ungültiger Absender sperrt nur die Selbstregistrierung.
6. Caches leeren und eine Anmeldung testen. Vorhandene Website-Benutzer brauchen eine direkte Gruppenzuordnung im angegebenen Ordner. Ein Benutzer kann erst nach Auswahl eines Pseudonyms spielen.

### Konfigurationsdateien als Alternative

Die Einstellungen werden direkt aus den Site Settings gelesen. Frühere individuelle TypoScript-Überschreibungen für Ordner, Gruppe und Absender dort eintragen. So arbeiten Backend und Frontend mit denselben Werten.

In `config/sites/<site>/config.yaml` die bestehende Liste erweitern.

```yaml
dependencies:
  - d3werk/blackjack
```

In `config/sites/<site>/settings.yaml` die Werte aus [Documentation/settings.example.yaml](Documentation/settings.example.yaml) übernehmen und anpassen. Beispiel-UIDs ersetzen.

| Einstellung | Bedeutung |
| --- | --- |
| `blackjack.storagePid` | UID des Benutzerordners, z. B. 42 |
| `blackjack.groupUid` | UID der aktiven Gruppe in diesem Ordner, z. B. 7 |
| `blackjack.loginPid` | Optionaler Link zur Anmeldeseite. 0 für ein Login-Element auf der Spielseite |
| `blackjack.sender` | Absender für Bestätigungscodes. Leer für geschlossenen Spielerkreis |
| `felogin.pid` | Ordner für das Login. Kann im Login-Inhaltselement überschrieben werden |

## Inhaltselemente für die Redaktion

- **Blackjack – Spieltisch** einmal je Seite einsetzen. Spieltisch und Login auch für Gäste sichtbar lassen. Unter „Spieltisch“ ermöglicht **Immer als Gasttisch anzeigen** eine Übungsseite auch bei eingerichteter Gruppe. **Ranglisten am Tisch ausblenden** nutzt die ganze Breite für das Spiel. Die Wertung bleibt im Mitgliedermodus aktiv.
- **Blackjack – Ranglisten** unabhängig vom Tisch platzieren. Die Auswahl im Reiter „Ranglisten“ umfasst alle drei Bestenlisten oder jeweils Chiprekorde, gewonnene Hände oder gewonnene Blackjacks. Eine Anmeldung ist zum Lesen nicht erforderlich.
- **Frontend-Login** zeigt das reguläre TYPO3-Formular. Bei Selbstregistrierung ist die kleingeschriebene E-Mail-Adresse der Benutzername. Bestehende Benutzernamen werden beibehalten.

## Administration und Auswertung

Das Backend-Modul ist wegen der Kontodaten ausschließlich für Administratoren sichtbar. Bei mehreren Websites oben die Website wählen und **Anzeigen** drücken. Die Auswertung gilt für die aktuelle direkte Mitgliedschaft in Ordner und Gruppe. Websites mit derselben Gruppe und demselben Ordner sehen dieselben Ergebnisse.

| Bereich | Inhalt und Bedienung |
| --- | --- |
| Übersicht | Konten mit mindestens einer Anmeldung, Profile, Spieler mit abgeschlossenen Runden, Gewinnquote, Ergebnisse, Einsatz und Saldo. Die letzten zehn Runden stehen darunter. |
| Spielerkonten | Alle Mitglieder einschließlich Konten ohne Spielprofil, Registrierungsdatum, letzte TYPO3-Anmeldung, Status und letzter Spielzeitpunkt. Nach Benutzername, E-Mail oder Alias suchen. Rundenzahl für die Ergebnisse aufklappen. Konten über den Link zum Benutzerordner in TYPO3 pflegen. |
| Spielrunden | Die jüngsten Abschlüsse zuerst, 25 pro Seite. Einsatz inklusive Versicherung, Saldo, Guthaben und Anzahl gewonnener, verlorener und unentschiedener Hände pro Runde. |
| Ranglisten | Dieselben drei öffentlichen Top 10 wie im Frontend. Bei Rekordgleichstand entscheidet der frühere Zeitpunkt, anschließend die niedrigere Benutzer-UID. Bei gleich vielen Siegen oder Blackjacks entscheidet die niedrigere UID. |
| Einrichtung | Prüfung von Site Set, Datenbank, Ordner, Gruppe, Anmeldeseite und Absenderformat. Links zu Einstellungen und Datensätzen. Bei fehlenden Voraussetzungen öffnet sich dieser Bereich direkt. |

**So werden Zahlen berechnet.** Eine Runde kann durch Teilen bis zu vier Hände enthalten. Die Gewinnquote ist der Anteil gewonnener Hände an allen abgeschlossenen Händen einschließlich Remis. Ein gewonnener natürlicher Blackjack zählt als Sieg und zusätzlich unter Blackjacks. Der Saldo ist die Auszahlung abzüglich Einsatz. Ein Serien-Neustart ändert weder diese Gesamtwerte noch den Rekord. Gastspiele und offene Runden zählen nicht. „Letzte Anmeldung“ ist der von TYPO3 gespeicherte Zeitpunkt und keine Live-Anwesenheitsanzeige.

**Sichtbarkeit.** Die öffentliche Rangliste enthält nur Pseudonym, Platz und positiven Wert aktiver Mitglieder. Gesperrte und abgelaufene Konten bleiben für die Administration sichtbar. Gelöschte oder aus der Gruppe entfernte Konten erscheinen in keiner Auswertung. Pro FE-Konto existiert ein Spielprofil. Bei Gruppenwechsel folgen die Daten dem Konto. Für strikt getrennte Spielerkreise getrennte Konten verwenden.

## Registrierung und Datenschutz im Betrieb

- Schritt 1 versendet bei freier E-Mail-Adresse einen zwölfstelligen Hex-Code. Die Adresse wird getrimmt, kleingeschrieben und auf 80 Zeichen begrenzt. Bereits verwendete Adressen oder Benutzernamen werden in allen aktiven und deaktivierten, nicht gelöschten FE-Datensätzen der Installation berücksichtigt. Für mehrere voneinander unabhängige Mandanten diese Entscheidung vor Einsatz prüfen.
- Der Code ist zehn Minuten gültig. Eine Anforderung pro Quell-IP und Minute, ein aktiver Code je Adresse und Spielgruppe, höchstens fünf Codeprüfungen. Hinter einem Reverse Proxy die tatsächlich sichtbare REMOTE_ADDR prüfen. Bei gemeinsamer Proxy-Adresse teilen sich alle Besucher das Versandlimit. Bei öffentlichem Betrieb zusätzlich Rate-Limits am Webserver einrichten.
- Schritt 2 prüft Passwortwiederholung, mindestens 15 Zeichen, höchstens 72 Byte und eine konfigurierte FE-Passwortrichtlinie. Erst nach gültigem Code entstehen FE-Konto und Passwort-Hash. Kontoanlage und Einlösen des Codes erfolgen in einer Transaktion. Das Passwort wird an die TYPO3-Hashfunktion übergeben. Direkte DBAL-Anlage umgeht individuelle DataHandler-Hooks. Mandantenspezifische Pflichtfelder und Freigabeprozesse vor dem Einsatz abgleichen.
- An- und Abmeldung sowie Passwortwiederherstellung erfolgen über felogin. Keine zweite Sitzung. Abgelaufene Formulare neu laden. Die Aktionen sind nicht cachebar konfiguriert und nutzen TYPO3-Request-Tokens. Spielseite im Reverse Proxy oder CDN vom gemeinsamen HTML-Cache ausnehmen, POST-Inhalte nicht protokollieren.
- tx_blackjack_ticket speichert abgeleitete Kennungen, Code-Prüfwerte, Versuchszahl und Ablaufzeit. Abgelaufene Einträge werden beim nächsten Registrierungsvorgang bereinigt. Für feste Löschfristen zusätzlich eine regelmäßige Bereinigung vorsehen.
- Das Profil enthält die FE-UID, einen installationsweit eindeutigen Spielnamen (3–12 ASCII-Zeichen, Kleinbuchstaben, Zahlen, Unterstrich oder Bindestrich), die laufende Partie einschließlich Restkarten, Revision, Summen und Rekord. Die Historie enthält je abgeschlossener Runde Spieler-ID, Revision, Zeitpunkt, Guthaben, Einsatz und Ergebnisse. Keine Kartenfolgen im Verlauf.
- Besucher vor Profilanlage über die öffentliche Namensanzeige und Speicherung informieren. Löschfristen festlegen. Bei endgültiger Löschung nach Prüfung der FE-UID sowohl die Runden in `tx_blackjack_round` als auch das Profil in `tx_blackjack_player` anhand von `player_id` entfernen. Das Ausblenden eines Kontos löscht diese Daten nicht automatisch.
- Spielaktionen benötigen ein gültiges TYPO3-Request-Token und den aktuellen Revisionsstand. Profil, Zähler und Rundeneintrag werden in derselben Transaktion geschrieben. Gastspiele speichern nur in der TYPO3-Sitzung und werden nie in ein Mitgliedskonto übernommen.

## Spielablauf und Rangliste

Das Zahlenfeld startet bei 5. Die Chips erhöhen den Wert um 5, 25, 100 oder 500. „Löschen“ leert das Feld. Einsätze erfolgen in Fünferschritten mit maximal einer Million pro Startwette. Startkapital 1.000, Guthabengrenze eine Milliarde.

Sechs Kartenspiele werden serverseitig gemischt. Bei weniger als 80 verbleibenden Karten wird vor der nächsten Runde neu gemischt. Ein Ass zählt 1 oder 11. Die Bank steht auch auf Soft 17. Ein natürlicher Blackjack gewinnt 3:2, andere Gewinne 1:1, Gleichstand gibt den Einsatz zurück. Die Versicherung gegen ein sichtbares Ass kostet den halben Einsatz und gewinnt 2:1, falls die Bank Blackjack hat. Bruchteile werden wie in der Vorlage abgerundet.

| Zug | Taste | Bedingung |
| --- | --- | --- |
| Karte | H | Aktive Hand unter 21 |
| Halten | S | Aktive Hand |
| Verdoppeln | D | Zwei Karten und ausreichend Chips, danach genau eine Karte |
| Teilen | P | Gleicher Kartenwert, ausreichend Chips, maximal vier Hände |
| Aufgeben | Schaltfläche | Erste ungeteilte Hand mit zwei Karten nach Prüfung der Bank |
| Versicherung | Schaltfläche | Sichtbares Ass und genug Chips |

Geteilte Asse bekommen genau eine weitere Karte. Nach Split zählt 21 als normaler Gewinn. Eine laufende Hand ist nach erneuter Anmeldung wieder verfügbar. Der Neustart setzt Guthaben und Statistik zwischen Runden zurück. Der persönliche Rekord bleibt bestehen. Pro Konto zählt der höchste positive Endstand einer abgerechneten Runde. Bei Gleichstand steht der frühere Rekord vorn. Die Rangliste kann deshalb auch Werte unter 1.000 enthalten.

## SCSS und Bootstrap Package

Der Einstieg ist `Resources/Public/Scss/table.scss`. `_game.scss` enthält Tisch, Karten und Bedienelemente, `_rankings.scss` die Ranglisten. Das Bootstrap Package kompiliert den Einstieg bei Bedarf. Der TYPO3 AssetCollector lädt das Ergebnis nur einmal pro Seite mit Blackjack. Ein separater Node-Build ist nicht erforderlich.

Die Komponente nutzt Bootstrap-Variablen, Formulare und Buttons. Alle eigenen Regeln sind auf `.bj` begrenzt. Die Farben von Filz und Akzenten sowie die Ecken lassen sich über `--bj-felt`, `--bj-accent` und `--bj-radius` im Site-Theme ändern. Siehe [SCSS-Beispiel](Documentation/_variables.example.scss). Nach Änderungen den Bootstrap-Package- und TYPO3-Cache leeren. Das Backend nutzt die nativen TYPO3-Komponenten und Farben.

## Fehlerhilfe

| Beobachtung | Nächster Schritt |
| --- | --- |
| Gastspiel trotz vorhandener Konten | Im Inhaltselement „Immer als Gasttisch anzeigen“ prüfen. Im Backend die richtige Website wählen und die Einrichtung inklusive Datenbank kontrollieren. |
| Keine Registrierung | Absenderadresse prüfen, als Gast aufrufen. Bei bestehendem Konto die Anmeldung verwenden. |
| Keine Mail | SMTP-Protokoll, Spam-Ordner, Absenderfreigabe und Versandlimit prüfen. |
| Anmeldung fehlt oder schlägt fehl | Login-Inhaltselement, Benutzerordner, Gruppenzuordnung, Kontoaktivierung und Cookies prüfen. Die Einrichtung prüft die Seiten-UID, nicht den Inhalt eines individuellen Login-Formulars. |
| Leere Rangliste | Profil anlegen und eine Runde abschließen. Für Siege und Blackjacks ist jeweils ein positiver Wert nötig. |
| Formular abgelaufen | Seite neu laden, Cookies und Proxy-Caches prüfen. Nur einen Spieltisch je Seite verwenden. |
| Fehlendes Styling | Bootstrap Package 16, SCSS-Parser, Schreibrechte in typo3temp, Asset-Symlinks und Theme-Cache kontrollieren. |

## Entwicklung und Tests

Im TYPO3-Projektstamm ausführen. Der Spieltest braucht nur PHP. Die beiden Datenbanktests nutzen die Composer-Abhängigkeiten des Projekts, den TYPO3-SQL-Parser und eine isolierte SQLite-Datenbank im Arbeitsspeicher (pdo_sqlite).

```bash
php packages/blackjack/Tests/GameTest.php
php packages/blackjack/Tests/SetupTest.php
php packages/blackjack/Tests/StatisticsTest.php
```

Die Tests prüfen unter anderem 5.000 zufällige Spielrunden, Gruppengrenzen, fehlende Konfiguration, alte Spielstände, geteilte Hände, Versicherung, parallele Spielzüge, Rollback, Datenschutz der Top 10 und Seitenwechsel. Für die Abnahme auf dem Zielsystem zusätzlich prüfen:

- [ ] Gastpartie mit und ohne JavaScript spielen, neu laden und auf dem Mobilgerät prüfen.
- [ ] Bestätigungscode an eine Testadresse senden, Konto anlegen, Login, Logout und Passwortwiederherstellung testen.
- [ ] Konto ohne Profil im Backend suchen. Alias anlegen, Runde abschließen und Ergebnis in beiden Ranglisten vergleichen.
- [ ] Spielstand in zwei Tabs öffnen. Den zweiten Zug mit veralteter Revision ablehnen. Nach Serien-Neustart die Gesamtwerte kontrollieren.
- [ ] Konto deaktivieren und prüfen, dass der Spielname aus den öffentlichen Listen verschwindet.
- [ ] Bei größeren Installationen Last und Speicherverbrauch messen. Ein Spielzug fordert die TYPO3-Seite an und aktualisiert am Browser nur Tisch und Ranglisten.

### Referenzen

- [TYPO3 14.3 – Frontend Login und Site Settings](https://docs.typo3.org/c/typo3/cms-felogin/14.3/en-us/Configuration/SiteSets.html)
- [TYPO3 14.3 – Request Tokens](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Authentication/AuthenticationService/CSRFlikeRequestTokenHandling.html)
- [TYPO3 14.3 – Mail API](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Mail/Index.html)
- [Bootstrap Package bei Packagist](https://packagist.org/packages/bk2k/bootstrap-package)
