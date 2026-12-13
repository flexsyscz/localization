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
- Coding standard: `/opt/homebrew/opt/php@8.4/bin/php vendor/bin/ecs check src --preset php81` (na PHP 8.1 php-cs-fixer padá na `iterator_to_array()`)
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
- ECS hlásí starší stylové prohřešky (`Nette/braces_position` u konstruktorů, v `Repository` i další). Zatím neopraveno.
- Zbývající `@phpstan-ignore-line` (`Translator`, `TranslatorNamespace`, `Repository`) souvisí s ukládáním jazyka jako stringu a zmizí s přechodem na enum (krok 3).

## Rozhodnutí a stav práce

<!-- Sem zapisovat dohodnutá rozhodnutí, plány a postup. Nejnovější nahoře, s datem. -->

- 2026-12-13: Krok 2 (opravy bez změny API) hotov, regresní testy v `tests/Translator/EdgeCasesTest.phpt` a `tests/Utils/CharsetConverterTest.phpt`. Chování: chyby formátování (`sprintf`, nepodporované parametry) se logují a vrátí se klíč; `Html`/`HtmlStringable` zprávy se nepřekládají, vrací se beze změny; fallback stejný jako primární jazyk se ignoruje; `CharsetConverter` ověřuje kódování přes iconv. Zbývá krok 3 (bezstavový překlad, jazyk jako enum, chyby 2, 12, 14).
- 2026-12-13: `flexsyscz/file-system` zvýšeno na `^2.2` (opravuje deprecation na PHP 8.4), `composer update` přes PHP 8.1 (mj. tester 2.7.0, phpstan 2.4.0). Testy procházejí na PHP 8.1–8.4.
- 2026-12-13: Provedena analýza kódu (chyby + návrhy vylepšení). Navržené pořadí: 1) zprovoznit testy (aktualizace dev závislostí), 2) rychlé opravy s regresními testy, 3) bezstavový překlad + jazyk jako enum (pravděpodobně major verze 3.0), 4) DI extension, CLDR plurály, pojmenované parametry. Zatím nic neimplementováno.
