# flexsyscz/localization

Knihovna pro lokalizaci PHP (Nette) aplikací. Překlady v NEON souborech (`<adresář>/<jazyk>.neon`, např. `cs_CZ.neon`), dělené do namespaců, s fallback jazykem, odkazy mezi klíči, importy souborů a Tracy panelem.

## Příkazy

Testy se pouští na **PHP 8.1 – 8.4** (brew: `/opt/homebrew/opt/php@8.X/bin/php`). Výchozí `php` v systému je novější (8.6) a na testy se nepoužívá. Runner i worker musí běžet na stejné verzi:

```sh
for v in 8.1 8.2 8.3 8.4; do
  P=/opt/homebrew/opt/php@$v/bin/php
  echo "== PHP $v"; $P vendor/bin/tester -p $P tests -s
done
```

- Jedna verze: `/opt/homebrew/opt/php@8.1/bin/php vendor/bin/tester -p /opt/homebrew/opt/php@8.1/bin/php tests -s`
- PHPStan (level 9): `/opt/homebrew/opt/php@8.4/bin/php vendor/bin/phpstan analyse`
- Composer spouštět přes PHP 8.1 (nejnižší podporovaná verze), aby se nenainstalovaly závislosti vyžadující vyšší PHP: `/opt/homebrew/opt/php@8.1/bin/php $(which composer) …`

## Struktura

- `src/Translations/`
  - `Configurator`: konfigurace (výchozí jazyk, oddělovač `.`, placeholder `?`, follow symbol `@`, max. počet odkazů, debug/logging)
  - `Repository`: načítá NEON slovníky do mapy `[namespace][jazyk] => Dictionary`, řeší importy (`+klíč: cesta`, `%appDir%`, `*` = název souboru)
  - `Dictionary`: vyhledávání podle cesty, odkazy (`@a.b.c`), plurály/parametry (`?` jako výchozí klíč), `sprintf`
  - `Translator`: implementuje `Nette\Localization\Translator`, drží aktuální jazyk/namespace/slovník, fallback jazyk, vynucený namespace `!ns.klíč`
  - `TranslatorNamespace` (+ `Factory`): translator vázaný na jeden namespace
  - `TranslatedComponent` (trait): `injectTranslator()` načte `translations/` vedle souboru třídy; atributy `NamespaceAttribute` a `SkipInvalidNamespaceAttribute`
  - `SupportedLanguages`: rozhraní pro backed enum jazyků, implementuje ho aplikace
- `src/Bridges/LocalizationTracy/`: Tracy panel (Latte šablony)
- `src/Utils/CharsetConverter.php`: namespace `Flexsyscz\Localization` (nesedí s adresářem)
- `src/Exceptions/`: většina dědí z `InvalidArgumentException` (Translator je zachytává a loguje), `InvalidStateException` dědí z `RuntimeException`
- `tests/`: Nette Tester, `tests/Resources` (testovací enum jazyků + komponenta), fixtures v `fixtures.translations/`

Autoload je `classmap` (po přidání třídy spustit `composer dump-autoload`).

## Konvence

- Nette coding standard: taby, `declare(strict_types=1)`, dva prázdné řádky mezi metodami, PascalCase konstanty
- Kód a komentáře anglicky, komunikace s uživatelem česky
- Commit/push jen na výslovný pokyn

## Známé problémy prostředí

- `nette/coding-standard` je abandoned (náhradou je `dresscode/dresscode`).
- PHPStan 2.4 hlásí 3 chyby (dřívější 2.1.1 je nehlásil): `Dictionary.php:85-86` (parametr jako klíč pole může být `mixed`, souvisí s neošetřeným vstupem pro plurály) a `Translator.php:40` (`BackedEnum::$value` je `int|string`, ukládá se do `string`; řeší návrh „jazyk jako enum“).

## Rozhodnutí a stav práce

<!-- Sem zapisovat dohodnutá rozhodnutí, plány a postup. Nejnovější nahoře, s datem. -->

- 2026-12-13: `flexsyscz/file-system` zvýšeno na `^2.2` (opravuje deprecation na PHP 8.4), `composer update` přes PHP 8.1 (mj. tester 2.7.0, phpstan 2.4.0). Testy procházejí na PHP 8.1–8.4.
- 2026-12-13: Provedena analýza kódu (chyby + návrhy vylepšení). Navržené pořadí: 1) zprovoznit testy (aktualizace dev závislostí), 2) rychlé opravy s regresními testy, 3) bezstavový překlad + jazyk jako enum (pravděpodobně major verze 3.0), 4) DI extension, CLDR plurály, pojmenované parametry. Zatím nic neimplementováno.
