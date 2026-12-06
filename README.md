# Wordpress Theme for Wildtierhilfe Köln e.V. Homepage

For publishing a new version:

1. Commit the changes
2. `git archive --format=zip --prefix=wildtierhilfe/ -o /path/to/destination/wildtierhilfe.zip HEAD`
3. In Wordpress Console, Themes - Add Theme - Upload Theme

Tests, Composer files and the GitHub workflow are excluded from the zip via `.gitattributes`.

## Setup of a new installation

The theme expects the following WordPress settings. They are not set automatically, so set them by hand after activating the theme:

1. **Settings → Reading** (Einstellungen → Lesen):
   - "Your homepage displays" (Deine Homepage zeigt): **A static page** (Eine statische Seite)
   - Homepage: the page **Startseite**
   - Posts page (Beitragsseite): the page **Ratgeber**

   Without "A static page", WordPress treats `/ratgeber/` as a regular page (`page.php` instead of `home.php`) and the guide shows no posts, even though the editor still labels the page as "Beitragsseite".
2. **Settings → Permalinks** (Einstellungen → Permalinks): custom structure `/ratgeber/%postname%/`, so posts are reachable at `/ratgeber/<slug>/`.
3. **News section** (optional): create a section under **Startseite → Abschnitt hinzufügen** titled "Aktuelles", with an "Einleitung" paragraph and the block **Aktuelles-Übersicht**. News entries are written under **Aktuelles** and get their own page at `/aktuelles/<slug>/`. The section and menu items pointing to it stay hidden while there are no published entries.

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
