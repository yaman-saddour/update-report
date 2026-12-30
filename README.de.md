# Update Report

*[English version](README.md)*

Update Report meldet die Versionsnummern einer TYPO3-Website an eine zentrale Übersicht: von TYPO3 selbst, von PHP und von allen aktiven Extensions.
Installierst du die Extension auf jeder Website, die du betreust, kann dir die Übersicht zeigen, wo Updates fehlen. Du musst dich dafür nicht in jede einzeln einloggen.

**Für wen sie ist:** für Agenturen und Freelancer, die mehrere TYPO3-Websites betreuen.

**Für wen sie nicht ist:** für alle, die nur eine Website haben und keine Übersicht, die die Meldungen empfängt.
Die Extension selbst zeigt im Backend nichts an, prüft nicht, ob es Updates gibt, und installiert auch keine.

## So funktioniert es

1. Du installierst die Extension auf jeder TYPO3-Website und trägst zwei Dinge ein: die Adresse der Übersicht und einen Schlüssel für diese Website.
2. Eine tägliche Aufgabe auf der Website schickt die Versionsnummern an diese Adresse.
3. Die Übersicht nimmt sie entgegen und kann sie mit den aktuellen Versionen vergleichen.

Die Übersicht gehört nicht zu dieser Extension. Du kannst [eine eigene bauen](#eine-eigene-übersicht-bauen) oder eine nutzen, die jemand für dich betreibt.
Der Autor betreibt eine solche Übersicht für Agenturen. Die Registrierung ist nicht öffentlich, du kannst aber gern
[nachfragen](https://yaman-saddour.com/kontakt).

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

## Voraussetzungen

- TYPO3 11.5, 12.4, 13.4 oder 14
- PHP 7.4 oder neuer
- die Adresse einer Übersicht und ein Schlüssel für die Website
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

Trag Adresse und Schlüssel im Backend unter Settings > Extension Configuration > update_report ein.
Die Adresse muss mit `https://` beginnen, zum Beispiel `https://updates.example.com`.

Du kannst beides auch als Umgebungsvariablen setzen. Sie haben Vorrang, und der Schlüssel steht dann nicht in der Konfigurationsdatei:

```bash
UPDATE_REPORT_URL=https://updates.example.com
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
| The address must start with https:// | Nimm die verschlüsselte Adresse, sonst könnte der Schlüssel unterwegs mitgelesen werden |
| Certificate verification is disabled in TYPO3 | Setz `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify']` wieder auf `true` oder auf den Pfad einer Zertifikatsdatei |
| The key was rejected | Der Schlüssel ist falsch oder wurde ersetzt. Trag den aktuellen ein |
| The address could not be reached | Prüfe Adresse, DNS und Firewall |
| Unexpected answer with status … | Die Übersicht hatte ein Problem, oder die Adresse ist falsch. Frag bei dem nach, der sie betreibt |

## Eine eigene Übersicht bauen

Jede Webanwendung kann die Meldungen empfangen. Der Befehl schickt pro Lauf eine Anfrage und folgt keinen Weiterleitungen:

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
