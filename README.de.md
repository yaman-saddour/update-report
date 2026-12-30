# Update Report

*[English version](README.md)*

Update Report zeigt dir an einer Stelle, welche deiner TYPO3-Websites Updates brauchen.
Die Extension meldet die Versionsnummern einer Website an die [Update-Übersicht](https://monitoring.yaman-saddour.com) im Internet: von TYPO3 selbst, von PHP und von allen aktiven Extensions.
Dort siehst du alle deine Websites nebeneinander und musst dich nicht in jede einzeln einloggen.

- **Zum System:** [monitoring.yaman-saddour.com](https://monitoring.yaman-saddour.com)
- **Ausführliche Anleitung mit Bildern:** [yaman-saddour.com/typo3-monitoring](https://yaman-saddour.com/typo3-monitoring)

**Für wen sie ist:** für Agenturen und Freelancer, die mehrere TYPO3-Websites betreuen.

**Für wen sie nicht ist:** für alle, die Updates automatisch installieren oder im TYPO3-Backend anzeigen lassen wollen.
Beides macht die Extension nicht, sie sendet nur die Versionsnummern. Für eine einzelne Website lohnt sich der Aufwand selten.

**Wo du dich registrierst:** [monitoring.yaman-saddour.com/registrieren](https://monitoring.yaman-saddour.com/registrieren).
Dort meldest du dich als Agentur an, legst deine Websites an und bekommst für jede einen Schlüssel. Die Oberfläche ist auf Deutsch.

## So funktioniert es

1. **Registriere** deine Agentur auf [monitoring.yaman-saddour.com/registrieren](https://monitoring.yaman-saddour.com/registrieren) und bestätige deine E-Mail-Adresse.
   Zum Anmelden brauchst du außerdem eine Authenticator-App auf dem Handy.
2. **Leg dort eine Website an** („System hinzufügen“). Du bekommst einen Schlüssel, der nur einmal angezeigt wird.
3. **Installiere die Extension** auf dieser Website und trag die Adresse `https://monitoring.yaman-saddour.com` und den Schlüssel ein.
4. **Richte eine tägliche Aufgabe ein**, die die Versionsnummern sendet.

Die Übersicht vergleicht die Versionen jeden Tag mit den aktuellen. Sie zeigt, welche Updates fehlen und welche Versionen
keine Sicherheitsupdates mehr bekommen, und schickt dir bei bekannten Sicherheitslücken eine E-Mail.

## Was gesendet wird

- die TYPO3-Version
- die PHP-Version
- ob TYPO3 mit Composer installiert wurde
- zu jeder aktiven Extension: Extension-Key, Composer-Paketname, Version, ob sie zum TYPO3-Kern gehört
  und ob sie von packagist.org installiert wurde

Der Schlüssel wird mitgeschickt, damit die Übersicht weiß, zu welcher Website die Meldung gehört.

**Nicht gesendet werden:** Inhalte, Benutzer, E-Mail-Adressen, Domainnamen, Dateipfade und Einstellungen.
Wie bei jedem Aufruf im Internet sieht der empfangende Server die IP-Adresse deines Servers.

Gesendet wird nur, wenn die Aufgabe läuft, und nur an die Adresse, die du eingetragen hast. Ohne Adresse wird nichts gesendet.

### Wer die Daten bekommt

Die Update-Übersicht betreibt Yaman Saddour, der Autor dieser Extension. Die gemeldeten Versionen werden dort gespeichert.
Sehen können sie deine Agentur und der Betreiber, andere Agenturen nicht. Deine Websites und dein Konto kannst du dort jederzeit löschen.
Datenschutzerklärung: [yaman-saddour.com/datenschutz](https://yaman-saddour.com/datenschutz).

Möchtest du das nicht, kannst du die Meldungen stattdessen an [eine eigene Übersicht](#eine-eigene-übersicht-nutzen) schicken.

## Voraussetzungen

- TYPO3 11.5, 12.4, 13.4 oder 14
- PHP 7.4 oder neuer
- ein Konto in der [Update-Übersicht](https://monitoring.yaman-saddour.com/registrieren) und ein Schlüssel für die Website
- eine tägliche Aufgabe, entweder im TYPO3-Planer (Scheduler) oder als Cronjob

## Installation

Mit Composer:

```bash
composer require update-report/update-report
```

Ohne Composer installierst du `update_report` im Backend-Modul für Extensions aus dem TYPO3 Extension Repository.

<details>
<summary>Beim Hochladen der ZIP-Datei erscheint „Extension update_report is not available“</summary>

TYPO3 14.3.14 kann diese Meldung beim Hochladen der ZIP-Datei jeder Extension zeigen,
weil der Kern die neuen Dateien sucht, bevor sie entpackt sind. Dann hilft einer dieser Wege:

- Schalte unter Settings > Extension Configuration > extensionmanager die Option `automaticInstallation` aus, lade die ZIP-Datei noch einmal hoch und aktiviere die Extension in der Liste.
- Entpacke die ZIP-Datei nach `typo3conf/ext/update_report` und aktiviere die Extension in der Liste.

</details>

## Einrichtung

Öffne im Backend Settings > Extension Configuration > update_report und trag ein:

- **Adresse:** `https://monitoring.yaman-saddour.com`
- **Schlüssel:** den Schlüssel, den du beim Anlegen der Website in der Übersicht bekommen hast.
  Hast du ihn nicht mehr, erzeugst du dort einen neuen („Neuer Schlüssel“). Der alte gilt dann nicht mehr.

Du kannst beides auch als Umgebungsvariablen setzen. Sie haben Vorrang, und der Schlüssel steht dann nicht in der Konfigurationsdatei:

```bash
UPDATE_REPORT_URL=https://monitoring.yaman-saddour.com
UPDATE_REPORT_TOKEN=dein-schluessel
```

### Erst prüfen, dann senden

So siehst du genau, was gesendet würde, ohne etwas zu senden:

```bash
vendor/bin/typo3 updatereport:send --dry-run
```

So schickst du die erste Meldung:

```bash
vendor/bin/typo3 updatereport:send
```

Ohne Composer heißt der Befehl `typo3/sysext/core/bin/typo3` statt `vendor/bin/typo3`.

### Täglich senden

Die Extension startet nicht von selbst. Wähle einen von zwei Wegen:

- **Planer (Scheduler):** Leg eine Aufgabe vom Typ „Execute console commands“ an, wähle `updatereport:send` und lass sie täglich laufen.
  In TYPO3 14 steht der Befehl als eigener Aufgabentyp in der Liste.
- **Cronjob**, zum Beispiel jeden Tag um 05:30 Uhr:

  ```bash
  30 5 * * * /usr/bin/php /pfad/zum/projekt/vendor/bin/typo3 updatereport:send
  ```

Gemeldet wird die PHP-Version, mit der der Befehl läuft. Nimm dieselbe Version wie für die Website, sonst zeigt die Übersicht eine falsche an.

## Wenn etwas nicht klappt

Wurde die Meldung angenommen, endet der Befehl mit dem Exit-Code 0, sonst mit 1 und einer dieser Meldungen:

| Meldung | Was hilft |
| --- | --- |
| Address or key is missing | Trag beides ein, siehe [Einrichtung](#einrichtung) |
| The address must start with https:// | Trag die Adresse genau so ein: `https://monitoring.yaman-saddour.com` |
| Certificate verification is disabled in TYPO3 | Setz `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify']` wieder auf `true` oder auf den Pfad einer Zertifikatsdatei |
| The key was rejected | Der Schlüssel ist falsch oder wurde ersetzt. Trag den aktuellen ein |
| The address could not be reached | Prüfe Adresse, DNS und Firewall |
| Unexpected answer with status … | Prüfe die Adresse und versuch es später noch einmal. Bleibt es dabei, siehe [Hilfe](#hilfe-und-sicherheit) |

## Eine eigene Übersicht nutzen

Du musst die Update-Übersicht nicht verwenden. Jede Webanwendung kann die Meldungen empfangen, trag dann einfach ihre Adresse ein.
Sie muss mit `https://` beginnen. Der Befehl schickt pro Lauf eine Anfrage und folgt keinen Weiterleitungen:

```http
POST /api/v1/report HTTP/1.1
Host: updates.example.com
Authorization: Bearer dein-schluessel
Content-Type: application/json

{
    "typo3": "14.3.14",
    "php": "8.4.12",
    "composer": true,
    "packages": [
        {"key": "core", "name": "typo3/cms-core", "version": "14.3.14", "system": true, "public": true},
        {"key": "my_sitepackage", "name": "my/sitepackage", "version": "1.0.0", "system": false, "public": false}
    ]
}
```

- `system`: Das Paket gehört zum TYPO3-Kern.
- `public`: Das Paket wurde von packagist.org installiert.
- `name` und `public` sind `null`, wenn sie nicht bekannt sind.

Antworte mit Status 200, um die Meldung anzunehmen, und mit 401, wenn der Schlüssel falsch ist. Jeder andere Status gilt als Fehler.
Vergib für jede Website einen eigenen, zufälligen Schlüssel.

## Hilfe und Sicherheit

Fragen und Fehler: [GitHub Issues](https://github.com/yaman-saddour/update-report/issues). Veröffentliche dort nie deinen Schlüssel.

Melde Sicherheitsprobleme bitte direkt an den Autor und nicht öffentlich: [yaman-saddour.com/kontakt](https://yaman-saddour.com/kontakt).

## Lizenz

GPL-2.0-or-later, siehe [LICENSE](LICENSE).
