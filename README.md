# Update Report

TYPO3 extension that reports the installed TYPO3, PHP and extension versions to an update overview of your choice.
It adds one console command and changes nothing in the frontend or backend.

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

With Composer, once the extension is available in a repository of your project:

```bash
composer require update-report/update-report
```

Without Composer, upload the ZIP file in the backend module for extensions and activate it.

TYPO3 14.3.14 may answer the upload with "Extension update_report is not available". This affects any extension,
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

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
