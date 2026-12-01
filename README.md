# OSIRIS

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-%5E8.1-8892BF.svg?logo=php)](https://www.php.net/)
[![MongoDB](https://img.shields.io/badge/MongoDB-%5E5.0-47A248.svg?logo=mongodb)](https://www.mongodb.com/)
![GitHub Release Date](https://img.shields.io/github/release-date/OSIRIS-Solutions/osiris)
![GitHub Release](https://img.shields.io/github/v/release/OSIRIS-Solutions/osiris)
![GitHub Repo stars](https://img.shields.io/github/stars/OSIRIS-Solutions/osiris)


Welcome to OSIRIS, the open, smart and intuitive research information system. 

For more information, please visit [the project web page](https://osiris-app.de/) or have a look at the [documentation](https://wiki.osiris-app.de).

All installation instructions can be found in our wiki: [Installation Guide](https://wiki.osiris-app.de/latest/technical/install/linux/).

## Command-line database updates

After deploying a new OSIRIS release, run its database migrations directly on the server:

```bash
php /path/to/osiris/bin/migrate.php --status
php /path/to/osiris/bin/migrate.php
```

The command uses the installation's `CONFIG.php` and works from any directory. It requires local server access with the same PHP extensions and database access as the web application. An OSIRIS admin account and `CRON_SECRET` are not required. The command only runs database migrations; it does not download or deploy application files.

If the CLI reports a missing MongoDB extension, check `php --ini` and `php --ri mongodb`. The web server and shell can use different PHP installations. Enable the `mongodb` extension for the CLI PHP version, or invoke the command with the appropriate PHP binary explicitly. The error message shows the binary and loaded `php.ini`.

Browser and CLI updates use the same migration steps. `--status` checks the database version without changing data; `--lang=de` switches the migration report to German. To save the output:

```bash
php /path/to/osiris/bin/migrate.php --lang=de > migration.log 2>&1
```

Exit code `0` means success or an already current database, `1` means failure, and `2` means invalid arguments. Failed migrations do not advance the stored database version; completed steps can already have changed data. Uninstalled databases and downgrades are rejected. Use `--help` for all options.

## Trademark

OSIRIS is a registered trademark of OSIRIS Solutions GmbH. The MIT license for the software does not grant a separate license to the OSIRIS trademark. Uses of the trademark permitted by law remain unaffected.

[Trademark register entry](https://register.dpma.de/DPMAregister/marke/registerhabm?AKZ=019288844)
