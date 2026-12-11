# Installing MOUJ with Composer

MOUJ is published on Packagist as `mouj/framework`. Composer downloads the package from the linked GitHub repository and exposes the `mouj` command through Composer's binary directory.

## 1. Requirements

- PHP 8.2 or newer.
- Composer.
- PHP PDO and PDO MySQL extensions.
- MySQL or MariaDB for applications that use the database layer.

Check the local environment:

```bash
php -v
composer --version
php -m | grep -Ei '^(PDO|pdo_mysql)$'
```

## 2. Install the current development branch

The package currently has a `dev-main` version available. If Packagist does not yet show a stable release, Composer's default minimum stability (`stable`) will reject an unqualified install:

```text
Could not find a version of package mouj/framework matching your minimum-stability (stable).
```

For the current development build, explicitly request the branch:

```bash
composer global require mouj/framework:dev-main
```

This installs the package globally for the current operating-system user. It does not create an application yet; it installs the MOUJ CLI.

## 3. Make the MOUJ command available

Find Composer's global binary directory:

```bash
composer global config bin-dir --absolute
```

For a typical Linux Composer setup, it is:

```text
~/.config/composer/vendor/bin
```

Make sure the directory printed by Composer is in your shell `PATH`. For Zsh, if the path above is the result, add this line to `~/.zshrc`:

```bash
export PATH="$HOME/.config/composer/vendor/bin:$PATH"
```

Reload Zsh's command cache and check which executable will run:

```bash
source ~/.zshrc
rehash
which -a mouj
```

The Composer-installed executable should resolve to Composer's global `vendor/bin` directory. If another copy appears earlier in the output, the shell may be running that copy instead.

## 4. Verify the CLI

```bash
mouj --version
mouj help
```

## 5. Create and run an application

Run these commands from the directory where you want the new project folder to be created:

```bash
mouj new my-app
cd my-app
mouj run dev
```

The project generator creates the application structure, copies the MOUJ bootstrap and framework source, writes a project `composer.json`, and runs `composer install`. Configure the database values in the generated `.env` file before using database features.

## 6. Remove and reinstall the global package

To uninstall MOUJ from Composer Global:

```bash
composer global remove mouj/framework
```

Then refresh Zsh's command cache and check whether another executable named `mouj` remains:

```bash
rehash
which -a mouj
```

To install it again:

```bash
composer global require mouj/framework:dev-main
rehash
mouj help
```

Removing the Composer package does not necessarily remove a separate manually-created executable, for example `/usr/local/bin/mouj`. If `which -a mouj` still lists another path, inspect that path before deleting it.

## 7. Stable releases and version constraints

Composer treats `dev-main` as a development version. A normal command:

```bash
composer global require mouj/framework
```

expects a stable release by default. To make that command work without `:dev-main`, publish a versioned Git tag such as `v1.0.0` and ensure Packagist imports it. After a stable release is available, users can install the stable version with:

```bash
composer global require mouj/framework
```

For reproducible installs, a user may request a specific published version, for example:

```bash
composer global require mouj/framework:^1.0
```

Only use that version constraint after the corresponding stable version has actually been tagged and imported by Packagist.

## 8. Security audit

Composer may report security advisories for installed dependencies. Review the details instead of ignoring the warning:

```bash
composer global audit
```

The audit output identifies the affected package and advisory. Check whether the issue applies to MOUJ or one of its dependencies, then update or replace the affected dependency as appropriate.
