# LoxBerry-Plugin-Kodi NG

Version 1.2.40 · LoxBerry ab 3.0 · PHP 7.4 und 8.x

Installiert Kodi direkt auf dem LoxBerry (Raspberry Pi) und verbindet es mit
Loxone. Zustand und Ereignisse gehen per **MQTT** über das LoxBerry MQTT
Gateway an den Miniserver und auf Wunsch zusätzlich per **UDP**; gesteuert wird
Kodi über JSON-RPC. Die Importdateien für Loxone Config erzeugt das Plugin
selbst.

## Neu in 1.2.40

- **Behoben – beendetes Kodi als Ausfall gemeldet:** Wer Kodi im Plugin oder in Kodi selbst beendet hatte, bekam nach zehn Minuten die Ansage „Kodi antwortet nicht mehr“, solange der Autostart eingeschaltet war. Ein beendetes Kodi ist jetzt keine Störung mehr, und der Healthcheck zeigt dafür einen Hinweis statt einer Warnung. Ist Kodi abgestürzt, sagen Ansage, SignalBot-Meldung und Healthcheck genau das, auch wenn „Kodi zusätzlich über JSON-RPC abfragen“ ausgeschaltet ist, wie ab Werk. „Kodi antwortet wieder“ kommt nur mit dieser Abfrage, denn ohne sie weiß das Plugin nicht, ob Kodi antwortet.
- **Behoben – Kodi auf einem anderen Gerät:** Zeigt „Adresse des Kodi-Rechners“ auf ein anderes Gerät, etwa eine Fernsehbox, meldet das Plugin dessen Ausschalten nicht mehr als Ausfall. Der Healthcheck tat das schon bisher nicht.
- **Behoben – Meldung ohne Wartezeit:** Wurde der Autostart, der Statussender oder der LoxBerry während einer Störung aus- und später wieder eingeschaltet, zählte die Zeit dazwischen mit, und die Meldung kam sofort. Jetzt zählen nur die zehn Minuten, in denen das Plugin wirklich nachgesehen hat; nach einem Neustart des LoxBerry beginnen sie neu, damit Kodi in Ruhe laden kann. Das gilt auch für den Healthcheck. Mit dem Ausschalten des Statussenders ist eine gemeldete Störung erledigt: Nach dem Einschalten kommt dazu keine Entwarnung, und ein Kodi, das weiter nicht antwortet, wird nach zehn Minuten neu gemeldet.
- **Behoben – Trockenlauf:** Der Trockenlauf des Statussenders (`--trocken`) löst keine Ansage mehr aus.
- **Ansagen und SignalBot:** Hat sich eine Störung schon erledigt, bevor die Meldung hinausgeht, wird sie nicht mehr gesendet. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung nach einer Entwarnung bald wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wird eine Meldung eingeschaltet, während die Störung schon besteht, kommt sie nach der üblichen Wartezeit einmal; bisher blieb sie aus. Ist der MQTT-Broker gerade nicht erreichbar, geht die Meldung an SignalBot hinaus, sobald er wieder da ist; bisher ging sie verloren.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.

## Neu in 1.2.39

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird: ob Kodi installiert ist und trotz eingeschaltetem Autostart nicht läuft, ob der Statussender arbeitet und seine Werte an das MQTT-Gateway gelangen (Fehler nach dem Dreifachen des eingestellten Takts, frühestens nach 15 Minuten), ob Kodi auf Abfragen antwortet (nur, wenn es auf diesem LoxBerry läuft), ob die Einstellungen lesbar sind und ob die Haken im MQTT-Gateway V2 gesetzt sind. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Eine beschädigte Einstellungsdatei wird beim Öffnen der Seite aus der Zweitschrift zurückgeholt; der beschädigte Stand bleibt als `kodi.json.kaputt` liegen.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 1.2.38

- **Berichtigt:** Im Reiter *Test* war die Zeile „Übersteht die Sicherung eine Rundreise?“ rot, solange die Sprachansagen noch nie gespeichert waren. Die Sicherung selbst war richtig.

## Neu in 1.2.37

- **Reiter „Schaubild“:** Er zeigt die Wiedergabe als Karte mit Titel, Fortschritt und erwartetem Ende, den Zustand von Kodi und die Wiedergabe der letzten 24 Stunden auf einer Zeitleiste. Wiedergabe/Pause, Stopp, Spulen, Titelwechsel, Lautstärke, Stumm und Beenden lassen sich dort bedienen; ab Werk ist das aus. Der Probelauf sagt ohne zu schalten, was gesendet würde, und die letzten 20 Befehle stehen mit Herkunft darunter.
- Der Statussender fragt dafür in derselben JSON-RPC-Abfrage zusätzlich Position und Dauer ab und merkt sich den Verlauf eines Tages (nur läuft, Pause oder nichts, ohne Titel) in seiner Zustandsdatei; ein weiterer Aufruf an Kodi entsteht nicht. Mit eingeschalteter Abfrage „Wiedergabe und Titel“; an einem laufenden Kodi nicht gemessen.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 1.2.36

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.

## Neu in 1.2.34

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 1.2.33

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).

## Neu in 1.2.32

- **Aufgeräumt – keine fest eingetragene Fassungsnummer mehr (Entscheidung des Hausherrn 22.11.2026):** Der Helfer `bin/elevatedhelper.pl` trug eine Variable mit der Nummer 1.2.0, die nirgends benutzt wurde; sie ist entfernt. An der Wirkung ändert sich nichts.

## Neu in 1.2.31

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 1.2.30

- **Behoben – Takt lief während des Updates:** Während einer Aktualisierung ruht jetzt der Minutentakt, bevor irgendetwas angelegt wird. Bis 1.2.29 lief er in der Lücke zwischen dem Löschen der alten Fassung und `postinstall.sh` und legte im Datenordner `befehle/` neu an. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.
- **Geändert – Sprachdateien aufgeräumt:** Fünf Sprachtexte der früheren eigenen Prüfung alter Textsicherungen sind entfallen; seit dem gemeinsamen Sicherungsmodul 1.2.11 prüft und meldet das Modul diese Dateien selbst. Am Verhalten ändert sich nichts. Gemessen auf dem Arbeitsrechner: beide Sprachdateien unter PHP 7.4 und 8.4 gelesen, Prüfung der Sprachschlüssel und Platzhalter vorher und nachher gleich; am Gerät nicht gemessen.

## Neu in 1.2.29

- **Verhalten geändert – Einstellungen sichern und zurückspielen über das gemeinsame Sicherungsmodul 1.2.11:** Beide Knöpfe im Reiter Einstellungen verhalten sich jetzt wie in den übrigen Plugins dieser Reihe.
  - Die Sicherung ist jetzt eine JSON-Datei (`kodi_ng_einstellungen.json`) mit einem lesbaren Kopf: Kennzeichen `LoxBerry-Plugin-KODI-NG`, Fassung, Zeitpunkt und Hinweis. Inhalt wie bisher: alle Einstellungen samt Benutzer und Passwort für Kodi, die Sprachansagen ohne Sprechtoken, der Autostart, die sieben Felder im Kodi-Addon und, falls hinterlegt, die Codec-Lizenzen mit ihrer Seriennummer. Was bisher als Kommentar in der Datei stand (ein gespeicherter Wert, der nicht mehr zulässig ist, ein nicht feststellbarer Autostart, nicht lesbare Addon-Einstellungen), nennt jetzt der Kopf `_warnung` – nur mit Namen, nie mit Werten.
  - Ältere Textsicherungen der Fassungen 1.2.3 bis 1.2.28 werden weiter angenommen: Das Plugin erkennt sie an ihrer ersten Zeile „# Kodi NG - Sicherung der Einstellungen“ und wandelt sie vor dem Zurückspielen in die neue Form um; die Meldung sagt es. Eine andere Textdatei wird als „keine lesbare Sicherung“ abgewiesen. Die umgewandelte Form ist dieselbe wie in WOLF ISM NG und Smartmeter classic: Sie trägt kein Kennzeichen, sondern den Kopf `_aus_textsicherung` mit der ersten Zeile der Textsicherung, und was sich nicht lesen ließ, steht mit Namen und Grund im Kopf `_text_mangel`.
  - Dass eine Textsicherung umgewandelt wurde, sagt nach dem Zurückspielen ein Satz des gemeinsamen Sicherungsmoduls, in Kodi NG, Smartmeter classic und WOLF ISM NG wortgleich. Was sich darin nicht lesen ließ, tragen alle drei mit denselben Kennungen in `_text_mangel` ein (`ZEILE`, `DOPPELT`, `KOPF`, `WERT`, `ABSCHNITT`), und das Modul weist die Datei wie bisher ab, mit denselben Sätzen und mit dem Namen der Stelle, nie mit einem Wert.
  - Trägt die Datei in den Sprachansagen ein Sprechtoken, sagt die Meldung jetzt genau das und nennt das Feld (etwa `tts.alexa_token`), nie seinen Wert. Bisher hieß es nur „Die Sprachansagen ließen sich nicht speichern“. Die Datei wird wie bisher abgewiesen, und das geltende Sprechtoken bleibt.
  - „Zurückspielen“ wirkt nur, wenn der Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“ unmittelbar vor dem Knopf gesetzt ist; ohne ihn wird die Datei nicht gelesen und nichts geändert. Der Haken für die Codec-Lizenzen bleibt, wie er war.
  - Eine Einstellung in der Datei, die diese Fassung nicht kennt, wird verworfen und mit ihrem Namen genannt; die übrigen werden trotzdem zurückgespielt. Bis 1.2.28 wurde die ganze Datei abgewiesen.
  - Ein leerer Wert in der Datei überschreibt keinen gespeicherten; der bisherige Wert bleibt und wird genannt. Das gilt auch für das Passwort und für die Felder im Kodi-Addon: Bisher löschte ein leeres Passwort in der Sicherung das gespeicherte, und ein leeres Addon-Feld wurde ins Addon geschrieben.
  - Fehlt eine Einstellung in der Datei, behält sie wie bisher ihren Wert und wird jetzt genannt.
  - Wie bisher ändert eine Datei mit einem ungültigen Wert, einem doppelten Schlüssel, einer unlesbaren Zeile oder einem Sprechtoken gar nichts, und alle Beanstandungen werden genannt – jetzt mit dem Namen der Einstellung, nicht mehr mit ihrem Wert.
  - Einträge der geltenden Konfiguration, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weg und werden mit ihrem Namen genannt. Bisher blieben sie stehen.
  - Die Datei darf bis 256 KB groß sein (bisher 64 kB). Eine Datei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird gelesen wie ohne sie.
  - Nach dem Zurückspielen zieht das Plugin wie bisher Autostart, Fernsteuerung aus dem Heimnetz, Addon-Felder und Lizenzen nach und sagt, was dabei geschah.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Die Zweitschrift `<ordner>.backup.json` neben dem Konfigurationsordner wird wie bisher bei jedem Speichern nachgezogen.
- Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4: mit dem Prüfstand, der über einen Webserver die echten Knöpfe drückt, und mit den Textsicherungen aller 26 Fassungen 1.2.3 bis 1.2.28, erzeugt über deren eigenen Knopf und über den Knopf dieser Fassung zurückgespielt. Autostart, Addon-Felder und Lizenzen kommen nur über den Helfer, den es auf dem Arbeitsrechner nicht gibt; gemessen ist dort nur, dass sie gelesen, geprüft und an den Helfer weitergegeben werden. Am Gerät nicht gemessen.

## Neu in 1.2.28

- **Reiter Test, Zeile „Übersteht die Sicherung eine Rundreise?“:** Seit 1.2.24 war sie auf jeder Anlage ein Kreuz mit „ansage_block“. Die Sicherung trägt die Sprachansagen bewusst ohne Sprechtoken, und das Zurückspielen setzt die geltenden Token wieder ein; die Zeile verglich trotzdem die verschlüsselte Zeichenkette. Jetzt vergleicht sie den Inhalt, den die Sicherung tragen soll. Fehlt beim Zurückspielen wirklich etwas, bleibt sie rot. An Sicherung und Zurückspielen selbst ändert sich nichts.
- **Vorlage „Kodi Befehle (MQTT)“:** Die Beschreibung nennt die Haken jetzt mit ihrem Wortlaut aus der Oberfläche („Befehle über MQTT annehmen“, „Eingreifende Befehle über MQTT zulassen“) und mit Umlauten. Titel und Befehle sind unverändert; wer die Vorlage schon eingespielt hat, muss nichts tun.

## Neu in 1.2.27

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 1.2.26

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 1.2.25

- **Fremder Dienst auf dem Kodi-Port:** Nur eine Antwort `pong` auf den Ping zählt als Kodi. Bisher galt jede JSON-Antwort als „erreichbar“ und „stop“ und überschrieb den letzten Stand; jetzt steht `erreichbar` auf 0, und die Wiedergabe bleibt „-“ (nicht feststellbar).
- **Fehlertext statt Absturz:** Ein Feld `error` als Text bringt den Sender unter PHP 8 nicht mehr zum Absturz.
- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.

## Neu in 1.2.24

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt *Sprachansagen*, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** nur der Ausfall: Kodi steht auf Autostart und antwortet seit 10 Minuten nicht, und wieder da (nur nach einer angesagten Störung); nachts schweigt das. Die Wiedergabe wird nie angesagt.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Abschnitt *Sprachansagen* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage spricht immer. Ausgabeart, Ziele und Regeln reisen in der Sicherung mit, das Sprechtoken nie.
* **Der Dienst wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.


## Neu in 1.2.23

Pflegefassung der Nachtwelle (29.10.2026), ohne neue Funktion:

* **Befehlsbrücke 1.0.2** (gemeinsame Stammfassung, bisher 1.0.0): `stop` legt als root nichts mehr an, die
  Startausgabe wird gekappt, eine leere oder ungültige Uhr startet die Brücke bei liegender Aktualisierungsmarke
  nicht, der Befehlsordner ist nur für das Plugin lesbar (0700). Themen, Quittungen und Haken bleiben, wie sie
  waren. Die Vorlage der MQTT-Befehle baut dieses Plugin selbst; sie hatte schon Windows-Zeilenenden (CRLF).
* **Reiter Test, neue Zeile „Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?“** Unter MQTT-Gateway V2
  liest das Plugin `config/system/subscriptions.json` und nennt jeden Datenpunkt der Hakenliste (Reiter
  Einbindung in Loxone), der dort nicht angehakt ist, und jeden, bei dem „Noncached“ nicht stimmt (`status/ok`, `erreichbar` und `event` brauchen es, die übrigen nicht).
  Unter Gateway V1 heißt die Zeile „trifft nicht zu“.

## Neu in 1.2.22

**Befehle über MQTT.** Die 26 Steuerbefehle gehen jetzt auch über das MQTT-Gateway: Loxone sendet
`publish kodi/befehl/<name> 1` (etwa `taste/ab`, `wiedergabe/pause`, `ton/lauter`, `beenden`), die gemeinsame
Befehlsbrücke des Plugins gibt jeden per JSON-RPC über HTTP an Kodi weiter und quittiert ihn unter
`kodi/befehl/<name>/quittung`. Pause, Stopp, Spulen und Titelwechsel wirken auf den laufenden Spieler – auch bei
Musik. Zwei neue Haken im Reiter MQTT, beide ab Werk aus: „Befehle über MQTT annehmen“ und „Eingreifende Befehle
über MQTT zulassen“ (nur „Kodi: beenden“). Neu als Abhängigkeit: `mosquitto-clients`.

**Einbindung in Loxone nach dem Musterprojekt.** Werte als Virtuelle Eingänge mit dem Namen des MQTT-Gateways
(Namenstabelle mit Kopierknopf, Hakenliste für Gateway V2), Befehle über die neue Vorlage „MQTT-Befehle“. Die
Eingangsvorlage mit HTTP-Eingängen ist entfallen. Der direkte Weg `tcp://…:9090` bleibt für bestehende Anlagen;
der neue Haken „Kodis Fernsteuerung aus dem Heimnetz zulassen“ (ab Werk an) schließt ihn auf Wunsch – wirksam nach
einem Neustart von Kodi.

**Lebenszeichen nach Hausform.** Neu `status/zaehler` (0–999, läuft um) und `status/ts`; `herzschlag` und
`zeitstempel` gehen weiter hinaus. Der Statussender ist bei einer Neuinstallation ab dem ersten Speichern an; ein
Update ändert den gespeicherten Wert nicht.

**Update von älteren Fassungen berichtigt.** Ein Update von 1.2.12 oder älter meldete `<FAIL>` und ließ die
Sicherung mit dem Kodi-Kennwort liegen; jetzt wird je Datei verglichen. Ein abgebrochenes Update verliert beim
zweiten Anlauf die Sicherung nicht mehr (die Marke fällt erst nach dem geprüften Zurückstellen).

**Weitere Korrekturen.** Das Kodi-Addon meldet an `127.0.0.1` (bestehende Anlagen sehen im Reiter MQTT einmal
„abweichend“, bis „Addon-Einstellungen setzen“ gedrückt ist); Addon-Fassung 3.2.2 (nur Beschreibung). Die
Deinstallation leert auch ein abweichendes Addon-Präfix und fasst bei fremdem Pluginnamen nichts an. Reiter Test und
MQTT laden frisch; die Addon-Tabelle fragt den Helfer nur noch im Reiter MQTT. Hilfelink auf die Wiki-Seite. Das
unbenutzte Werkzeug `bin/kodi-rpc` ist entfernt. Kleinere Härtungen in den Hakenskripten und im Helfer
(Rechte und fsync beim Schreiben der config.txt, eingerückte Zeilen).

## Neu in 1.2.21

Einbindung in Loxone, Seite „Kodi-NG Wiedergabe“: Text zu Nr. 4 „Türklingel (eigene Quelle)“
berichtigt. Als eigene Quelle für den Platzhalter nennt die Tabelle jetzt den Digitaleingang des
Klingeltasters oder den Klingelausgang der eigenen Türstation (bisher „Intercom-Plugin“ – Loxone ruft
das Intercom-Plugin auf, nicht umgekehrt). Wortgleich mit dem Musterprojekt. Kein Neuimport nötig,
Vorlagen und Dienst sind unverändert.

## Neu in 1.2.20

Einbindung in Loxone: Eingang En der Analogwertvalidierung nicht negieren (Hinweis und Bild);
ohne diese Korrektur löste die Ausfallmeldung nie aus. Wer die Seite schon gebaut hat: Haken bei
‚En‘ entfernen.

## Neu in 1.2.19

Vollausstattung aus dem [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt): Der Reiter „Einbindung in
Loxone“ zeigt in Schritt 6 drei Baustein-Listen – Zustand und Meldungen, Fernbedienung sowie Wiedergabe
und Automatik (Pause bei der Türklingel, Stopp beim Verlassen des Hauses, Anschluss für das Licht beim
Filmstart) –, je mit Bild und Schritt-für-Schritt-Anleitung (28, 24 und 38 Zeilen statt 13).

## Neu in 1.2.18

Der Reiter „Einbindung in Loxone“ zeigt unter der Baustein-Liste wieder eine Tabelle aller Befehle der
Vorlage „Kodi steuern (LoxBerry-Plugin)“ mit ihrem Namen in Config und ihrer Bedeutung.

## Neu in 1.2.17

Reiter „Einbindung in Loxone“ zeigt ein Bild der Bausteine aus dem gemeinsamen Musterprojekt und
verlinkt die Projektdatei; die Baustein-Liste ist die dort in Loxone Config gebaute.

* Unter der Baustein-Liste (Schritt 6) steht das Bild der Seite „Kodi-NG“ aus dem
  [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt); das Bild liegt im Plugin,
  nachgeladen wird nichts. Config kürzt lange Bausteinnamen, die vollen Namen stehen in der Tabelle.
* **Baustein-Liste neu (13 feste Zeilen):** eine Zeile = ein Baustein, nur die Hauptvariante, so wie
  im Musterprojekt gebaut und verbunden. Bisher stand je Eingang der Vorlage „Kodi Zustand“ und je
  Befehl der Vorlage „Kodi steuern (LoxBerry-Plugin)“ eine Zeile da (ab Werk rund 40). Jetzt nur die
  Eingänge `kodi_dienst`, `kodi_herzschlag`, `kodi_status_ok` und als Beispiel der Befehl
  `Player.PlayPause Toggle` an der Taste „Kodi Wiedergabe/Pause“. Die Ausfallerkennung läuft über eine
  Analogwertvalidierung „Kodi NG stumm“ auf den Herzschlag (Tmc 300 s, En an einer Konstante 1) statt
  über Formel und Schwellwertschalter aus dem Zeitstempel. Unter der Tabelle drei neue Hinweise: die
  übrigen Befehle hängen genauso an je einem Taster, was die Zustandszahl 0 bis 3 bedeutet, und dass
  die Analogwertvalidierung nur mit der Konstante 1 an En prüft.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.2.16

Baustein-Liste in der Schreibweise des Leitungswerkzeugs.

* **Baustein-Liste (Reiter Einbindung in Loxone, Schritt 6):** Die Benachrichtigung (#12) nennt ihre
  Quelle jetzt als `Ausgang der einzigen Quelle (#11)` statt „Eingang = #11 (einzige Quelle)“.
  Gleiche Bausteine, gleiche Verbindungen.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.2.15

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Die Statuskacheln über den Reitern (Kodi-Dienst, Autostart, Sender, MPEG2/VC1) bleiben, wie sie sind.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Version 1.2.14

Baustein-Liste zum Nachbauen (Nachzug B: X-8, Hausregel A4).
Gemessen mit der gerenderten Oberfläche unter PHP 7.4 und 8.5 gegen die mitgelieferten Vorlagen; nicht am Gerät.

* **Baustein-Liste vollständig:** Schritt 6 im Reiter „Einbindung in Loxone“ nennt jetzt alles, was die beiden
  Vorlagen anlegen, in einer durchnummerierten Liste (# | Baustein (Typ) | Name (Vorschlag) | Parameter | Eingänge
  verbinden mit): den Eingang „Kodi Zustand“ mit jedem seiner Eingänge (Anzeigename, Min/Max), die Ausfallerkennung
  wie bisher und den Ausgang „Kodi steuern (LoxBerry-Plugin)“ mit allen 26 Befehlen samt Befehlstext und einem Taster
  als Bedienbeispiel. Titel, Adressen und Befehle stammen aus denselben Funktionen wie die Vorlagen.
* **Status-Baustein mit einer Quelle:** Der optionale Status-Baustein bekommt seine Lage jetzt über eine Formel
  (`I1+2*I2`) statt über zwei Eingänge; „gestört“ geht vor „läuft“.
* **In Loxone:** nichts zwingend zu tun. Wer den Status-Baustein nach der alten Liste mit zwei Eingängen gebaut hat,
  kann ihn über die Formel umstellen.

## Version 1.2.13

Verbesserungen aus dem Durchgang (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidungen 16 und 19). Gemessen an
Attrappen für Kodi und den Helfer unter PHP 7.4, 8.3 und 8.5; nicht am Gerät.

* **Abodatei wird mitgeliefert:** `mqtt_subscriptions.cfg` folgt dem Präfix; unter
  Gateway V1 ist nichts mehr von Hand einzutragen.
* Neuer Knopf **„Addon-Thema angleichen“** nach einem Präfixwechsel.
* Die Prüfzeile „Lebenszeichen“ nennt ein unzulässiges Präfix; neue Prüfzeile zur
  Abodatei.
* **Bei einer Beanstandung wird nichts gespeichert** – auch Lizenz und Autostart
  gehen dann nicht an den Helfer. Werte werden nicht mehr still umgeschrieben
  (`08080`, `::1`, `0300`). Die eingetippten Werte stehen markiert wieder im
  Formular, ohne Passwort und Lizenz.
* „Einstellungen sichern“ warnt auch bei Addon-Feldern des Plugins (`_warnung`).
* Neu `preinstall.sh`: legt Einstellungen einer früheren Installation vor dem
  ersten Seitenaufruf beiseite.

## Version 1.2.12 – was gespeichert heißt, steht auch da

Durchsicht vom 29.09.2026 mit vier Prüfern (Code, Oberfläche, Installer, MQTT).
Jeder Punkt ist gemessen und hat eine Gegenprobe, die an 1.2.11 rot und an
1.2.12 grün ist (WSL, Attrappen für Broker, Kodi, sudo und systemctl; am
Gerät nicht gemessen).

### Einstellungen und Sicherung

* **Volle Speicherkarte:** Konfiguration und Zweitschrift wurden auf die
  geschriebene Länge gekürzt, und das Kennwort war weg. Jetzt ist erst
  geschrieben, was ganz geschrieben und zurückgelesen ist; die Zweitschrift
  entsteht erst danach.
* **Kennwörter werden nicht mehr verändert:** Aus `" geheim "` wurde still
  `geheim`, und ein Tabulator verschwand. Jetzt bleibt das Kennwort, wie es
  ist, und Steuerzeichen werden beanstandet. Ein Thema mit `/` am Rand wird
  abgewiesen, statt still gekürzt zu werden.
* **Die eigene Sicherung lässt sich zurückspielen:** Ein gespeicherter Wert,
  den das Zurückspielen abweisen würde, kommt als Hinweiszeile in die
  Sicherung, nicht als Wert, und der Reiter Einstellungen nennt ihn.
  Doppelte Schlüssel werden beanstandet.
* **Addon-Einstellungen beim Zurückspielen:** Adresse, Thema und UDP-Eingang
  kommen aus dem Zielgerät, nicht aus der Datei. Bisher schrieb eine
  Sicherung von einem anderen LoxBerry dessen Adresse ins Addon.

### Oberfläche

* Nach jedem Absenden wird umgeleitet; F5 wiederholt nichts mehr.
* „Addon-Einstellungen setzen“ meldet „wieder gestartet“ nur noch, wenn Kodi
  nachgemessen läuft.
* PHP 8.5 meldet keine Verfallswarnung mehr.

### MQTT

* `event` geht nicht mehr zurückbehalten hinaus (Addon 3.2.1). Ein Ereignis
  ist kein Zustand: Bisher kam etwa `movie_started` nach jedem Neustart von
  Broker oder Gateway erneut als frisch am Miniserver an. Den alten Wert räumt
  der Sender ab, bis der Broker bestätigt, dass nichts mehr dasteht.
* Wird der Statussender ausgeschaltet oder das Thema gewechselt, werden die
  Themen des Plugins unter dem bisherigen Präfix geleert und nachgelesen.
  Die Meldung nennt beide Präfixe. Das Thema im Addon und das Abo im Gateway
  folgen nicht von selbst.
* Ist die JSON-RPC-Abfrage aus, bleiben `wiedergabe` und `titel` nicht mehr
  für immer mit dem letzten Stand stehen.
* Scheitert die Titelabfrage, geht `titel` als Strich hinaus, ohne den
  zurückbehaltenen Titel zu überschreiben.
* Ein ungültiges Themenpräfix sendet nichts mehr und wird gemeldet.

### Installation und Helfer

* Eine Neuinstallation spielt keine Einstellungen einer früheren Installation
  mehr ein. Sie werden als `.alt` beiseitegelegt und einmal genannt; die
  Deinstallation räumt sie ab. Ob ein Update läuft, entscheidet eine Marke,
  die `preupgrade.sh` anlegt.
* Ein Update schaltet den Autostart nicht mehr ein, wenn er aus war. Lief
  Kodi vorher, wird es wieder gestartet und nachgemessen.
* Die Deinstallation stellt eine eigene `advancedsettings.xml` des Anwenders
  zurück. Eine geänderte Datei bleibt stehen, dazu kommt eine Warnung. Das
  MQTT des Addons wird abgeschaltet.
* Eine unlesbare Konfiguration wird beim Update als solche gemeldet, nicht
  als „keine Einstellungen“.
* Der Helfer folgt keinem Verweis mehr, liest keine FIFO und keine Datei über
  1 MB. Er wartet nie länger als 15 s.
* Die Rechtedatei sagt ehrlich, was sie erlaubt; die Prüfung leisten Helfer
  und Oberfläche.

## Version 1.2.11 – „nicht zu fragen“ heißt nicht „leer“

Die Rückfrage beim Broker, ob früher zurückbehaltene Werte (`status/ok`,
`erreichbar`, `herzschlag`, `zeitstempel` …) noch dastehen, liest jetzt die Antwort
auf das Abonnement (SUBACK). Lehnt der Broker das Lesen ab (Rückgabe 0x80, etwa
durch eine Zugriffsregel) oder antwortet er nicht zu jedem Thema, gilt er als
„nicht zu fragen“: kein Merker „vom Broker bestätigt“, der Sender räumt die
Altwerte weiter unmittelbar vor dem gültigen Wert ab und schreibt das einmal je
Stunde ins Protokoll, und die Deinstallation leert, statt „nichts zu leeren“ zu
melden. Bis 1.2.10 galt eine Ablehnung als „nichts belegt“ (gemessen in WSL,
`Pruefung-KODI-NG-1.2.11`, Fälle S3, S4, S7, S9, S11).

## Version 1.2.10 – was der Sender über sich selbst sagt, bleibt nicht stehen; ein Archiv bleibt bei sich

### Zurückbehaltene Themen (MQTT)

* `status/ok` und `erreichbar` gehen nicht mehr zurückbehalten (retained)
  hinaus. Beide stellt der Statussender über sich selbst fest: ob sein Helfer
  geantwortet hat und ob sein eigener JSON-RPC-Aufruf bei Kodi ankam. Blieb
  der Sender stehen, stand bis 1.2.9 die letzte `1` für immer im Broker, und
  nach einem Neustart von Broker oder Gateway las Loxone „in Ordnung" bzw.
  „Kodi antwortet" von einem Sender, der nicht mehr lief. `dienst`,
  `autostart`, `wiedergabe` und `titel` bleiben zurückbehalten: sie
  beschreiben Kodi.
* Ist Kodi nicht zu erreichen oder die Wiedergabe nicht festzustellen, gehen
  `wiedergabe` und `titel` als Strich `-` hinaus, aber nicht mehr
  zurückbehalten: der Strich ist eine Aussage des Senders über seinen
  Abruf. Bis 1.2.9 überschrieb er im Broker den letzten Stand, den Kodi
  wirklich gemeldet hatte; jetzt bleibt dieser stehen.
* Das Test-Ereignis im Reiter Test sendet nie zurückbehalten. Bis 1.2.9
  blieben `dienst` und `autostart` eines Knopfdrucks auch bei
  ausgeschaltetem Statussender für immer im Broker.
* Die alten zurückbehaltenen Werte (`status/ok` und `erreichbar` aus 1.2.9
  und früher, `zeitstempel` und `herzschlag` aus 1.2.6) räumt der Sender ab,
  bis der **Broker** bestätigt, dass keiner mehr dasteht: in jedem Lauf fragt
  er ihn (eigenes Abonnement mit den Broker-Zugangsdaten aus der
  LoxBerry-Konfiguration), löscht genau die noch stehenden Themen mit einer
  leeren zurückbehaltenen Nachricht unmittelbar vor dem gültigen Wert und legt
  den Merker „erledigt" erst, wenn der Broker nichts mehr meldet. Bis 1.2.9
  geschah das nur für `zeitstempel` und `herzschlag`, genau einmal, und der
  Merker hing am bloßen Übergeben an den UDP-Eingang des Gateways – der
  verwirft unter Last Datagramme, und der Altwert blieb stehen (am Gerät
  belegt).
* Ist der Broker nicht zu fragen (keine Verbindung, Anmeldung abgewiesen),
  gibt es keinen Merker: dann wird in **jedem** Lauf unmittelbar vor dem
  gültigen Wert gelöscht, und das Protokoll sagt es einmal je Stunde. Ein
  Thema, das in diesem Lauf keinen Wert bekommt, wird nur gelöscht, wenn der
  Broker es als stehend gemeldet hat (etwa `erreichbar` bei ausgeschalteter
  JSON-RPC-Abfrage). Was dennoch stehen bleibt, lässt sich von Hand löschen,
  etwa mit `mosquitto_pub -r -n -t kodi/status/ok` (Anmeldedaten des Brokers
  aus dem LoxBerry, Präfix wie eingestellt).
* Die Deinstallation leert alle Themen des Plugins und des Kodi-Addons unter
  dem eingestellten Präfix (14 Themen): sie fragt den Broker, löscht, was dort
  steht, fragt nach und wiederholt höchstens dreimal. Ohne Antwort des Brokers
  sendet sie alle dreimal und sagt, dass nicht nachgelesen wurde. Das Addon
  bleibt mit `/home/kodi` in Kodi eingespielt; läuft Kodi später wieder,
  sendet es seine Themen neu.

### Ein ausgepacktes Archiv handelt nicht an der Anlage

* Liegt das Plugin als ausgepacktes Archiv auf einem LoxBerry – unter dessen
  Wurzel oder mit gesetztem `LBHOMEDIR`, wie es in `/etc/environment` steht –,
  nimmt es nicht mehr Konfiguration, Zustand und Helfer der Installation: der
  Statussender steigt mit einer Meldung aus, statt unter dem Präfix der Anlage
  zu senden, und die Oberfläche ruft den Helfer nicht (Kodi starten und
  anhalten weist sie mit einer Meldung ab). Maßgeblich ist die Anlage nur,
  wenn die Datei dort installiert liegt oder `LBHOMEDIR` und `LBPPLUGINDIR`
  beide gesetzt sind.
* Die LoxBerry-Wurzel gilt in Bibliothek und Deinstallation nur mit
  `config/system/general.json`, wie seit 1.2.8 in den Hakenskripten; ein
  gesetztes `LBHOMEDIR` ohne `config/plugins` und `data/plugins` wird
  übergangen.
* Bibliothek, Sprachdateien und Addon-Quelle werden nicht mehr oberhalb des
  eigenen Pakets gesucht (aus einem Archiv nahe der Laufwerkswurzel entstanden
  dort Pfade ab `/`), die Sprachdateien auch nicht mehr unter dem festen Namen
  `kodi_ng` (bei einer Zweitinstallation die eines anderen Plugins).

### Konfiguration

* Steht in `kodi.json` ein leeres Objekt in anderer Schreibweise als `{}` –
  etwa `{ }` oder `[]` –, springt jetzt die Zweitschrift ein. Bis 1.2.9 galt
  das als gelesene Konfiguration, und der nächste Seitenaufbau schrieb
  Vorgabewerte über `kodi.json` und über die Zweitschrift.

### Gemessen, und was nicht

In WSL Ubuntu nachgestellt, nicht am Gerät (`Pruefung-KODI-NG-1.2.10`,
51 Fälle: vorher 36 rot, nachher 0; jede Korrektur einzeln
zurückgebaut macht ihren Fall wieder rot). Gateway-Eingang und Broker sind
dabei eine Attrappe (UDP-Eingang mit Retain-Speicher wie im Gateway, kleiner
MQTT-3.1.1-Broker); gemessen sind das Datagramm am Eingang und das
Retain-Merkmal am Paket, das der Broker zurückgibt – nicht der Weg durch das
echte Gateway.

## Version 1.2.9 – nach einem Update keine Erstanleitung mehr

Bis 1.2.8 stand nach jedem Update „Naechster Schritt: Plugin-Oberflaeche
oeffnen … Dienst starten, Autostart und Statussender einschalten" im
Installationsprotokoll, obwohl die Einstellungen gleich danach zurückgestellt
wurden. Jetzt erscheint die Anleitung nur, wenn weder `kodi.json` noch die von
`preupgrade.sh` gesicherte Fassung Einstellungen trägt; `postupgrade.sh` endet
nach dem Zurückstellen mit „Update abgeschlossen, Einstellungen übernommen"
oder sagt, dass keine gespeicherten Einstellungen vorlagen.

## Version 1.2.8 – die Sicherung wird nicht mehr gelöscht, bevor die neue steht

Eine Fassung mit genau einem Thema: Sicherungen entstehen ab jetzt **neben**
ihrem Platz, werden geprüft und bekommen ihren Namen erst danach. Die alte
wird erst weggeworfen, wenn die neue nachweislich steht.

### Was falsch war, und wie es sich gezeigt hat

`preupgrade.sh` löschte die vorhandene Upgrade-Sicherung, **bevor** die neue
geschrieben war. Dazwischen lagen ein `cp -a` über den ganzen
Konfigurationsordner und ein `diff -r` darüber. Bricht der Lauf in diesem
Fenster ab — abgebrochener Installer, volle Karte, Stromausfall — und stößt
der Anwender dasselbe Update danach noch einmal an, gibt es **weder die alte
noch eine neue** Sicherung: der zweite Lauf löscht die Sicherung des ersten
und findet danach nichts mehr zu sichern, weil der Installer
`config/plugins/kodi_ng/` bereits abgeräumt hat.

Gemessen am 18.09.2026 in WSL/Ubuntu mit nachgestelltem `purge_installation`
(Prüfstand `Pruefung-KODI-NG-1.2.8/Pruefstaende/messe_kodi_d.sh`, 17 Fälle):
nach dem Abbruch lagen **11 gesicherte Dateien** da, nach dem zweiten
Update-Versuch **0** — die ganze Konfiguration weg, einschließlich der
Zugangsdaten zu Kodi. Mit der Bauart dieser Fassung: **0 von 11** verloren.

### Was sich geändert hat

* **`preupgrade.sh`** baut die Sicherung unter
  `data/plugins/kodi_ng.upgrade_sicherung.neu`, prüft Rückgabewert **und**
  Inhalt (`diff -r`), schiebt dann die alte nach `.alt`, benennt die neue an
  ihren Platz um und wirft erst danach die alte weg. Misslingt das
  Umbenennen, kommt die alte zurück. In keinem Augenblick gibt es keine
  Sicherung. Bricht das Sichern ab, bleibt eine vorhandene Sicherung
  unangetastet, und das Update bricht weiterhin mit Rückgabewert 2 ab — ein
  Update ohne Sicherung wäre schlimmer als gar keins.
* **Der Zweig „es gibt nichts zu sichern"** räumt die vorhandene Sicherung
  nicht mehr weg. Genau dieser Zweig trägt den gemessenen Fall: nach einem
  abgebrochenen Update ist der Konfigurationsordner weg, und die Sicherung
  des ersten Laufs ist die einzige Abschrift. Das Protokoll sagt jetzt, dass
  sie liegen bleibt und woher sie stammt.
* **`postroot.sh`** hat für beide Sicherungen — `config.txt.kodiplugin` und
  `advancedsettings.xml.kodiplugin` — eine gemeinsame Funktion bekommen:
  in eine Nebendatei kopieren, byteweise gegen das Original vergleichen,
  dann umbenennen. Vorher stand dort ein ungeprüftes `cp` und die Meldung
  „gesichert" unbedingt dahinter. Brach das Kopieren ab, stand am
  Sicherungspfad eine halbe Datei — und weil beide Stellen eine vorhandene
  Sicherung nie wieder anfassen, wäre sie für immer stehen geblieben,
  während die echte Datei unmittelbar danach überschrieben wurde. Scheitert
  die Sicherung jetzt, wird nichts überschrieben: `gpu_mem` bleibt ungesetzt
  bzw. Kodis Fernsteuerung unverändert, und das Protokoll sagt es.
* **`bin/ko_lib.php`** legt eine beschädigte Konfiguration ebenfalls über
  eine Nebendatei als `kodi.json.kaputt` beiseite, mit den Rechten 0600 —
  in ihr steht dasselbe Kodi-Passwort im Klartext wie in der Konfiguration.
  Vorher kappte ein `copy()` eine schon vorhandene `.kaputt`, bevor es
  schrieb; brach das Schreiben ab, war der ältere Beleg weg und der neue
  nicht da.
* **`postupgrade.sh` und `uninstall/uninstall`** räumen die beiden neuen
  Namen `.neu` und `.alt` mit weg. `uninstall` überschreibt sie vorher, wie
  es die Sicherung selbst schon überschrieb — sie tragen dieselben
  Zugangsdaten.

Am Gerät ist diese Fassung **nicht** gemessen; alles in WSL/Ubuntu mit
nachgestelltem `purge_installation`, PHP 8.3.6. Der Abbruch ist mit
`ulimit -f 0` hergestellt, nicht mit einer wirklich vollen Karte.

## Version 1.2.7 – am Gerät gemessen, und was dabei herauskam

Diese Fassung beruht auf einer Messung am LoxBerry des Hauses (17.09.2026,
LoxBerry 4.0.0.15 auf DietPi, Raspberry Pi 4, Kodi 21.3 aus dem Paket, 1.2.6
installiert und byteweise gleich mit dem Tag) und auf einer Durchsicht aller
Dateien gegen die Hausregeln. Was gemessen und was nur gelesen ist, steht bei
jedem Punkt.

### Am Gerät gemessen

* **Kodi kann auf diesem LoxBerry gar nicht starten.** Es gibt kein
  `/dev/dri`; Kodi bricht mit `no drm devices found` / `unable to init
  windowing system` ab (Rückgabewert 255). Auf einem Raspberry Pi fehlt dann
  `dtoverlay=vc4-kms-v3d` in der `config.txt`. Das Plugin trägt die Zeile
  **nicht** selbst ein — sie ändert die Bootkonfiguration des ganzen Geräts —,
  sagt es aber jetzt oben auf der Seite und im Reiter Test (neue Zeile *Kann
  Kodi ein Bild erzeugen?*).
* **Die Oberfläche sagte eine Woche lang „gestoppt".** Der Dienst startete
  `kodi-standalone`; dieses Skript beendet sich nach drei Abstürzen binnen
  einer Minute selbst mit Rückgabewert **0**. systemd sah „erfolgreich
  beendet", `Restart=on-failure` griff nie. Die Unit startet jetzt
  `/usr/bin/kodi --standalone` unmittelbar; ein Absturz kommt als Absturz an,
  und Kachel und Reiter Test sagen *abgestürzt (Rückgabewert …)*.
* **`StartLimitIntervalSec` wirkte nie.** Es stand unter `[Service]`; systemd
  schrieb dazu stündlich „Unknown key … ignoring" ins Journal und rechnete
  mit 10 s. Steht jetzt unter `[Unit]` (600 s, fünf Versuche), `systemd-analyze
  verify` meldet nichts mehr.
* **Das Setzen der Addon-Felder meldete am Gerät immer einen Fehler.** Der
  Helfer schrieb unter `sudo` seine HTTP-Kopfzeilen (`Status: 200 OK`) vor das
  JSON; zwei Stellen der Oberfläche gaben die Antwort ungeschnitten an
  `json_decode`. Beide Seiten sind berichtigt.
* **Port 8080 gehört auf diesem LoxBerry einem anderen Plugin** (FOSHKplugin).
  Kodis Webserver bekäme ihn nicht. Der JSON-RPC-Abruf sagt jetzt, *wer*
  geantwortet hat, statt nur „HTTP 501".
* **Der Sendeweg ist belegt, aber mit Verzug.** Eine einmalige Sendeprobe
  (Auftrag des Hausherrn) kam im Broker an — nach mehreren Minuten, weil der
  UDP-Eingang des Gateways zwei Megabyte hinterherhing. Der Rückgabewert des
  Plugins hatte da längst „4 Werte gesendet" gemeldet. Die Reste der Probe
  sind aus dem Broker entfernt.
* **Gateway V2** wurde nicht eingeschaltet, sondern am Quelltext des Geräts
  gelesen (`sbin/mqtt_gateway.py`): es lauscht ebenfalls immer auf
  `Mqtt.Udpinport` und versteht `publish` und `retain`. Der Sendeweg ist unter
  beiden Fassungen derselbe.
* **dpkg** meldet `install ok installed|3:21.3+dfsg-1+rpt3`.

### Statussender und MQTT

* **Das Lebenszeichen ist nie mehr retained** (Hausstandard seit 03.09.2026).
  `zeitstempel` und `herzschlag` gingen bis 1.2.6 zurückbehalten hinaus und
  zeigten nach dem Tod des Senders für immer „lebt". Beim ersten Lauf nach dem
  Update löscht der Sender die zurückbehaltenen Altwerte einmal.
* **Neu: `status/ok`** — 1, wenn der Lauf den Kodi-Dienst wirklich befragen
  konnte, sonst 0; retained. Die Namen `zeitstempel` und `herzschlag` bleiben.
* **Lebenszeichen jede Minute, Zustände im Takt.** Bis 1.2.6 ging alles nur im
  Takt hinaus.
* **Ein Lauf gilt erst als gelungen, wenn der Helfer geantwortet hat und jede
  Zeile übergeben wurde.** Bis 1.2.6 genügte ein einziger Wert — bei totem
  Helfer zeigte der Reiter Test einen grünen Haken mit steigendem Herzschlag.
* **Der Takt hängt am Versuch, nicht am Erfolg.** Scheiterte das Senden, lief
  der volle Lauf bis 1.2.6 jede Minute und schrieb das Protokoll voll. Dieselbe
  Störung steht jetzt höchstens einmal je Stunde darin.
* **Der Trockenlauf geht denselben Weg bis vor den Socket** und zeigt, ob der
  echte Lauf am UDP-Eingang scheitern würde.
* **Fehlerausgabe des Cron-Laufs ins Plugin-Protokoll.** Bis 1.2.6 hieß es, sie
  lande im Systemlogger; ohne Mailserver warf cron sie weg. Ohne `kodi.json`
  startet der Cron keinen PHP-Prozess mehr.
* **Vorlage der Messwerte:** `erreichbar` nur noch mit eingeschalteter
  JSON-RPC-Abfrage (sonst stand dort dauerhaft 0); der Kommentar sagt je nach
  Gateway-Fassung, was zu tun ist; die Anzeigenamen tragen den Vorsatz
  `Kodi: `. Wer `kodi_status_ok` in Loxone haben will, liest die Vorlage neu
  ein — Loxone Config legt dabei alle Eingänge noch einmal an.

### Oberfläche

* **Reiter MQTT** führt jetzt alle MQTT-Belange: Thema, Statussender und Takt
  (bis 1.2.6 im Reiter Einstellungen), Zustand des Gateways, das Abo zum
  Kopieren und die Themen-Tabelle mit Spalte *retained*.
* **Reiter Einbindung in Loxone** in sieben Schritten, mit Ausfallerkennung,
  kompletter Baustein-Liste und Gegenprobe.
* **Reiter Einstellungen** trägt den Dienstzustand mit Starten (grün),
  Neustarten und Anhalten (orange). Das Kodi-Passwort steht nicht mehr im
  Quelltext der Seite; ein leeres Feld löscht es nicht, dafür gibt es einen
  Haken.
* **Reiter Test:** neue Zeilen *Ist der Kodi-Dienst bei systemd eingespielt?*,
  *Kann Kodi ein Bild erzeugen?* und *Geht das Lebenszeichen ohne Retain
  hinaus?*; die Selbstprüfung läuft nur noch, wenn der Reiter geöffnet ist; die
  schaltenden Knöpfe stehen unter *Schalten* mit dem Satz, dass sie sofort
  wirken.
* Legenden stehen oben im Reiter; „nicht feststellbar" ist grau, nicht rot; die
  Kommentare im CSS-Block stehen wieder wortgetreu wie in der Hausvorlage, die
  Ergänzungen des Plugins (Eingabefelder, `.sm-grau`) sind als solche
  gekennzeichnet.
* Das gespeicherte Passwort steht nicht mehr im Quelltext der Seite, auch nicht
  seine Länge; ein leeres Feld lässt es stehen, gelöscht wird über einen Haken.

### Richtigkeit und Sicherheit

* `kodi_host` hat eine Positivliste; `/`, `?`, `@` und Doppelpunkt schickten
  die Anfrage samt Anmeldung sonst an einen fremden Wirt. IPv6 ohne Klammern
  (`::1`) wird in die Klammerform gebracht statt abgewiesen.
* Der JSON-RPC-Abruf folgt keiner Umleitung und hat eine Zeitschranke auch für
  den Verbindungsaufbau.
* Die Antworten des Helfers auf *Autostart* und *Codec-Lizenz* werden gelesen;
  bis 1.2.6 stand „Gespeichert", auch wenn nichts geschrieben war.
* Speichern im Reiter Einstellungen schaltet den Autostart nur, wenn der Helfer
  ihn beim Seitenaufbau gemeldet hat — sonst stand das Kästchen leer, und wer
  nur den Port änderte, schaltete den Autostart ab.
* Die Sicherung schreibt den Autostart nur, wenn er gemessen ist — bis 1.2.6
  stand bei schweigendem Helfer `autostart 0`, und das Zurückspielen schaltete
  ihn auf dem Zielgerät **ab**.
* Die Adresse in der Vorlage der Steuerbefehle kommt aus derselben Funktion wie
  die Anzeige (bis 1.2.6 wurde aus `[fd00::1]` `tcp://[fd00:9090`).
* *Ist Kodi installiert?* wertet das dritte Wort des dpkg-Zustands aus (`hold
  ok installed` galt als nicht installiert) und liest die eingespielte Unit.

### Helfer und Installation

* Helfer: gemischte `settings.xml` wird richtig gelesen (vorher ging beim
  nächsten Schreiben `mqtt_topic` verloren); die Sperre „Kodi läuft" fällt
  geschlossen aus; jeder Pfadbestandteil unter `/home/kodi` wird auf Verweise
  geprüft; ein leerer Wert wird abgewiesen; keine Fehlersuch-Ausgaben mehr;
  vor *Starten* und *Neu starten* wird eine Startsperre von systemd gelöst.
* `postroot.sh` schreibt die `config.txt` atomar, findet seine Dateien ohne
  vom Arbeitsverzeichnis abzuhängen und meldet ein `<FAIL>` mit Rückgabewert 1.
  Liegt unter `/home/kodi` ein Verweis auf `advancedsettings.xml` oder im
  Addon-Ordner, folgt es ihm als root nicht, sondern meldet ihn; `chown` stellt
  Verweise selbst um, nie ihr Ziel. Der alte Sprachordner `English` des Addons
  wird entfernt.
* `uninstall` entfernt aus der `config.txt` nur die eigenen Zeilen, statt den
  Stand von vor der ersten Installation zurückzuspielen (der fremde Einträge
  vernichtete); Zweitschriften mit dem Kodi-Passwort werden vor dem Löschen
  überschrieben (`oflag=nofollow`); als LoxBerry-Wurzel gilt wie in den
  übrigen Hakenskripten nur ein Ordner mit `config/system/general.json`.
* `preupgrade.sh`/`postupgrade.sh`/`postinstall.sh` fallen geschlossen aus, wenn
  die LoxBerry-Wurzel nicht zu finden ist, statt „Erstinstallation" zu melden.
  `preupgrade.sh` vergleicht die Sicherung mit dem Original und bricht das
  Update ab (Rückgabewert 2), wenn sie nicht vollständig ist;
  `postupgrade.sh` löscht die Sicherung nur, wenn das Zurückstellen gelungen
  ist.

**`<esallinterfaces>` bleibt eingeschaltet.** Eine Durchsicht hatte ihn als
überflüssig gemeldet, weil kein Teil des Plugins Kodis EventServer (UDP 9777)
benutzt. Das war falsch: im Quelltext von Kodi 21 (`NetworkServices.cpp`,
`StartJSONRPCServer`) steuert derselbe Schalter, ob der JSON-RPC-Server auf
**TCP 9090** auch für andere Rechner lauscht — und genau dorthin schickt der
Miniserver die Steuerbefehle. Ohne ihn wäre die Steuerung aus Loxone
gebrochen. Der Preis: Kodis EventServer ist im Heimnetz ohne Anmeldung
erreichbar; in Kodi lässt sich beides nicht trennen.

### Callback-Addon 3.2.0

Kein Geister-Ereignis `unknown_started` mehr vor jedem Filmstart;
Sendefehler erscheinen gebremst als Warnung in Kodis Protokoll; ein leeres
Pflichtfeld verhält sich bei jedem Lesen gleich; beim Start werden die
zurückbehaltenen Titel und der Bildschirmschoner auf einen ehrlichen Wert
gesetzt; die Startlautstärke lässt sich mit 0 abschalten (Vorgabe bleibt 90);
Beschreibung vollständig; Sprachdateien gültig; der Ordner `English` (bis
Kodi 18) ist entfallen. Gemessen an einer Kodi-Attrappe, nicht an einem
laufenden Kodi.

### Nicht gemessen

* Der JSON-RPC-Weg, das Addon und das Anhalten des Dienstes
  (`KillMode=control-group`) an einem **laufenden** Kodi — am Gerät startete
  Kodi mangels Grafiktreiber nicht.
* Ob Kodi 21 für seinen Webserver ein Passwort verlangt. Antwortet es mit
  401, sagt der Reiter Test das.
* Gateway V2 im Betrieb (nur am Quelltext gelesen).

### Was Sie nach dem Update tun müssen

Nichts, damit das Plugin läuft. Der Statussender steht jetzt im Reiter
**MQTT**. Wer die Ausfallerkennung aus Schritt 5 und 6 nutzen will, braucht in
Loxone den Eingang `kodi_status_ok`. Und wer Kodi auf einem LoxBerry ohne
Grafiktreiber betreiben will, muss den Treiber zuerst selbst einschalten.

## Version 1.2.6 – die Steuerbefehle tragen endlich eine Beschriftung

Bis 1.2.5 lieferte die Vorlage der Steuerbefehle **26 Ausgänge ohne
Beschriftung**. Loxone Config nimmt den `Comment` einer Vorlage als
**Anzeigenamen** — stand dort nichts, zeigte Config den Titel, und der ist
hier der JSON-RPC-Methodenname: `Input.ContextMenu`, `Player.PlayPause Toggle`,
`Application.SetMute Unmute`. Wer den Ausgang später in der Bausteinsuche
suchte, suchte nach einer Kodi-Methode.

Jetzt steht dort deutscher Text aus der Sprachdatei, mit dem Vorsatz `Kodi: `
— die Bausteinsuche des Miniservers kennt den Geräteknoten nicht, und
„Info" oder „zurück" gibt es in jedem Haus mehrfach:

| Titel (unverändert) | Anzeigename ab 1.2.6 |
|---|---|
| `Input.Back` | Kodi: zurück |
| `Input.ContextMenu` | Kodi: Kontextmenü |
| `Player.PlayPause Toggle` | Kodi: Wiedergabe/Pause umschalten |
| `Application.SetMute Unmute` | Kodi: Stummschaltung aufheben |

**Die Titel sind ausdrücklich unverändert geblieben** — ein geänderter Titel
legt beim erneuten Import neue Ausgänge **neben** die alten. Wer die Vorlage
neu einliest, bekommt dieselben 26 Ausgänge, nur mit Namen. Gemessen: 26 von
26 Titeln und 26 von 26 Befehlen byteweise wie in 1.2.5, 0 Ausgänge ohne
Beschriftung (vorher 26), längster Anzeigename 36 Zeichen.

Zwei Kleinigkeiten in derselben Datei: im Kommentar der Eingangsvorlage stand
„noetig" statt „nötig", und beide Vorlagen sagen jetzt in ihrem Kopf, dass
Loxone Config beim Import neu anlegt und nichts überschreibt — zweimal
eingelesen ergibt doppelte Bausteine.

## Version 1.2.4 – der Stat-Zwischenspeicher

Die Protokollkappung (512 000 Byte) stand in `bin/ko_lib.php:511`. PHP merkt
sich aber die Antworten von `stat()`: innerhalb **eines** Prozesses sieht
`filesize()` die erste Größe und danach nie wieder eine neue —
`file_put_contents(…, FILE_APPEND)` macht den Eintrag nicht ungültig. Die
Kappung fällt dann still aus.

Gemessen am 29.08.2026, 20 000 Zeilen im selben Prozess:

| | ohne `clearstatcache` | mit |
|---|---|---|
| PHP 7.4.33 | 1 220 000 Byte, **nicht gekappt** | 220 332 Byte, gekappt |
| PHP 8.4.24 | 220 332 Byte, gekappt | 220 332 Byte, gekappt |

Die beiden PHP-Fassungen verhalten sich also verschieden — und LoxBerry 3.x
fährt 7.4. Wer nur unter 8.4 misst, sieht den Fehler nie. Folgen hatte das
hier nicht: die Aufrufer sind kurzlebig, und ein **frischer** Prozess kappt
richtig. Eine Funktion darf aber nicht davon abhängen, wer sie wie oft ruft.

Abhilfe: `clearstatcache(true, …)` **vor** dem Tor; der zweite Parameter
beschränkt das Leeren auf diese eine Datei. Dasselbe Muster tragen Robonect,
Saugroboter, SignalBot, Octopus, Sprachsteuerung und WärmepumpeCloud schon
länger — es ist am 29.08.2026 im ganzen Bestand nachgezogen worden.

## Version 1.2.3 – „Aber wie komme ich zu Kodi?"

Die Nachfrage auf die Antwort oben — und sie zeigt, dass die Antwort nur halb
war. „Stellen Sie das in Kodi ein" hilft niemandem, der nicht weiß, wo Kodi
überhaupt ist.

**Kodi läuft auf dem Bildschirm am LoxBerry.** Der Dienst startet
`kodi-standalone` auf der Konsole `/dev/tty7` mit `PAMName=login`; die Ausgabe
geht auf den HDMI-Ausgang. Kodis Oberfläche erscheint also auf dem
angeschlossenen Fernseher oder Monitor und wird mit einer USB-Tastatur, einer
Fernbedienung oder über HDMI-CEC mit der Fernbedienung des Fernsehers bedient.
Vom Handy geht *Kore* (Android) beziehungsweise *Kodi Remote* (iOS).
**Kodis Einstellungsmenü gibt es aber nur dort** — weder eine Handy-App noch
eine Weboberfläche im Browser kann es öffnen.

**Und das Wichtigste: für dieses Plugin muss dort nichts eingestellt werden.**
Das Plugin bringt `data/advancedsettings.xml` mit, und `postroot.sh` legt sie
unter `/home/kodi/.kodi/userdata/` ab — darin steht `<webserver>true</webserver>`,
`<esallinterfaces>true</esallinterfaces>` und `<zeroconf>true</zeroconf>`. Kodis
Fernsteuerung ist damit **von Anfang an eingeschaltet**. Das Callback-Addon
spielt das Plugin ebenfalls selbst ein, und dessen sieben Felder setzt der Knopf
*Addon-Einstellungen setzen* im Reiter *MQTT*. An Kodis Oberfläche geht man nur
für die eigenen **Medienquellen**.

Das stand nirgends — und ob es noch gilt, fragte auch niemand nach. Deshalb:

* **Neue Prüfzeile *Steht Kodis eigene Fernsteuerung an?*** — vor der
  Dienstzeile. Sie liest `advancedsettings.xml` über den Helfer (die Datei
  gehört `kodi` und liegt in einem Verzeichnis mit `chmod 750`, der Webbenutzer
  kommt nicht heran) und unterscheidet vier Lagen: eingeschaltet mit genanntem
  Port, ausgeschaltet, Datei gar nicht vorhanden, Helfer schweigt. Der neue
  Helferbefehl `advread` liest **nur**; geschrieben wird die Datei
  ausschließlich beim Einspielen.
* **Zwei Hilfeabschnitte** (`K04d`, `K04e`): wie man an Kodi herankommt, und
  was man dort für dieses Plugin einstellen muss — nämlich nichts.

**Mitgegangen, eine kleine Berichtigung in `postroot.sh`:** das `cp` überschrieb
eine vorhandene `advancedsettings.xml` **ohne Sicherungskopie**. Dort können
Einstellungen des Anwenders stehen, die dieses Plugin nichts angehen
(Netzwerkabstimmung, Datenbank, Zwischenspeicher) — die waren nach jedem
Einspielen weg, ohne dass es irgendwo stand. Bei der `config.txt` legt dasselbe
Skript seit je eine Sicherung an; hier fehlte sie. Jetzt heißt sie
`advancedsettings.xml.kodiplugin`.

**Sie wird nie überschrieben, und das ist der eigentliche Punkt.** `postroot.sh`
läuft bei *jedem* Einspielen, nicht nur beim ersten. Beim zweiten ist die
aktuelle Datei bereits die des Plugins — eine Sicherung ohne diese Bedingung
kopierte sie über die Sicherung des ersten Laufs, und die Anwenderdatei wäre
endgültig weg. Also genau der Verlust, den die Stelle verhindern soll, nur eine
Fassung später. Dazu die Gegenbedingung: eine Datei, die mit der mitgelieferten
übereinstimmt, wird gar nicht erst gesichert, sonst bliebe bei jeder
Neuinstallation eine Sicherung stehen, die nichts enthält als das, was das
Plugin selbst mitbringt. Nachgestellt mit dreimaligem Einspielen in beiden
Lagen.

Gemessen von `t_advread.pl` (die beiden Lesemuster am echten Quelltext des
Helfers, gegen die ausgelieferte Datei und fünf Abwandlungen) und
`ps/t_fernweg.py` (die Prüfzeile in sechs Lagen, darunter einmal der ganze Weg
vom PHP durch `sudo` in den echten Helfer und zurück).

Sonst ist 1.2.3 inhaltlich gleich 1.2.2.

## Version 1.2.2 – „Ist Kodi überhaupt installiert?"

**Das Plugin hat diese Frage nie gestellt.** Kodi kommt mit dem Plugin: beim
Einspielen liest LoxBerry die Datei `dpkg/apt` und holt das Paket `kodi` aus
der Standardquelle von Raspberry Pi OS. Geht das schief — kein Netz, Platte
voll, Paket gerade nicht verfügbar —, dann installiert sich das Plugin
**trotzdem erfolgreich**: die systemd-Unit wird angelegt und eingeschaltet, ihr
`ExecStart` zeigt ins Leere, `systemctl is-active` meldet *inactive*.

Und die Oberfläche sagte daraufhin: **„Kodi: gestoppt".**

Das ist eine Falschaussage, nicht bloß eine unvollständige. „Gestoppt" heißt
*es ist da und läuft gerade nicht*; hier ist gar nichts da. Der Anwender drückt
also Start, systemd bricht mit `203/EXEC` ab und gibt nach fünf Versuchen auf —
und der wahre Grund stand an keiner Stelle der Oberfläche.

Seit 1.2.2 wird gefragt, an drei Stellen:

* **Reiter *Test*, eine neue Zeile vor der Dienstzeile:** *Ist Kodi überhaupt
  installiert?* Sie unterscheidet vier Lagen — Paket und Programm da (Haken,
  mit genannter Paketfassung); Programm da, aber kein Paket `kodi` (Haken, von
  Hand gebaut oder aus fremder Quelle, die Fassung ist dann nicht zu nennen);
  Paket eingetragen, Programm fehlt (Kreuz, unvollständig installiert); nichts
  von beidem (Kreuz, mit dem Weg zurück).
* **Die Dienstzeile darunter sagt nicht mehr „gestoppt", wenn es nichts zu
  starten gibt**, sondern nennt den Grund und warnt vor dem Startknopf.
* **Die Kachel oben** kennt jetzt drei Zustände statt zwei: *läuft*,
  *gestoppt*, *nicht installiert*.

**Der Pfad zum Programm kommt aus der mitgelieferten `kodi_ng.service`**, nicht
aus dem Gedächtnis — er steht dort genau einmal. Ihn im PHP ein zweites Mal
hinzuschreiben wäre eine zweite Wahrheit, die beim nächsten Umbau der Unit
zurückbliebe. Ist die Unit nicht lesbar, sagt die Zeile **„nicht
feststellbar"** und rät nichts.

Dazu zwei Sätze in der Hilfe, die eine wiederkehrende Frage beantworten: Kodi
muss **nicht getrennt installiert** werden, und wenn doch etwas fehlt, sagt es
diese Prüfzeile.

**Ein Knopf „Kodi jetzt installieren" ist bewusst nicht dabei.** Ein `apt-get`
über die Weboberfläche läuft minutenlang, ohne Rückmeldung, mit Root-Rechten
und ohne Aussicht darauf, einen Abbruch mittendrin sauber aufzuräumen. Der Weg
über ein erneutes Einspielen des Plugins tut dasselbe, nur beaufsichtigt.

### Der erste Gerätebefund: das Plugin lehnte seine eigene Sicherung ab

Aus dem Betrieb, am Tag der ersten Installation:

```
Übersteht die Sicherung eine Rundreise?   NEIN
Unzulässiger Wert für addon_udp_port:  |  Unzulässiger Wert für addon_volume_on_start:
```

**Ein leeres Addon-Feld ist ein gültiger Zustand — und zwar genau der, den ein
frisch aufgesetztes Gerät hat.** Kodi legt ein nie angefasstes Feld als
`<setting id="udp_port" default="true"></setting>` ab; das Addon fällt dann auf
seine eigene Vorgabe zurück. Die *Schreibseite* des Plugins kennt das und
schreibt den leeren Wert ausdrücklich als `-`. Die *Leseseite* wies ihn ab.

Damit lehnte das Plugin genau die Sicherung ab, die es selbst erzeugt hatte —
auf jedem Gerät, auf dem die Addon-Einstellungen noch nie angefasst wurden.
Also auf jedem neuen.

Die Regel gilt jetzt an **beiden** Stellen, im PHP und im Helfer mit erhöhten
Rechten: **leer ist erlaubt und heißt „nicht gesetzt".** Die Bereichsprüfungen
(Port 1…65535, Lautstärke 0…100) gelten nur für nicht-leere Werte — ein leerer
Wert hat keinen Bereich. Dass das Addon damit umgeht, ist nachgelesen und nicht
vermutet: `SetVolume` steht in einem `try/except`, `send_raw_udp` fängt jede
Ausnahme, und UDP wie MQTT werden überhaupt nur gesendet, wenn die zugehörige
**Adresse** nicht leer ist.

Warum die Prüfstände das nicht gefunden haben: ohne Helfer liefert
`ko_addon_lesen()` `null`, und dann stehen gar keine `addon_`-Zeilen in der
Sicherung. Der Fall war nie aufgebaut. Seit dieser Fassung baut ihn
`ps/t_rundreise.py` auf — mit dem *echten* Lesecode des Helfers, angewandt auf
eine Nachbildung der Gerätedatei — und `t_addonwrite.pl` misst dieselbe Regel
noch einmal an der Prüfschleife des Helfers selbst, samt Gegenprobe, dass Port
0, Port 99999 und Lautstärke 101 weiterhin abgewiesen werden.

**Und die Prüfzeile, die den Befund gebracht hat, war schon da.** *Übersteht die
Sicherung eine Rundreise?* wurde in 1.2.0 gebaut, für genau diese Klasse — einen
Fehler, der sonst erst beim Zurückspielen auffällt, Monate später und auf einem
anderen Gerät. Sie hat ihn am ersten Tag gefunden.

### Zwei Fragen vom Gerät — und beide waren Lücken in der Auskunft

**„Warum steht der Dienst nach der Installation auf *gestoppt*?"** Weil
`postroot.sh` `systemctl enable` macht und **nicht** `start` — mit Absicht: die
Gruppenrechte für Ton, Bild und Eingabegeräte (`usermod -a -G`) und die
GPU-Einstellung in der `config.txt` greifen erst nach einem Neustart. Genau
deshalb trägt `plugin.cfg` `REBOOT=true`, und LoxBerry fragt nach der
Installation nach einem Neustart. Danach läuft Kodi von selbst.

Das war richtig gebaut — und **nirgends gesagt**. Die Kachel zeigte *gestoppt*,
der Autostart *ein*, und der Zusammenhang war nicht zu erraten. Die Dienstzeile
im Reiter *Test* nennt ihn jetzt, samt der Nebenwirkung: wer stattdessen sofort
startet, dem fehlen bis zum nächsten Neustart genau jene Rechte.

**„Warum gibt es keinen Knopf, der Kodis Weboberfläche aufruft?"** Den gab es —
im Reiter *Test* unter *Ansehen*, also zwei Reiter von der Adresse entfernt.
Jetzt steht er **auch dort, wo die Adresse eingetragen wird**, und beide Stellen
holen sie aus derselben Funktion.

Die Adresse ist dabei der eigentliche Punkt. In der Konfiguration steht
`127.0.0.1`, und das ist **richtig** — das Plugin läuft auf demselben Gerät wie
Kodi. Im Browser des Anwenders meint `127.0.0.1` aber dessen **eigenen**
Rechner; genau daran gab es ein `ERR_CONNECTION_REFUSED`. Der Knopf nimmt
deshalb den Wirtsnamen, unter dem der Anwender *diese Seite gerade sieht* — die
einzige Adresse, von der feststeht, dass sie zum LoxBerry führt. Zeigt
`kodi_host` auf ein anderes Gerät, gilt diese Angabe.

Beim Zusammenführen kamen drei Mängel des alten Verweises mit heraus, alle drei
gemessen von `ps/t_weblink.py`:

* er trug `target="_blank"` **ohne** `rel="noopener noreferrer"` — die geöffnete
  Seite kann sonst über `window.opener` auf die öffnende zugreifen;
* er wurde auch bei **unzulässigem Port** angeboten und zeigte dann auf
  `http://<wirt>:0` — ein Knopf ins Leere;
* die Regel „welcher Wirtsname ist für den Anwender sichtbar" stand **zweimal**
  im Quelltext. Jetzt sagt `ko_sicht_wirt()` sie einmal.

**Die leere Seite ist übrigens kein Fehler.** Kodi liefert seit Fassung 18 keine
Weboberfläche mehr mit; steht unter *Weboberfläche* „Keine", antwortet der
Webserver auf `/` mit einem leeren Rumpf — während `/jsonrpc` tadellos
antwortet. **Dieses Plugin braucht sie nicht:** es spricht ausschließlich
`/jsonrpc` an. Wer sie will, installiert sie in Kodi als Erweiterung (etwa
Chorus2). Auch das steht jetzt in der Hilfe unter dem Knopf.

### Was daneben an den Werkzeugen berichtigt wurde

* **`harte_pfade.py` hängt jetzt in `freigabe_pruefen.py`** (Prüfung 4d). Der
  Befund von 1.2.1 konnte nur deshalb ins ausgelieferte Paket geraten, weil die
  Regel in Prosa stand und kein Werkzeug danach suchte. Die Prüfung kennt zwei
  Stufen: **hart** wird sie bei Fundstellen in endungslosen Dateien — nur die
  sieht der Pluginprüfer wirklich —, und **genannt, aber nicht hart** bei
  Kommentaren und README-Beispielen. Sonst wäre die erste Folge eine
  Freigabewelle über fünfzehn veröffentlichte Linien gewesen, deren Fundstellen
  beim Einspielen nichts auslösen.
* **`sicherung_verdrahtung.py` fand den Sicherungszweig dieser Linie nicht.**
  Es verlangte den Knopfnamen mit Kürzel (`ko_sichern`) und die Wache als
  Variable; hier heißt der Knopf `sichern` und die Wache ist `ko_ist_post()`.
  Ergebnis: „0 Linien gemessen, 0 mit Befund" bei Rückgabewert 0 — das liest
  sich wie bestanden. Jetzt misst es **52 Linien**.
* **`php_bilanz.py` war über den ganzen Bestand rot.** Es meldete auf *jeder*
  Linie `_exists` als doppelt definiert (sein Muster griff in
  `function_exists(`) und jede JavaScript-Funktion als toten PHP-Code (die
  Definitionen wurden im Rohtext gesucht, die Aufrufe im entkernten). Dazu
  zählte eine mit `if (!function_exists(...))` **bewachte** Zweitdefinition —
  das Hausmuster für die getrennten Bäume — als Doppelung. Von 16 roten Linien
  bleibt **eine**, und die ist echt: Smartmeter classic definiert `sm_log`
  ungedeckt in zwei Dateien.
* **Die Perl-Attrappe `LoxBerry::System` log.** `begins_with` und `trim`
  fehlten ganz, `is_enabled` stand als leeres Unterprogramm da und lieferte
  damit **immer** *undef* — ein Prüfstand, der so misst, sieht jeden Schalter
  als ausgeschaltet und meldet trotzdem grün. Alle drei sind jetzt dem echten
  Vorbild nachgebaut und in beide Richtungen geeicht.

### Was an dieser Fassung nicht gemessen ist

Auf dem Entwicklungsrechner gibt es kein `dpkg`. Gemessen sind deshalb alle
Zustände, die am **Vorhandensein der ausführbaren Datei** hängen — beide
Antworten der Dienstzeile und alle drei Zustände der Kachel —, aber nicht der
Unterschied zwischen *„ja, Paket 20.5"* und *„ja, aber ohne Paket"*. Diese eine
Verzweigung steht erst am Gerät auf dem Prüfstand.

Sonst ist 1.2.2 inhaltlich gleich 1.2.1 — bis auf die eine Stelle im
Sicherungsweg, die der Gerätebefund oben aufgedeckt hat.

## Version 1.2.1 – Berichtigung

**Ein einziger Befund, und er kam aus dem Betrieb.** Beim Einspielen von 1.2.0
meldet der Pluginprüfer von LoxBerry:

```
WARNING Kodi NG: HARDCODED PATH'S: Das Plugin nutzt einen hardkodierten Pfad
zu <LoxBerry-Wurzel> … /uninstall/uninstall
```

In `uninstall/uninstall` stand ein fester Rückfall auf das übliche
Installationsverzeichnis. Er war in 1.2.0 **neu entstanden** — beim Beheben
eines anderen Befundes, und ausgerechnet in derselben Fassung, die an anderer
Stelle genau so einen Pfad *entfernt* hat. Die Regel dagegen steht seit dem
22.08.2026 in den Hausregeln, samt Vorlage.

Die Wurzel wird jetzt **gesucht statt gesetzt**, nach dem Hausmuster: vom
eigenen Ablageort aufwärts, bis ein Verzeichnis gefunden ist, das
`config/plugins` **und** `data/plugins` trägt — mit **harter Obergrenze von
acht Ebenen**. Die Grenze ist kein Beiwerk: der erste Versuch hatte keine, und
auf dem Entwicklungsrechner fand der Lauf daraufhin die Wurzel des Laufwerks,
weil dort beide Verzeichnisse zufällig existierten. Danach wäre `rm -rf` gegen
einen geratenen Baum gelaufen. Findet die Suche nichts, wird **nichts
gelöscht** und gesagt, was liegenbleibt.

Zwei kleinere Punkte derselben Klasse gingen mit:

* **Auch der Kommentar durfte den Pfad nicht nennen.** In `bin/ko_lib.php`
  stand er in einem Satz, der erklärte, warum er falsch wäre. Der Prüfer sucht
  die Zeichenkette und liest den Zusammenhang nicht — er hätte den Kommentar
  genauso beanstandet wie den Fehler.
* **`config/` steht jetzt in der `.gitignore`.** Läuft `index.php` ohne
  `LBHOMEDIR` — also aus dem entpackten Archiv, wie bei jedem Prüflauf —,
  fallen die Pfade auf `<paket>/config/` zurück, und dort entsteht das
  Formularmerkmal `ko_formkey`. Beim Packen wanderte es einmal mit: das Archiv
  hatte 47 statt 46 Dateien, und die überzählige war ein **Geheimnis**.
  Aufgefallen ist es nur, weil die Dateizahl mitgezählt wurde.

**Und die Lehre über allen dreien:** die Prüfkette war grün — zehn Prüfungen,
null Beanstandungen — während der Fehler im ausgelieferten Paket lag. Es gab
schlicht kein Werkzeug, das nach harten Pfaden sucht; die Regel stand in Prosa.
Seit dieser Fassung gibt es `Werkzeuge/harte_pfade.py`, geeicht in beide
Richtungen und über den ganzen Bestand gelaufen.

Sonst ist 1.2.1 inhaltlich gleich 1.2.0.

## Version 1.2.0 – was ist neu

Diese Fassung schließt drei Lücken, die alle dieselbe Eigenschaft hatten: sie
sahen im Betrieb nicht wie ein Defekt aus.

### Der Statussender – das Plugin meldet jetzt von sich aus

Bis 1.1.9 hatte dieses Plugin **keinen Cron, keinen Dienst und keinen
Endpunkt**. Die drei Themen `kodi/dienst`, `kodi/autostart` und
`kodi/zeitstempel` wurden an genau einer Stelle veröffentlicht: im Reiter
Test, wenn jemand auf *Test-Ereignis an MQTT senden* drückte. Die
mitgelieferte Loxone-Vorlage legte für eben diese Werte virtuelle Eingänge an –
die im Betrieb nie einen Wert bekamen. In Loxone sieht das aus wie „Kodi ist
aus“, nicht wie „hier sendet niemand“.

Seit 1.2.0 gibt es `bin/kodi_ng_status.php`, angestoßen aus
`cron/cron.01min`. Der Abstand zwischen zwei Sendungen steht in der
Konfiguration (`sender_takt`, Vorgabe 300 s) und nicht im Ordnernamen des
Cron – der Lauf entscheidet selbst, ob er etwas tut.

**Der Sender ist ab Werk ausgeschaltet.** Ein Update darf einer bestehenden
Anlage nicht ungefragt Themen in den Broker legen. Der Reiter Test und der
Reiter *Einbindung in Loxone* sagen deutlich, dass er aus ist – damit niemand
vergeblich auf Werte wartet.

### Die Themenliste stimmt jetzt mit dem überein, was gesendet wird

Die Tabelle im Reiter *Einbindung in Loxone* nannte `kodi/status` mit den
Werten *play, pause, stop* und `kodi/titel`. **Beides gab es nicht.** Das
Callback-Addon sendet `kodi/event`, `kodi/movie_title`, `kodi/music_title`,
`kodi/episode_title` und `kodi/screensaver` – von denen keines in der Tabelle
stand. Der Erläuterungssatz darunter („die letzten beiden liefert das
Kodi-Addon“) war damit ebenfalls falsch.

Jetzt kommt die Tabelle aus `ko_themen()`, und eine Zeile der Selbstprüfung
hält sie gegen den Sendecode beider Seiten. `kodi/wiedergabe` und
`kodi/titel` gibt es seit 1.2.0 wirklich – das Plugin liest sie über JSON-RPC
aus Kodi.

### Sichern und Zurückspielen über zwei Knöpfe

Im Reiter *Einstellungen* stehen zwei Knöpfe: einer lädt eine Textdatei
herunter, der andere nimmt sie entgegen. Zweck ist der **Umzug** auf einen
zweiten LoxBerry, nicht die Sicherung gegen Verlust – dafür gibt es die
Zweitschrift neben dem Konfigurationsordner.

Gesichert wird deshalb mehr als `kodi.json`. Das mühsam Eingerichtete liegt
bei diesem Plugin an vier Orten:

| Was | Wo es liegt | in `kodi.json`? |
|---|---|---|
| MQTT-Thema, Kodi-Adresse, Port, Zugangsdaten | `config/plugins/kodi_ng/kodi.json` | ja |
| Autostart | `systemctl is-enabled kodi_ng` | nein |
| Codec-Lizenzen MPEG2/VC1 | `/boot/firmware/config.txt` | nein |
| Addon: LoxBerry-IP, UDP-Port, Gateway-Port, Thema, Startlautstärke | Kodis Addon-Einstellungen | nein |

Die sieben Addon-Felder werden in Kodi selbst gesetzt, über die Fernbedienung –
vier davon gehören dem Plugin, drei dem Anwender; gesichert werden alle sieben.
Sie sind das, was beim Umzug wirklich weh tut; wer nur `kodi.json` sichert,
hat die Funktion halbiert.

**Die Datei trägt damit ein Geheimnis** – das Kodi-Passwort und die Adressen
der Anlage. Der Text am Knopf sagt das: wie ein Passwort behandeln, nicht in
ein Forum hängen, nicht an einen Fehlerbericht heften.

**Die Codec-Lizenzen sind gerätegebunden.** Sie gelten für genau eine
Seriennummer. Sie stehen deshalb *mit* dieser Seriennummer in der Sicherung
und werden nur zurückgespielt, wenn der Anwender es ausdrücklich anhakt **und**
die Seriennummer übereinstimmt. Weicht sie ab, ist das eine Beanstandung, kein
stilles Übergehen.

Die Verarbeitung folgt den sieben Punkten des Hausstandards: vollständig aus
der Vorgabenliste heraus, lesbarer Kopf mit Datum, eine halb gültige Datei
überschreibt nichts, alle Beanstandungen auf einmal, unbekannte Schlüssel sind
eine Beanstandung, 64 kB Obergrenze und `is_uploaded_file()` zuerst, Dienst
nachziehen und sagen, was mit ihm geschehen ist. Zusätzlich läuft jeder
zurückgespielte Wert durch **dieselbe** Prüfung wie das Formular – zwei
getrennte Prüfungen wären zwei Wahrheiten.

### Das MQTT-Gateway hat zwei Fassungen, und das Plugin liest jetzt welche

Der Satz *„Ohne diesen Eintrag kommt am Miniserver nichts an“* gilt für
Gateway **V1**. Unter **V2** schaltet der LoxBerry-Kern auf der
Abonnement-Seite die Knöpfe ab – dort ist gar nichts mehr einzutragen, und der
unbedingte Satz schickte jeden V2-Anwender zu einem Eingabefeld, das es nicht
gibt.

`ko_mqtt_gateway_info()` liest `Mqtt.Gatewayversion` aus `general.json` und
gibt Autostart, Fassung und UDP-Eingang aus **einem** Dateizugriff. Ist die
Fassung nicht lesbar, stehen beide Sätze da – einen von beiden zu behaupten
wäre für die Hälfte der Anlagen falsch.

**Und der ganze Schritt 3 hängt mit daran.** Der Satz „Im Gateway die
gewünschten Themen dem Miniserver zuweisen“ beschreibt die V1-Bedienung und
stand außerhalb jeder Verzweigung; er ist jetzt in `SCHRITT3_V1` und
`SCHRITT3_V2` geteilt. Dasselbe im Hilfetext, der als statisches HTML gar
nicht verzweigen kann: `K06` nennt jetzt beide Fälle und verweist für die
Entscheidung auf den Reiter, der die Fassung wirklich gelesen hat.

Eine eigene Prüfzeile im Reiter Test zählt nach, ob der V1-Satz außerhalb
seines Schlüssels noch irgendwo auftaucht. `Werkzeuge/gateway_fassung_reihe.py`
findet das **nicht**: es fragt nur, ob ein Plugin `Gatewayversion` überhaupt
liest – sobald es das tut, ist es dort grün, egal wie oft der Satz danach
noch unbedingt dasteht.

### Die Einstellungen des Kodi-Addons aus der Oberfläche

Vier Felder des Addons gehören dem Plugin: ob per MQTT gesendet wird, an
welche Adresse, an welchen Port und unter welchem Thema. Bis 1.1.9 wurden sie
in Kodi von Hand gesetzt und liefen unbemerkt auseinander – wer das Thema im
Plugin änderte, bekam eine Themen-Tabelle auf den neuen Namen, während das
Addon weiter unter dem alten sendete.

Der Reiter MQTT zeigt jetzt Ist und Soll nebeneinander und setzt sie auf
Knopfdruck. Zwei Dinge daran sind Absicht:

* **Es wird abgewiesen, solange Kodi läuft.** Kodi schreibt seine
  Einstellungsdatei beim Beenden aus dem Speicher zurück und machte die
  Änderung damit ungeschehen. Wer den Haken *Kodi dafür anhalten* setzt, hält
  das Plugin Kodi an, schreibt und startet es wieder.
* **Was das Plugin selbst nicht weiß, schreibt es nicht.** Ist die eigene
  IP-Adresse nicht zu ermitteln, wird gar nichts gesetzt und das gesagt. Eine
  geratene Adresse im Addon wäre schlimmer als keine: es sendete ins Leere,
  und die Oberfläche behauptete, es sei eingerichtet.

Der privilegierte Helfer hat dafür zwei neue Aktionen (`addonread`,
`addonwrite`). Sie brauchen ihn, weil `/home/kodi` seit 1.1.0 `chmod 750`
trägt und `kodi:kodi` gehört – der Webserver läuft als `loxberry` und kommt
dort nicht hinein. Die Positivliste für `key`/`value` wurde dabei **nicht**
gelockert; jedes Addon-Feld bekommt sein eigenes Muster. Eine gemeinsame,
weitere Liste hätte den Lizenzfeldern still das erlaubt, was nur die
Addon-Felder brauchen – und die Lizenzfelder schreiben in die
Bootkonfiguration.

### Formularmerkmal gegen fremde Absender

Bis 1.1.9 trug **keines der elf Formulare** ein Merkmal. `htmlauth/` schützt
gegen den unangemeldeten Aufruf, nicht dagegen, dass der Browser eines
*angemeldeten* Bedieners ein Formular abschickt, das auf einer fremden Seite
steht – die Anmeldung geht dabei automatisch mit. Erreichbar waren damit unter
anderem: den Kodi-Dienst anhalten, die Konfiguration überschreiben, das
Protokoll leeren, und über die Lizenzfelder ein Schreibvorgang in die
Bootkonfiguration über sudo.

Jetzt: ein abgeleitetes Merkmal aus `config/plugins/kodi_ng/ko_formkey`
(16 Zufallsbytes, `chmod 0600`, atomar angelegt), **ein** Wachposten vor allen
Handlern, der `$_POST` *und* `$_FILES` leert, und eine Prüfzeile, die
nachzählt, ob jedes Formular es mitschickt. Das Merkmal steht bewusst in einer
eigenen Datei neben der Konfiguration – in der Sicherungsdatei hätte es nichts
zu suchen.

### Selbstprüfung im Reiter Test

Der Reiter hatte sechs Knöpfe und keine einzige Prüfzeile. Jetzt sind es
sechzehn Zeilen: Helfer, Dienst, Autostart, Kodi über JSON-RPC, Cron-Eintrag,
Statussender samt Herzschlag, Konfigurationslage, Vollständigkeit (fehlende
*und* fremde Schlüssel), MQTT-Gateway, Addon-Abgleich, Themenliste, Aussagen
zur Gateway-Fassung, Reiter-Kongruenz, Formularmerkmal, Wohlgeformtheit beider
Vorlagen und die Rundreise der Sicherung.

Drei Eigenschaften sind dabei Absicht:

* Ein **grauer Punkt** heißt „konnte nicht gemessen werden“ und ist kein
  Haken. Über einen Sender, der gar nicht laufen soll, wird kein Herzschlag
  beurteilt.
* Jede Zeile, die die eigene Datei liest, **nennt die Zahl der angesehenen
  Stellen**. Eine Null ist dann kein „in Ordnung“, sondern der Hinweis, dass
  nichts gemessen wurde.
* Der Aufruf über das Netz ist **zwischengespeichert** (300 s). Alle Reiter
  werden bei jedem Seitenaufbau mitgerendert; ohne das liefe die Abfrage bei
  jedem Klick.

### Kleineres, das mitgegangen ist

* **`@socket_create()` ohne `php-sockets`.** Die Oberfläche benutzte die
  Socket-Erweiterung, `dpkg/apt` führte sie nicht. Ihr Fehlen ist kein
  abfangbarer Fehler, sondern ein fataler; das `@` hätte daran nichts
  geändert. Jetzt `stream_socket_client()` – das gehört zum PHP-Kern.
* **Die Zweitschrift überlebte die Deinstallation.** `uninstall/uninstall`
  räumte `data/plugins/<ordner>.upgrade_sicherung` ab, aber nicht
  `config/plugins/kodi_ng.backup.json`. Eine spätere *Neu*installation holte
  daraus stillschweigend die alte Konfiguration zurück. Jetzt weg – und das
  Skript zählt am Ende nach, was es stehengelassen hat.
* **`data/VO_Kodi_V1.xml` ist ersatzlos entfallen.** Sie war gegenüber dem
  Erzeuger in der Oberfläche veraltet – ohne `<Info>`-Zeile, ohne `HintText`,
  mit BOM und mit LF statt CRLF –, und die Oberfläche verwies ausdrücklich auf
  sie. Sie neu zu erzeugen und weiter mitzuliefern wäre wieder ein zweiter
  Stand desselben Inhalts gewesen: einer, der beim nächsten Eingriff still
  zurückbleibt, und einer, den niemand braucht – der Knopf im Reiter
  *Einbindung in Loxone* erzeugt dieselbe Datei mit **Ihrer** Kodi-Adresse
  statt des Platzhalters `loxberry`.
* **`bin/kodi-rpc.conf` entfernt.** `kodi-rpc` bevorzugt die Datei *neben dem
  Skript* vor `-c` und vor `$HOME/.config/` (gemessen an Zeile 118 ff. des
  Skripts). Die mitgelieferte trug fest `localhost:8080` ohne Zugangsdaten und
  hätte jede andere Einstellung still überstimmt. `kodi-rpc` selbst bleibt –
  es ist ein Werkzeug für die Befehlszeile, das dieses Plugin nicht aufruft.
* **Der Ordner-Rückfall hieß `kodi`** – der Name *vor* der Umbenennung – in
  `postinstall.sh`, `preupgrade.sh` und `postupgrade.sh`. Griff er, arbeiteten
  die Skripte in einem Verzeichnis, das es nicht mehr gibt. Jetzt `kodi_ng`,
  und der Rückfall im PHP ist zusätzlich bewacht: er wird nur genommen, wenn
  dort nichts liegt oder schon die eigene Konfigurationsdatei.
* **Der Titel im Callback-Addon.** `MyPlayer.title` wurde ausschließlich für
  Filme gesetzt. Bei Musik und Serien blieb der Titel des zuletzt gespielten
  Films stehen und ging unter `music_title` bzw. `episode_title` hinaus – in
  Loxone stand der Filmtitel von gestern am Radioprogramm. Jetzt je Art aus
  der passenden Quelle, und beim Stoppen wird der Titel geräumt.
* **`ini_set('display_errors', '1')`** in der Oberfläche zeigte im Fehlerfall
  Pfade und Quelltext. Jetzt `0`.
* **Der Hausstandard-Dialekt.** Die Oberfläche führte `sm-pane` statt
  `sm-seite`, `sm-small` statt `sm-hilfe` und ein eigenes `sm-alert`-System;
  `sm-kacheln`, `sm-breit`, `sm-an`/`sm-aus` und `sm-pre` fehlten ganz. Damit
  griffen die Proben des Hausstandards hier ins Leere. Jetzt der Stand aus
  `VORLAGE_hausstandard.css.html`.
* **Tote Dateien entfernt:** `templates/help/kodi_main.html`,
  `templates/lang/kodi_main_de.ini` und `kodi_main_en.ini` – die
  Hilfe-Zweitfassung aus 0.1.2, auf die seit 1.1.0 nichts mehr verweist.

### Was die zweite Sicht am neuen Code gefunden hat

Der Stand oben war fertig, die statische Prüfkette grün und sechs eigene
Prüfstände liefen sauber durch. Eine zeilenweise Gegenlesung *desselben*
neuen Codes hat trotzdem sechzehn Befunde gebracht — davon vier, die vor der
Veröffentlichung stehen bleiben mussten. Sie stehen hier, weil eine Fassung,
die ihre eigenen Fehler verschweigt, beim nächsten Mal dieselben macht.

**Der schwerste: eine beschädigte `kodi.json` wurde beim bloßen Aufruf der
Seite durch Vorgabewerte ersetzt — samt Zweitschrift.** `ko_json_lesen()`
bildet „nicht auswertbar" auf denselben Wert ab wie „leer", nämlich ein leeres
Feld. In `ko_cfg_vervollstaendigen()` galten damit *alle* Schlüssel als
fehlend, die Wache `is_file()` trug nicht (die Datei war ja da), und beide
Kopien wurden überschrieben. Gemessen mit einem einzigen GET: Adresse, Thema
und Kodi-Passwort in beiden Dateien fort, die `.kaputt`-Beweiskopie nie
angelegt — und die Selbstprüfung meldete **„Ist die Konfiguration heil? ja"**.
Der ganze `kaputt`-Zweig war aus der Oberfläche heraus unerreichbar. Jetzt
entscheidet die Lage, bevor irgendetwas geschrieben wird; nachgemessen in
beide Richtungen.

**Ein Symlink in Kodis Addon-Verzeichnis hätte `root` gegeben.** Der Name der
Zwischendatei beim Schreiben der Addon-Einstellungen ist vorhersagbar, und das
Verzeichnis gehört `kodi:kodi` — dort darf jedes Kodi-Addon schreiben. Ein
blankes `open('>')` als root wäre einem vorab angelegten Symlink gefolgt, hätte
die Zieldatei gekürzt, beschrieben und an `kodi:kodi` übereignet. Jetzt
`sysopen` mit `O_EXCL|O_NOFOLLOW` und `fchmod`/`fchown` über den Dateizeiger.

**Kodi 19 schreibt Einstellungen, die auf ihrem Vorgabewert stehen, als
`<setting id="x" default="true">wert</setting>`** — mit einem Attribut zwischen
`id` und `>`. Die Lesemuster verlangten dort unmittelbar `>`. Gemessen an einer
Datei mit sieben Feldern: gelesen wurden **drei**. Das allein wäre eine falsche
Anzeige; schlimmer ist die zweite Stufe, denn beim Schreiben übernimmt das
Plugin nur das Gelesene und schreibt die Datei neu — die vier übersehenen
Felder wären **still verloren** gegangen. Jetzt 7 von 7, in beide Richtungen
nachgemessen.

**Nach dem Speichern zeigte die Seite den Stand von vorher.** `ko_status()`
merkt sich seine Antwort; im Speichern-Zweig wurde danach der Autostart
geschaltet, ohne den Merker aufzufrischen. Gemessen: Haken setzen, Speichern —
Kachel „Autostart aus", Kästchen leer, Prüfzeile „nein", während der Helfer
sehr wohl geschaltet hatte. Der Anwender hakt erneut an und schaltet damit
wieder zurück.

Dazu zwölf kleinere: `CGI::header()` kann dem JSON einen Kopfblock voranstellen
(beidseitig aufgelöst — der Helfer gibt ihn nur noch unter einem Webserver aus,
und der Aufrufer schneidet ihn trotzdem ab); `action=service` und
`kodiautostart` meldeten „OK", ohne dass etwas gelaufen war; ein Feld statt
einer Zeichenkette in `kodi.json` riss unter PHP 8.4 die ganze Seite um; ein
`sicherung[]` beim Zurückspielen ebenso; fehlte `language_en.ini` bei
eingestelltem Englisch, standen 92 rohe Schlüssel da *ohne* die dafür gebaute
Warnung; das Plugin ließ MQTT-Themen zu, die der Helfer anschließend abwies;
das Addon räumte beim Stoppen das *falsche* Thema (`playing_type()` ist dort
schon `unknown`); ein geleertes Adressfeld ließ sich im Addon zur Laufzeit
nicht abschalten; `uninstall` meldete „alles entfernt", wenn es mangels
Argumenten gar nichts prüfen konnte; ein Wert, der genau `-` lautet, kam aus
der Sicherung leer zurück; `gpu_mem` und die Codec-Lizenzen landeten am
Dateiende und damit *innerhalb* eines bedingten Abschnitts der `config.txt`;
und in vier Texten stand „fünf Addon-Felder", gezählt sind es sieben.

Zwei Verdachtsmomente haben sich **nicht** bestätigt und stehen deshalb auch
hier: die Sperre des Statussenders wird in jedem Ausstiegspfad freigegeben, und
das `grep`-Muster im Cron-Eintrag trifft die Schreibweise von
`JSON_PRETTY_PRINT` — beides nachgemessen statt angenommen.

### Was Sie nach dem Update tun müssen

1. **Reiter Einstellungen:** den Statussender einschalten, wenn Sie ihn wollen.
   Er ist ab Werk aus.
2. **Reiter MQTT:** einmal auf *Addon-Einstellungen setzen* drücken (mit dem
   Haken *Kodi dafür anhalten*, falls Kodi läuft). Danach führen Plugin und
   Addon dasselbe Thema.
3. **Reiter Einbindung in Loxone:** beide Vorlagen neu erzeugen. Die Namen der
   virtuellen Eingänge haben sich geändert – `status` und `titel` gab es nie,
   dafür kommen `erreichbar`, `herzschlag` und `wiedergabe` dazu. Bestehende
   Eingänge auf `status` bleiben leer und können entfernt werden.
4. **Reiter Test:** die Selbstprüfung durchsehen.

### Was in dieser Fassung NICHT am Gerät erprobt ist

Bei der Entwicklung lief kein Kodi und kein LoxBerry – gearbeitet wurde gegen
die Attrappen der Prüfumgebung. Belegt heißt hier nicht erprobt, und das gehört
an genau diese Stelle:

* **Der JSON-RPC-Weg zu Kodi** (`rpc_ein`, ab Werk aus). Die Methodennamen
  stehen so in Kodis Dokumentation; ob dieses Kodi sie annimmt, konnte
  niemand messen. Was sich nicht ablesen lässt, meldet das Plugin als `-` und
  nicht als Erfolg.
* **Der Ablageort der Addon-Einstellungen**
  (`/home/kodi/.kodi/userdata/addon_data/service.callback.handler/settings.xml`).
  Das ist Kodis dokumentierte Ablage, hier aber an keinem laufenden Kodi
  nachgesehen. Findet das Plugin die Datei nicht, meldet es das und rechnet
  nicht mit Vorgaben weiter.
* **Dass MQTT-Gateway V2 die Themen von selbst erkennt.** Das steht in der
  Oberfläche eines fremden Plugins und passt zu den abgeschalteten Knöpfen im
  LoxBerry-Kern – es bleibt eine Sekundärquelle.

## Version 1.0.0 – was war neu (LoxBerry 4)

- **Installation repariert:** Das tote pipplware-Repository (Debian stretch)
  und der in bookworm entfernte `apt-key`-Aufruf brachen die Installation ab.
  Kodi kommt jetzt aus dem Standard-Repository von Raspberry Pi OS.
- **Callback-Addon auf Python 3 portiert** – das alte Addon war Python 2 und
  lief seit Kodi 19 „Matrix" (2021) auf keinem aktuellen Kodi mehr.
- **MQTT integriert:** Das Addon kann Ereignisse zusätzlich (oder statt UDP)
  an das LoxBerry MQTT Gateway senden – retained, Topics `kodi/<ereignis>`.
- **bookworm-Pfade:** `config.txt` wird unter `/boot/firmware/` gefunden;
  Codec-Lizenzabfragen sind auf Pi 4/5 tolerant („n/a", dort nicht mehr nötig);
  `gpu_mem` wird auf Pi 4/5 nicht mehr gesetzt.
- Upgrade-Fehler behoben (Addon wurde bei Updates nach `addons/addons/` kopiert),
  falsche AUTOUPDATE-URLs entfernt (zeigten auf ein fremdes Repository),
  SVG-Icon ergänzt (PNG als Fallback).

## Themen

Die verbindliche Liste steht im Reiter *MQTT*; sie entsteht aus
`ko_themen()`, und der Reiter Test hält sie gegen den Sendecode.

**Vom Plugin (Statussender, Cron):** jede Minute das Lebenszeichen
`zeitstempel`, `herzschlag` und `status/ok` (nie retained); im eingestellten
Takt `dienst`, `autostart` und mit JSON-RPC `wiedergabe`, `titel` (retained)
sowie `erreichbar` (seit 1.2.10 nie retained).

**Vom Kodi-Addon:** `event`, `movie_title`, `music_title`, `episode_title`,
`unknown_title`, `screensaver`

- **MQTT:** unter Gateway V1 abonniert das Gateway `<präfix>/#` selbst aus der
  Abodatei des Plugins (`config/plugins/kodi_ng/mqtt_subscriptions.cfg`, das
  Plugin führt sie beim Speichern und im Minutentakt nach); ein Eintrag von
  Hand ist nur nötig, solange sie fehlt. Unter Gateway V2 die Datenpunkte in
  den Subscriptions anhaken.
- **UDP:** virtueller UDP-Eingang am Miniserver (Standard-Port 7000). Das
  Format der Addon-Ereignisse ist unverändert – in bestehenden Anlagen hängen
  Befehlserkennungen daran.

## Hinweise

- **Kodi braucht einen Grafiktreiber.** Ohne `/dev/dri` startet Kodi nicht
  (gemessen 17.09.2026 an einem LoxBerry auf DietPi). Auf dem Raspberry Pi
  gehört dann `dtoverlay=vc4-kms-v3d` in die `config.txt`; das Plugin trägt
  es nicht selbst ein.
- Kodi-Weboberfläche und JSON-RPC-Abfrage: Port 8080. `advancedsettings.xml`
  schaltet den Webserver beim Einspielen ein. Ob Kodi 21 dort Benutzer und
  Passwort verlangt, ist nicht gemessen; der Reiter Test zeigt es. Belegt ein
  anderes Programm den Port (am LoxBerry des Hauses: FOSHKplugin), nennt der
  Reiter Test, wer geantwortet hat.
- Die Steuerung aus Loxone (`tcp://…:9090`) braucht Kodis Fernsteuerung von
  anderen Rechnern (`esallinterfaces`). Sie öffnet zugleich den EventServer
  (UDP 9777) ohne Anmeldung im Heimnetz.
- Nach der Installation ist ein Neustart erforderlich (Gruppenrechte).

Die Bausteine der drei Baustein-Listen aus dem Reiter *Einbindung in Loxone* stehen fertig verbunden auf
den Seiten „Kodi-NG“, „Kodi-NG Fernbedienung“ und „Kodi-NG Wiedergabe“ im [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt),
einer gemeinsamen Projektdatei mit allen Plugin-Seiten und Vorlagen.

Forum: https://www.loxforum.com/forum/projektforen/loxberry/plugins/150094-kodi-plugin-f%C3%BCr-loxberry

## Änderungen

Die Freigabenotiz zu jeder Fassung steht bei den Releases:
<https://github.com/timanders22/LoxBerry-Plugin-KODI-NG/releases>

Der folgende Abschnitt hieß bis 1.2.4 „Änderungen in 1.1.0“ — eine Fassungsnummer
in einer Überschrift wird mit jedem Release falscher. Der Inhalt bleibt, weil
er beschreibt, *warum* das Plugin so gebaut ist; er betrifft die Fassung 1.1.0.

### Bestätigt und behoben

- **`$ARGV1\_upgrade`** in `preupgrade.sh` und `postupgrade.sh` → `${ARGV1}_upgrade`.
  Zusätzlich liegt die Sicherung nicht mehr unter `/tmp` — das ist auf dem
  LoxBerry eine Ramdisk, und dieses Plugin setzt `REBOOT=true`: zwischen den
  beiden Schritten kann planmäßig ein Neustart liegen.
- **`cp` ohne Existenzprüfung.** Gab es noch keine Konfiguration, meldete das
  Installationsprotokoll „No such file or directory". Jetzt in `if [ -d … ]`
  gekapselt, in beide Richtungen.
- **`chown -R kodi /home/kodi`** → `chown -R kodi:kodi`, dazu `chmod 750` (darin
  liegen die Zugangsdaten der Medienquellen).
- **`ARCHITECTURE="raspberry"`** → ohne Anführungszeichen.
- **SysVinit → systemd.** Das 168-Zeilen-Skript unter `/etc/init.d/kodi` ist
  ersatzlos entfallen; an seiner Stelle steht eine `kodi.service`. Der Grund ist
  konkreter als „veraltet": der `systemd-sysv-generator` kennt die Abhängigkeiten
  nur aus den LSB-Kopfzeilen, und dort standen `$remote_fs` und `$syslog` —
  ausgerechnet Grafik und Ton, worauf Kodi wirklich wartet, fehlten. Die Unit
  wartet auf `sound.target` und `systemd-udev-settle` und startet nach einem
  Absturz neu (begrenzt auf fünf Versuche in zwei Minuten).
- **`VO_Kodi_V1.xml`, Zeile 26.** Genau wie beschrieben: `CmdOn="Application.SetMute"`
  mit dem JSON im ungenutzten `CmdOnHTTP`. Über `tcp://` schickt Loxone nur
  `CmdOn` — Kodi bekam einen Text, den es nicht auswerten kann, und der Befehl
  schlug lautlos fehl. Verschoben und nachgemessen: 26 Befehlsfelder, alle
  enthalten jetzt gültiges JSON-RPC 2.0, kein `CmdOn*HTTP` mehr gefüllt.
- **udev-Regeln.** Die `tty`-Zeilen sind entfernt — `KERNEL==tty[0-9]*, GROUP=tty,
  MODE=0660` in der einen und `MODE=0666` in der anderen Datei überschrieben die
  systemweiten Rechte aller Terminalschnittstellen, an denen auf einem LoxBerry
  auch RS485- und DMX-Adapter anderer Plugins hängen. Die Gruppenzuordnung in
  `postroot.sh` ist der vorgesehene Weg.

  *Nebenbefund:* beide Regeldateien wurden bis 1.0.0 **überhaupt nicht
  installiert** — weder `postroot.sh` noch `postinstall.sh` haben sie je nach
  `/etc/udev/rules.d/` kopiert. Sie lagen wirkungslos im Paket. Seit 1.1.0 werden
  sie eingespielt, und deshalb mussten sie erst richtig werden.

- **`eval { … or warn … }` in `elevatedhelper.pl`.** Der Befund stimmt genau:
  `warn` wirft keine Ausnahme, das `eval` konnte nie auslösen, die Schleife las
  aus einem ungültigen Dateizeiger weiter, `$@` blieb leer — und die Funktion
  meldete Erfolg. Die Oberfläche zeigte also an, die Codec-Lizenz sei eingetragen,
  obwohl die Datei unberührt blieb. Jetzt `die`, und die `config.txt` wird über
  eine Zwischendatei mit `rename()` ersetzt.

### Nicht bestätigt

- **Fehlende Root-Rechte („der Showstopper").** Trifft auf diese Fassung nicht
  zu. Die Oberfläche ist **PHP**, nicht Perl-CGI, und sie ruft `sudo
  bin/elevatedhelper.pl` auf; die passende Regel liegt seit jeher in
  `sudoers/sudoers`. `systemctl` und die `config.txt` werden also sehr wohl mit
  den nötigen Rechten angefasst — genau nach dem Muster, das der Prüfer
  empfiehlt. Der Befund beschreibt die Vorgängerfassung 0.1.2.
- **`python3-paho-mqtt` in `dpkg/apt`.** Das Callback-Addon benutzt keine
  MQTT-Bibliothek, sondern ein UDP-Paket an das LoxBerry-MQTT-Gateway
  (`send_raw_udp` in `default.py`) — es braucht nur `socket` aus der
  Standardbibliothek. Das Paket zu installieren nützte auch nichts: Addons laufen
  im eingebauten Python von Kodi, das die Debian-Systempakete nicht
  zwangsläufig sieht. In `dpkg/apt` steht jetzt eine Begründung, damit die Frage
  nicht wiederkehrt.

### Selbst gefunden

- **Der privilegierte Helfer prüfte seine Eingaben nicht.** `elevatedhelper.pl`
  läuft über sudo als root und schreibt in die Bootkonfiguration; die
  sudoers-Regel erlaubt beliebige Argumente. `$R::value` ging ungeprüft in die
  Ersetzung — ein Wert mit einem Zeilenumbruch hätte zusätzliche Zeilen in die
  `config.txt` geschrieben, etwa ein `dtoverlay`, das beim nächsten Start geladen
  wird. Die Oberfläche maskiert zwar, aber darauf darf sich der privilegierte
  Teil nicht verlassen: er ist die Grenze, an der die Rechte wechseln. Jetzt
  Positivliste für `key` und ein Muster für `value`.
- **Kein `uninstall`-Skript.** Nach dem Entfernen des Plugins blieben der Dienst,
  die udev-Regeln und die sudoers-Regel zurück — Kodi startete beim nächsten
  Systemstart weiter. Jetzt vorhanden; die gesicherte `config.txt` wird dabei
  zurückgelegt. Benutzer `kodi` und `/home/kodi` bleiben bewusst stehen (darin
  liegt die Mediathek), mit Hinweis, wie man sie von Hand entfernt.
- **Reiter ohne JavaScript.** Sie waren `<div>`-Elemente, `ko-active` setzte nur
  das JavaScript, und alle Bereiche stehen auf `display:none` — ohne JavaScript
  war die Seite leer. Jetzt echte Verweise mit serverseitigem `ko-active`.

### Abspaltung: das Plugin heißt jetzt Kodi NG

Ab 1.1.0 trägt diese Fortführung eine **eigene Kennung** und einen eigenen
Namen: `[PLUGIN] NAME` und `FOLDER` lauten `kodi_ng`, `TITLE` ist `Kodi NG`,
und im `[AUTHOR]`-Block steht eine Projektkennung statt des Originalautors.

**Warum.** Die Felder unter `[AUTHOR]` sind kein Urhebervermerk, sondern das,
woraus LoxBerry zusammen mit `[PLUGIN] NAME` die Kennzahl bildet, unter der es
Installation und Updates führt. Bis 1.0.0 stand dort der Autor der Fassung von
2018 mit seiner privaten Mailadresse, während `RELEASECFG` bereits hierher
zeigte. Fehlerberichte zu dieser Fassung wären bei ihm gelandet. Die
urheberrechtliche Nennung steht jetzt in `NOTICE` und im Kopf der Oberfläche.

**Die Systemdateien wandern mit.** Dieses Plugin legt Dateien außerhalb seines
eigenen Verzeichnisses an:

| bisher | ab 1.1.0 |
|---|---|
| `/etc/systemd/system/kodi.service` | `kodi_ng.service` |
| `/etc/udev/rules.d/99-kodi.rules` | `99-kodi_ng.rules` |
| `/etc/udev/rules.d/10-kodi-permissions.rules` | `10-kodi_ng-permissions.rules` |

Wären die Namen geblieben, hätte die Deinstallation dieser Fassung die Dateien
einer fremden Installation mitgenommen. `uninstall/uninstall` entfernt deshalb
nur noch die eigenen.

**Nicht umbenannt** wurden der Systembenutzer `kodi` und `/home/kodi`. Dort
liegen Medienbibliothek, Wiedergabestände und die Zugangsdaten der Quellen —
ein neuer Benutzer würde das alles zurücklassen. Die Unit läuft weiter als
`User=kodi`.

**An Loxone ändert sich nichts.** Loxone spricht über `tcp://loxberry:9090`
direkt mit Kodi, nicht mit dem Plugin. Der Ordnername kommt in keiner
Loxone-Adresse vor — die virtuellen Ausgänge bleiben unverändert.

**Kein Parallelbetrieb.** Es gibt nur ein Kodi auf dem Gerät, und es lauscht auf
Port 9090. `postroot.sh` legt eine vorhandene `kodi.service` deshalb beiseite
(als `kodi.service.vor-ng`, für systemd unsichtbar) — sie wird abgeschaltet,
aber nicht gelöscht, weil sie zu einer fremden Installation gehören könnte.

**Für eine bestehende Installation heißt das:** LoxBerry sieht ab 1.1.0 ein
anderes Plugin. Ein vorhandenes 1.0.0 bekommt dieses Update *nicht* angeboten —
einmal neu installieren, danach läuft das Auto-Update von selbst. Die
Einstellungen des Plugins (Autostart, Codec-Lizenzen, MQTT) sind einmal neu zu
setzen; Kodis eigene Bibliothek bleibt unberührt, weil `/home/kodi` bleibt.

### Herkunft und Lizenz

Grundlage ist [LoxBerry-Plugin-Kodi von **Christian Fenzl (christianTF)**](https://github.com/christianTF/LoxBerry-Plugin-Kodi),
Stand 0.1.2 von 2018, Apache-Lizenz 2.0. Die Liste der Änderungen steht in
`NOTICE` (Apache-Lizenz 2.0, Abschnitt 4 b). Das früher mitgelieferte Werkzeug
kodi-rpc (GPL v3) ist seit 1.2.22 entfallen; wer es braucht, holt es bei tadly/kodi-rpc.

### Aufgeräumt (Altbestand im Paket)

- `webfrontend/htmlauth/icon_128.png` — bytegleiche Zweitfassung von
  `icons/icon_128.png`, nirgends referenziert. Icons gehören nach `icons/`.
- `bin/kodi-rpc-master/` — eine vollständige, verschachtelte Kopie des
  Fremd-Repositories; die enthaltene `kodi-rpc` war bytegleich mit
  `bin/kodi-rpc`. Der Ordner ist ein Artefakt eines GitHub-ZIP-Downloads.
  Entfernt — die **Lizenz** des Fremdwerkzeugs ist als
  `bin/kodi-rpc.LICENSE.txt` neben dem Skript erhalten geblieben, sie muss
  mitgeliefert werden.
- `data/addons/service.callback.handler/__pycache__/default.cpython-310.pyc` —
  ein übersetzter Python-Zwischenstand, entstanden beim Ausprobieren mit
  Python 3.10 und versehentlich mitgepackt. Entfernt; eine `.gitignore`
  verhindert die Wiederkehr.
- `postinstall.sh` bestand aus 67 Zeilen auskommentiertem Vorlagentext, der
  aus dem Plugin *LoxBerry Backup* stammte — samt einer Meldung über dessen
  Zeitplansystem. Ersetzt durch das Wenige, was ohne Rootrechte zu tun ist.
- `preroot.sh` enthielt rund vierzig Zeilen aus der LoxBerry-Vorlage, die
  Pfadvariablen zuwiesen und wieder ausgaben, ohne sie zu benutzen.
- **Die Hilfeseite war nie angeschlossen.** `templates/help/kodi_main.html`
  und die zugehörigen Schlüssel lagen im Paket, aber `LBWeb::lbheader()`
  bekam als drittes Argument einen leeren Text — das Fragezeichen oben rechts
  hat die Seite nie angezeigt. Jetzt verbunden, samt deutscher Fassung.

**Kein `webfrontend/html/`:** das ist richtig so und keine Lücke. Dort liegt
bei LoxBerry der *unangemeldete* Bereich. Dieses Plugin hat keinen Endpunkt,
den der Miniserver ohne Anmeldung aufrufen müsste — Loxone spricht Kodi direkt
über `tcp://…:9090` an, nicht über den LoxBerry. Einen leeren Ordner anzulegen
brächte nichts; Git würde ihn ohnehin nicht mitführen.
