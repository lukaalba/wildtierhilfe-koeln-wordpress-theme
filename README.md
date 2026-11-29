# Wordpress Theme for Wildtierhilfe Köln e.V. Homepage

For publishing a new version:

1. Commit the changes
2. `git archive --format=zip --prefix=wildtierhilfe/ -o /path/to/destination/wildtierhilfe.zip HEAD`
3. In Wordpress Console, Themes - Add Theme - Upload Theme

Tests, Composer files and the GitHub workflow are excluded from the zip via `.gitattributes`.

## Tests

Unit tests use [PHPUnit](https://phpunit.de/) and [Brain Monkey](https://giacomogabriele.github.io/brain-monkey/), which mocks the WordPress functions, so no WordPress installation or database is needed.

```bash
composer install
composer test
```

With MAMP (no global PHP/Composer), e.g.:

```bash
/Applications/MAMP/bin/php/php8.5.2/bin/php /Applications/MAMP/bin/php/composer install
/Applications/MAMP/bin/php/php8.5.2/bin/php vendor/bin/phpunit
```

Tests live in `tests/Unit/`, one file per `inc/` file, and extend `Wildtierhilfe\Tests\TestCase`. GitHub Actions runs them on every push to `main` and on pull requests with PHP 8.5, the version of the production server (`.github/workflows/tests.yml`).
