# AHD Blackjack 1.0.0

Eigenständige TYPO3-Extension für das Sitepackage d3werk/ahd. Die Spielseite ist öffentlich erreichbar. Gäste sehen Registrierung und Top 10. Das TYPO3-Inhaltselement Frontend-Login stellt Anmelden, Abmelden und Passwortwiederherstellung bereit. Nur Mitglieder der konfigurierten Gruppe dürfen spielen. Alle Chips sind Spielpunkte ohne Geldwert.

## 1. Voraussetzungen

- TYPO3 14.3 LTS im Composer-Modus, PHP ab 8.2 mit mbstring und den von TYPO3 geforderten Erweiterungen. Bootstrap Package 16, Extbase, Fluid, felogin und die direkten Bibliotheken stehen in composer.json. Composer lädt die externen Pakete. Das Archiv enthält keinen vendor-Ordner.
- Das lokale AHD-Paket in Version 1.x wird benötigt. Sein eigenes Site Set heißt d3werk/ahd und lädt bootstrap-package/full. Die Extension bringt ihr eigenes Site Set d3werk/blackjack mit und bindet AHD sowie typo3/felogin ein.
- Gleiche Datenbankverbindung für pages, fe_users, fe_groups und beide Blackjack-Tabellen. Keine separate JSON-Datei, kein freier PHP-Endpunkt, keine externen Skripte oder Fonts.
- HTTPS, funktionsfähige TYPO3-Mailkonfiguration und ein eigener, gültiger TYPO3-Verschlüsselungsschlüssel. Versand zunächst über einen Testempfänger prüfen.

## 2. Installation als Symlink

Alle Befehle im Projektstamm neben der zentralen composer.json ausführen. Zunächst auf einem Testsystem arbeiten. Projektdateien und Datenbank vor der Installation sichern.

Falls AHD bereits als lokales Paket eingerichtet ist, diesen ersten Block überspringen. Das AHD-Archiv hat seine composer.json unmittelbar auf der obersten Ebene.

```bash
mkdir -p packages/ahd
unzip -n ahd_1.0.0.zip -d packages/ahd
composer config repositories.ahd '{"type":"path","url":"packages/ahd","options":{"symlink":true}}'
```

Auch das Blackjack-Archiv enthält die composer.json unmittelbar an der Wurzel. In einen leeren Ordner entpacken.

```bash
mkdir -p packages/blackjack
unzip -n blackjack_1.0.0.zip -d packages/blackjack
composer config repositories.blackjack '{"type":"path","url":"packages/blackjack","options":{"symlink":true}}'
composer require 'd3werk/blackjack:^1.0'
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
ls -ld vendor/d3werk/blackjack
readlink -f vendor/d3werk/blackjack
```

Das Ziel muss auf packages/blackjack zeigen. Bei bestehendem Path-Repository für packages/* mit aktivem Symlink genügt dieses Repository. AHD und Blackjack mit dem Projekt ausliefern, einschließlich composer.lock. Bei Konflikten mit dem Versionsstand zuerst die Composer-Meldung und `composer prohibits typo3/cms-core 14.3.0` prüfen. Keine Plattformanforderungen ignorieren.

Im Backend bei der Datenbankanalyse kontrollieren, dass tx_blackjack_player und tx_blackjack_ticket vorhanden sind. Unabhängige Löschvorschläge der Datenbankanalyse einzeln prüfen.

## 3. Benutzer und Site Set

1. Einen eigenen Ordner vom Typ „Ordner“ für Website-Benutzer anlegen. Beispiel-UID 42.
2. In genau diesem Ordner eine aktive Website-Benutzergruppe „Blackjack-Spieler“ anlegen. Beispiel-UID 7. Nur Rechte für das Spiel vergeben. Jede erfolgreiche Selbstregistrierung bekommt diese Gruppe. Keine privilegierten Gruppen oder Untergruppen verwenden.
3. In der Site-Konfiguration das Set „AHD – Blackjack“ auswählen. Ein bisher einzeln eingebundenes d3werk/ahd kann dort durch d3werk/blackjack ersetzt werden. Andere benötigte Sets beibehalten. Keine Rückabhängigkeit von AHD zu Blackjack eintragen.
4. Über den Einstellungseditor oder in config/sites/<site>/settings.yaml Benutzerordner, Gruppe und Absender setzen. Abschnitt aus Documentation/settings.example.yaml in die vorhandene Konfiguration einarbeiten. Bei bereits vorhandenem felogin-Abschnitt dessen weitere Einstellungen erhalten. Der Wert für felogin.pid muss auf denselben Ordner zeigen. Wenn eine bestehende Website andere Benutzerordner nutzt, den Ordner nur im Login-Inhaltselement dieser Seite überschreiben.
5. Die Beispielwerte durch reale UIDs und eine für den SMTP-Versand freigeschaltete Absenderadresse ersetzen. Caches leeren.

Beispiel für die Abhängigkeiten der Site in config/sites/<site>/config.yaml

```yaml
dependencies:
  - d3werk/blackjack
```

## 4. Spielseite im Backend anlegen

Eine öffentliche Standardseite „Blackjack“ mit zwei Inhaltselementen anlegen.

1. **Frontend-Login** aus felogin. Benutzerordner 42 auswählen, Passwortwiederherstellung aktivieren, nach Anmeldung auf derselben Seite bleiben und Logout anzeigen. Das Feld „Benutzername“ erwartet die E-Mail-Adresse in Kleinbuchstaben. Bei Bedarf den Hinweis „Als Benutzername deine E-Mail-Adresse eingeben“ als Überschrift oder Text ergänzen.
2. **Blackjack – Spieltisch und Registrierung** einmal darunter einfügen. Beide Elemente für Gäste und angemeldete Benutzer sichtbar lassen. Die Extension prüft die Spielberechtigung. Pro Seite genau ein Spieltisch. Durch die feste Sprungmarke #spiel bleibt der Tisch nach einer Formularaktion erreichbar.

Eine erfolgreiche Anmeldung richtet beim ersten Besuch noch kein öffentliches Profil ein. Der Spieler wählt zunächst ein Pseudonym. Das Spiel speichert 3–12 ASCII-Zeichen in Kleinschreibung. Erlaubt sind Buchstaben, Ziffern, Bindestrich und Unterstrich. Der Name ist installationsweit eindeutig. Vorhandene Konten benötigen die direkte Gruppenzuordnung im vorgesehenen Ordner. Bestehende Benutzernamen werden nicht umgeschrieben.

## 5. Registrierung und Datenschutz im Betrieb

- Schritt 1 versendet bei freier E-Mail-Adresse einen zwölfstelligen Hex-Code. Die Adresse wird getrimmt, kleingeschrieben und auf 80 Zeichen begrenzt. Bereits verwendete Adressen oder Benutzernamen werden in allen aktiven und deaktivierten, nicht gelöschten FE-Datensätzen der Installation berücksichtigt. Für mehrere voneinander unabhängige Mandanten diese Entscheidung vor Einsatz prüfen.
- Der Code ist zehn Minuten gültig. Eine Anforderung pro Quell-IP und Minute, ein aktiver Code je Adresse und Spielgruppe, höchstens fünf Codeprüfungen. Hinter einem Reverse Proxy die tatsächlich sichtbare REMOTE_ADDR prüfen. Bei gemeinsamer Proxy-Adresse teilen sich alle Besucher das Versandlimit. Bei öffentlichem Betrieb zusätzlich Rate-Limits am Webserver einrichten.
- Schritt 2 prüft Passwortwiederholung, mindestens 15 Zeichen, höchstens 72 Byte und eine konfigurierte FE-Passwortrichtlinie. Erst nach gültigem Code entstehen FE-Konto und Passwort-Hash. Kontoanlage und Einlösen des Codes erfolgen in einer Transaktion. Das Passwort wird an die TYPO3-Hashfunktion übergeben. Direkte DBAL-Anlage umgeht individuelle DataHandler-Hooks. Mandantenspezifische Pflichtfelder und Freigabeprozesse vor dem Einsatz abgleichen.
- An- und Abmeldung sowie Passwortwiederherstellung erfolgen über felogin. Keine zweite Sitzung. Abgelaufene Formulare neu laden. Die Aktionen sind nicht cachebar konfiguriert und nutzen TYPO3-Request-Tokens. Spielseite im Reverse Proxy oder CDN vom gemeinsamen HTML-Cache ausnehmen, POST-Inhalte nicht protokollieren.
- tx_blackjack_ticket speichert abgeleitete Kennungen, Code-Prüfwerte, Versuchszahl und Ablaufzeit. Abgelaufene Einträge werden beim nächsten Registrierungsvorgang bereinigt. Für feste Löschfristen zusätzlich eine regelmäßige Bereinigung vorsehen.
- tx_blackjack_player enthält FE-UID, Alias, Revision, laufende Partie einschließlich Restkarten, Statistik und Rekord. Die Top 10 zeigt öffentlich Alias, Rekord, Anzahl Hände zum Rekord und Datum. Auf der Seite über diese Anzeige informieren. Gesperrte, gelöschte oder abgelaufene Konten werden ausgeblendet. Der Datensatz bleibt bis zur gesonderten Löschung erhalten. Bei endgültiger Kontolöschung den zugehörigen Datensatz anhand player_id im Löschprozess mit entfernen. Vor einer Löschung die FE-UID prüfen.
- Frühere lokale Browserstände und die alte Highscore-JSON werden nicht importiert. Die Ausgangsdaten enthalten keine verifizierte Kontozuordnung. Alte öffentlich erreichbare PHP- und JSON-Dateien nach gesicherter Umstellung aus dem Webroot nehmen.

## 6. Spielablauf und Rangliste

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

## 7. Gestaltung mit AHD

Das AHD-Archiv definiert in Configuration/Sets/SitePackage/settings.yaml bereits Primary #eb3e4a und Secondary #013859. Die SCSS-Datei Resources/Public/Scss/Theme/_variables.scss enthält bisher nur einen Kommentar. Das vorhandene theme.scss importiert sie vor dem Bootstrap-Theme.

Die Komponente erbt Schrift, Buttons, Formulare und Bootstrap-Farben. Ihr CSS ist unter .bj begrenzt. Das Beispiel Documentation/_variables.example.scss zeigt optionale Werte für --bj-felt, --bj-accent und --bj-radius. Gewünschte Teile in AHD übernehmen. Bestehende SCSS- und Site-Farbdefinitionen abstimmen. Ein separates Kompilieren der Extension ist nicht nötig. Nach SCSS-Änderungen den Theme-Cache aktualisieren. Auf schmalen Flächen wandert die Rangliste unter das Spiel.

## 8. Wartung und Tests

| Pfad | Aufgabe |
| --- | --- |
| Classes/Domain/Game.php | Regeln, Zugprüfung, Kartenstapel, Auszahlung und gefilterte Ansicht |
| Classes/Service/Registration.php | Mailcode, Limits, Passwortprüfung und FE-Konto |
| Classes/Service/Players.php | Spielerprofil, Gruppenkontrolle, atomare Aktualisierung und Top 10 |
| Classes/Controller/TableController.php | POST-Verarbeitung und Fluid-Daten |
| Configuration/Sets/Blackjack | Site-Abhängigkeiten, Einstellungen und TypoScript |
| Resources/Private/Templates/Table/Index.html | Registrierung, Profil, Karten und Bedienung |
| Resources/Public/JavaScript/table.js | Chips, Tasten und Austausch des Tischbereichs per Fetch |

Der Browser übermittelt nur Aktion, gegebenenfalls Einsatz, Revision und Formularinformationen. Die Datenbank aktualisiert eine Partie nur bei identischer Revision. Mehrere Tabs können dadurch denselben Zug nicht doppelt abrechnen. Ohne JavaScript funktionieren die Formularaktionen mit vollständigem Seitenwechsel und manuellem Zahlenfeld. Mit JavaScript wird pro Zug die komplette TYPO3-Seite angefordert und nur der Tisch ersetzt. Für stark frequentierte Seiten die Last vorab messen.

```bash
php packages/blackjack/Tests/GameTest.php
```

Der enthaltene Test benötigt nur PHP. Geprüft werden unter anderem Asse, Split, Versicherung, Rundung, ungültige Züge und 5.000 zufällige Runden.

### Prüfstand vor Auslieferung

PHP 8.4, Regeltest und Syntaxprüfung. Separater SQLite-Test mit angepasstem Schema, DBAL, TYPO3-13.4-Komponenten und simuliertem Mailversand für Code, Wiedereinlösung, Hash, Profil, Gruppenzugriff, Versionskonflikt und Rangliste. Fluid-Teilrendering mit ersetzten TYPO3-spezifischen Form- und Asset-ViewHelpern. JavaScript-Chiplogik mit simulierten Elementen. Kein vollständiger TYPO3-14.3- oder Browsertest. Composer-Auflösung, Live-Mailversand, Login und Theme-Integration sind auf dem Zielsystem zu prüfen.

### Abnahme auf dem Testsystem

- [ ] Composer meldet Symlinking. Datenbankanalyse, Site Set und beide Inhaltselemente prüfen.
- [ ] Als Gast Registrierung und Top 10 prüfen. Falscher, abgelaufener und bereits eingelöster Code dürfen kein Konto erzeugen.
- [ ] Mailzustellung, Konto mit richtiger PID und Gruppe, Login, Logout und Passwortwiederherstellung testen.
- [ ] Falsche Gruppe und deaktiviertes Konto prüfen. Bei Namenskonflikt muss die Wahl eines neuen Alias möglich sein.
- [ ] Hand starten, Seite neu laden und in einem zweiten Tab öffnen. Nur der erste Zug derselben Revision darf zählen.
- [ ] Nach Anmeldung laufende Hand fortsetzen, Rekord und Neustart kontrollieren. Ohne gültiges Formular-Token darf kein Zug gespeichert werden.
- [ ] Mit und ohne JavaScript sowie auf Mobilgerät prüfen. Insbesondere vier Hände, große Zahlen, Kontrast, Tastaturfokus und Abmeldung nach längerer Sitzung kontrollieren.

### Hilfe bei Problemen

| Symptom | Prüfen |
| --- | --- |
| Hinweis zur Einrichtung | Ordner vom Typ 254, aktive Gruppe in genau diesem Ordner, Absender, geladene Site Settings |
| Login schlägt fehl | Login-Ordner, Benutzername in Kleinbuchstaben, aktiviertes Konto, Cookie-Domain und HTTPS |
| Keine Mail | SMTP-Protokoll, Spam-Ordner, Absenderfreigabe, Versandlimit und bestehendes Konto |
| Formular abgelaufen | Cookies, Proxy-Cache, Request-Token, erneuter Seitenaufruf |
| Fehlendes Styling | Site Set, Bootstrap Package 16, generierte öffentliche Assets, Theme-Cache |

### Referenzen

- [TYPO3 14.3 – Frontend Login und Site Settings](https://docs.typo3.org/c/typo3/cms-felogin/14.3/en-us/Configuration/SiteSets.html)
- [TYPO3 14.3 – Request Tokens](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Authentication/AuthenticationService/CSRFlikeRequestTokenHandling.html)
- [TYPO3 14.3 – Mail API](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/Mail/Index.html)
- [Bootstrap Package bei Packagist](https://packagist.org/packages/bk2k/bootstrap-package)
