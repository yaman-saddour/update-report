# Update Report

*[Deutsche Fassung](https://github.com/yaman-saddour/update-report/blob/main/README.de.md)*

Update Report shows you in one place which of your TYPO3 websites need updates.
The extension sends the version numbers of a website to the [Update-Übersicht](https://monitoring.yaman-saddour.com), an online overview: TYPO3 itself, PHP and all active extensions.
There you see all your websites side by side, without logging in to each one.

- **To the system:** [monitoring.yaman-saddour.com](https://monitoring.yaman-saddour.com)
- **Detailed guide with pictures (in German):** [yaman-saddour.com/typo3-monitoring](https://yaman-saddour.com/typo3-monitoring)

**Who it is for:** agencies and freelancers who look after several TYPO3 websites.

**Who it is not for:** anyone who wants updates to be installed automatically or shown in the TYPO3 backend.
The extension does neither, it only sends the version numbers. For a single website it is rarely worth the effort.

**Where to register:** [monitoring.yaman-saddour.com/registrieren](https://monitoring.yaman-saddour.com/registrieren).
Register there as an agency, add your websites and get a key for each one. The interface is in German.

## How it works

1. **Register** your agency at [monitoring.yaman-saddour.com/registrieren](https://monitoring.yaman-saddour.com/registrieren) and confirm your e-mail address.
   For signing in you also need an authenticator app on your phone.
2. **Add a website** there ("System hinzufügen"). You get a key that is shown only once.
3. **Install the extension** on this website and enter the address `https://monitoring.yaman-saddour.com` and the key.
4. **Set up a daily task** that sends the version numbers.

The overview compares the versions with the current ones every day. It shows which updates are missing and which versions
no longer get security updates, and sends you an e-mail about known security vulnerabilities.

## What is sent

- the TYPO3 version
- the PHP version
- whether TYPO3 was installed with Composer
- for each active extension: extension key, Composer package name, version, whether it belongs to the TYPO3 core
  and whether it was installed from packagist.org

The key is sent along so that the overview can tell which website the report belongs to.

**Not sent:** content, users, e-mail addresses, domain names, file paths and settings.
As with every web request, the receiving server sees the IP address of your server.

Data is only sent when the task runs, and only to the address you entered. Without an address nothing is sent.

### Who receives the data

The Update-Übersicht is run by Yaman Saddour, the author of this extension. The reported versions are stored there.
Your agency and the operator can see them, other agencies cannot. You can delete your websites and your account there at any time.
Privacy policy (in German): [yaman-saddour.com/datenschutz](https://yaman-saddour.com/datenschutz).

If you do not want that, you can send the reports to [an overview of your own](#using-your-own-overview) instead.

## Requirements

- TYPO3 11.5, 12.4, 13.4 or 14
- PHP 7.4 or newer
- an account in the [Update-Übersicht](https://monitoring.yaman-saddour.com/registrieren) and a key for the website
- a daily task, either in the TYPO3 scheduler or as a cron job

## Installation

With Composer:

```bash
composer require yaman-saddour/update-report
```

Without Composer, install `update_report` from the TYPO3 Extension Repository in the backend module for extensions.

<details>
<summary>Uploading the ZIP file fails with "Extension update_report is not available"</summary>

TYPO3 14.3.14 may show this message when you upload the ZIP file of any extension,
because the core looks for the new files before they are unpacked. In that case use one of these ways:

- Disable `automaticInstallation` in Settings > Extension Configuration > extensionmanager, upload the ZIP file again and activate the extension in the list.
- Unpack the ZIP file into `typo3conf/ext/update_report` and activate the extension in the list.

</details>

## Setup

Open Settings > Extension Configuration > update_report in the backend and enter:

- **Address:** `https://monitoring.yaman-saddour.com`
- **Key:** the key you got when you added the website in the overview.
  If you no longer have it, create a new one there ("Neuer Schlüssel"). The old one then stops working.

Alternatively, set both as environment variables. They take precedence and keep the key out of the configuration file:

```bash
UPDATE_REPORT_URL=https://monitoring.yaman-saddour.com
UPDATE_REPORT_TOKEN=your-key
```

### Check first, then send

This shows exactly what would be sent, without sending anything:

```bash
vendor/bin/typo3 updatereport:send --dry-run
```

This sends the first report:

```bash
vendor/bin/typo3 updatereport:send
```

Without Composer the command is `typo3/sysext/core/bin/typo3` instead of `vendor/bin/typo3`.

### Send every day

The extension does not start by itself. Choose one of two ways:

- **Scheduler:** create a task of the type "Execute console commands", select `updatereport:send` and run it daily.
  In TYPO3 14 the command is listed as a task type of its own.
- **Cron job**, for example every day at 05:30:

  ```bash
  30 5 * * * /usr/bin/php /path/to/project/vendor/bin/typo3 updatereport:send
  ```

The report contains the PHP version that runs the command. Use the same version as the website, otherwise the overview shows the wrong one.

## If something goes wrong

If the report was accepted, the command ends with exit code 0, otherwise with 1 and one of these messages:

| Message | What to do |
| --- | --- |
| Address or key is missing | Enter both, see [Setup](#setup) |
| The address must start with https:// | Enter the address exactly like this: `https://monitoring.yaman-saddour.com` |
| Certificate verification is disabled in TYPO3 | Set `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify']` back to `true` or to the path of a certificate file |
| The key was rejected | The key is wrong or was replaced. Enter the current one |
| The address could not be reached | Check the address, DNS and firewall |
| Unexpected answer with status … | Check the address and try again later. If it stays that way, see [Help](#help-and-security) |

## Using your own overview

You do not have to use the Update-Übersicht. Any web application can receive the reports, just enter its address instead.
It must start with `https://`. The command sends one request per run and does not follow redirects:

```http
POST /api/v1/report HTTP/1.1
Host: updates.example.com
Authorization: Bearer your-key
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

- `system`: the package belongs to the TYPO3 core
- `public`: the package was installed from packagist.org
- `name` and `public` are `null` if they are unknown

Answer with status 200 to accept the report and with 401 if the key is wrong. Any other status counts as a failure.
Use a separate, random key for each website.

## Help and security

Questions and bugs: [GitHub issues](https://github.com/yaman-saddour/update-report/issues). Never post your key.

Please report security problems directly to the author, not in a public issue: [yaman-saddour.com/kontakt](https://yaman-saddour.com/kontakt).

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
