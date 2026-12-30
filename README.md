# Update Report

*[Deutsche Fassung](https://github.com/yaman-saddour/update-report/blob/main/README.de.md)*

Update Report sends the version numbers of a TYPO3 website to a central overview: TYPO3 itself, PHP and all active extensions.
If you install it on every website you look after, the overview can show you which of them need updates, without logging in to each one.

**Who it is for:** agencies and freelancers who look after several TYPO3 websites.

**Who it is not for:** anyone with a single website and no overview that receives the reports.
The extension itself shows nothing in the backend, does not check whether updates are available and does not install any.

## How it works

1. You install the extension on each TYPO3 website and enter two things: the address of the overview and a key for this website.
2. A daily task on the website sends the version numbers to this address.
3. The overview receives them and can compare them with the current versions.

The overview is not part of this extension. You can [build your own](#building-your-own-overview) or use one that somebody runs for you.
The author runs such an overview for agencies. Registration is not open to the public, but you are welcome to
[ask](https://yaman-saddour.com/kontakt).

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

## Requirements

- TYPO3 11.5, 12.4, 13.4 or 14
- PHP 7.4 or newer
- the address of an overview and a key for the website
- a daily task, either in the TYPO3 scheduler or as a cron job

## Installation

With Composer:

```bash
composer require update-report/update-report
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

Enter the address and the key in the backend under Settings > Extension Configuration > update_report.
The address must start with `https://`, for example `https://updates.example.com`.

Alternatively, set both as environment variables. They take precedence and keep the key out of the configuration file:

```bash
UPDATE_REPORT_URL=https://updates.example.com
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
| The address must start with https:// | Use the encrypted address, otherwise the key could be read on the way |
| Certificate verification is disabled in TYPO3 | Set `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify']` back to `true` or to the path of a certificate file |
| The key was rejected | The key is wrong or was replaced. Enter the current one |
| The address could not be reached | Check the address, DNS and firewall |
| Unexpected answer with status … | The overview had a problem or the address is wrong. Ask whoever runs it |

## Building your own overview

Any web application can receive the reports. The command sends one request per run and does not follow redirects:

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
