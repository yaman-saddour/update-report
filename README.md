# Update Report

TYPO3 extension that reports the installed TYPO3, PHP and extension versions to an update overview of your choice.
It adds one console command and changes nothing in the frontend or backend.

It is meant for agencies and administrators who look after several TYPO3 systems and want to see in one place which of them need updates.

**The extension only sends. It does not show or rate updates itself**, and no public service comes with it.
You need an overview that receives the reports: either your agency or service provider gives you its address and a key,
or you run a receiver of your own, see [Receiving reports](#receiving-reports). Without an address nothing is ever sent.

Requires TYPO3 11.5, 12.4, 13.4 or 14 and PHP 7.4 or newer. Works with and without Composer.

## What is sent

Data is only sent when the command runs, and only to the address you configure:

- the TYPO3 version and the PHP version
- whether TYPO3 was installed with Composer
- for each active extension: extension key, Composer package name, version, whether it belongs to the TYPO3 core,
  and whether it was installed from packagist.org

The extension does not collect content, users, e-mail addresses, domain names, file paths or configuration.
As with every web request, the receiving server sees the IP address of the sending server.

To see the exact data without sending anything:

```bash
vendor/bin/typo3 updatereport:send --dry-run
```

## Installation

With Composer:

```bash
composer require update-report/update-report
```

Without Composer, install `update_report` from the TYPO3 Extension Repository in the backend module for extensions,
or upload the ZIP file there and activate the extension.

TYPO3 14.3.14 may answer the upload of a ZIP file with "Extension update_report is not available". This affects any extension,
because the core looks for the new files before they are unpacked. In that case use one of these ways:

- Disable `automaticInstallation` in Settings > Extension Configuration > extensionmanager, upload the ZIP file again and activate the extension in the list.
- Unpack the ZIP file into `typo3conf/ext/update_report` and activate the extension in the list.

## Configuration

You need the address of the overview and a key for this system. The address must start with `https://`.

Either enter both in the backend under Settings > Extension Configuration > update_report,
or set them as environment variables, which take precedence and keep the key out of the configuration file:

```bash
UPDATE_REPORT_URL=https://updates.example.com
UPDATE_REPORT_TOKEN=your-key
```

## Sending the report

```bash
# With Composer
vendor/bin/typo3 updatereport:send

# Without Composer
typo3/sysext/core/bin/typo3 updatereport:send
```

Run the command once a day, in one of two ways:

- **Scheduler:** create a task of the type "Execute console commands", select `updatereport:send` and run it daily.
  In TYPO3 14 the command is listed as a task type of its own.
- **Cron job**, for example every day at 05:30:

  ```bash
  30 5 * * * /usr/bin/php /path/to/project/vendor/bin/typo3 updatereport:send
  ```

The command ends with exit code 0 when the report was accepted, otherwise with 1 and a message:

| Message | Meaning |
| --- | --- |
| Address or key is missing | Nothing is configured yet |
| The address must start with https:// | The key would be sent unencrypted |
| Certificate verification is disabled in TYPO3 | Set `$GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify']` back to `true` or to the path of a certificate file |
| The key was rejected | The key is wrong or was replaced |
| The address could not be reached | Check the address, DNS and firewall |

## Receiving reports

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

`name` and `public` are `null` if they are unknown. Answer with status 200 to accept the report and with 401 if the key is wrong.
Any other status counts as a failure. The key identifies the system, so use a separate, random key for each one.

## Help and security

Questions and bugs: [GitHub issues](https://github.com/yaman-saddour/update-report/issues).
Please do not report security problems there, but directly to the author: [yaman-saddour.com/kontakt](https://yaman-saddour.com/kontakt).
Never post your key.

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
