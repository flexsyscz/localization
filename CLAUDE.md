# flexsyscz/localization

Knihovna pro lokalizaci PHP (Nette) aplikací. Překlady v NEON souborech (`<adresář>/<jazyk>.neon`, např. `cs_CZ.neon`), dělené do namespaců, s fallback jazykem, odkazy mezi klíči, importy souborů a Tracy panelem.

Společná pravidla knihoven (PHP verze, DressCode, CI, konvence, vydávání) jsou v nadřazeném `../CLAUDE.md`. Tady je jen to, co je specifické pro tento balíček.

## Příkazy

```sh
for v in 8.1 8.2 8.3 8.4; do
  P=/opt/homebrew/opt/php@$v/bin/php
  echo "== PHP $v"; $P vendor/bin/tester -p $P -C tests -s
done
```

- Jedna verze: `/opt/homebrew/opt/php@8.1/bin/php vendor/bin/tester -p /opt/homebrew/opt/php@8.1/bin/php -C tests -s`
- PHPStan (level 9): `/opt/homebrew/opt/php@8.4/bin/php vendor/bin/phpstan analyse`
- DressCode: `./check-cs.sh`, `./fix-cs.sh`

## Specifika prostředí a CI

- Rozšíření (i v CI): `gd` a `fileinfo` (vyžaduje je `flexsyscz/file-system`) a `iconv`. Testy běží s `-C` (systémový php.ini, kvůli rozšířením).
- Autoload je `classmap` (po přidání třídy spustit `composer dump-autoload`).

## Struktura

- `src/Translations/`
  - `Configurator`: konfigurace (výchozí jazyk, oddělovač `.`, placeholder `?`, follow symbol `@`, max. počet odkazů, debug/logging)
  - `Repository`: načítá NEON slovníky do mapy `[namespace][jazyk] => Dictionary`, řeší importy (`+klíč: cesta`, `%appDir%`, `*` = název souboru)
  - `Dictionary`: vyhledávání podle cesty, odkazy (`@a.b.c`), plurály/parametry (`?` jako výchozí klíč), `sprintf`
  - `Translator`: implementuje `Nette\Localization\Translator`. Drží výchozí namespace, jazyk (enum `SupportedLanguages`) a fallback jazyk, které mění jen `setLanguage()` a `setDictionary()`. Slovník vybírá pro každý překlad zvlášť. Vynucený namespace `!ns.klíč` a `translateIn($namespace, …)` platí jen pro daný překlad, stav nemění.
  - `TranslatorNamespace` (+ `Factory`): translator vázaný na jeden namespace, volá `Translator::translateIn()`
  - `TranslatedComponent` (trait): `injectTranslator()` načte `translations/` vedle souboru třídy; atributy `NamespaceAttribute` a `SkipInvalidNamespaceAttribute`
  - `SupportedLanguages`: rozhraní pro backed enum jazyků, implementuje ho aplikace
- `src/Bridges/LocalizationTracy/`: Tracy panel (Latte šablony)
- `src/Utils/CharsetConverter.php`: namespace `Flexsyscz\Localization` (nesedí s adresářem)
- `src/Exceptions/`: většina dědí z `InvalidArgumentException` (Translator je zachytává a loguje), `InvalidStateException` dědí z `RuntimeException`
- `tests/`: Nette Tester, `tests/Resources` (testovací enum jazyků + komponenta), fixtures v `fixtures.translations/`

## Rozhodnutí a stav práce

<!-- Sem zapisovat dohodnutá rozhodnutí, plány a postup. Nejnovější nahoře, s datem. -->

- 2026-12-13: Vydána **v2.1** (tag na `478cc53`), větev `release/2.1`. `branch-alias` `dev-main: 2.1-dev`.
- 2026-12-13: Kvůli PHPStanu 2.0 (prefer-lowest) přejmenována privátní `Translator::$language` na `$currentLanguage` (kolidovala s magickou `@property-read string $language`).
- 2026-12-13: Krok 3 hotov bez změny veřejného API (zůstává 2.x): `Translator` už nemění stav při `!ns.` ani při překladu přes `TranslatorNamespace` (nová `translateIn()`), jazyk se drží jako enum (`Configurator::getLanguage()`, `Translator::getCurrentLanguage()`, `getFallbackLanguage()`), chybějící vynucený namespace vrátí klíč, `Repository::add()` registruje namespace až po načtení všech slovníků a přeskočí adresáře, `TranslatedComponent` čte atributy přes `newInstance()` a respektuje `SkipInvalidNamespaceAttribute(false)`. V `src/` není žádný `@phpstan-ignore`.
- 2026-12-13: Krok 2 (opravy bez změny API) hotov, regresní testy v `tests/Translator/EdgeCasesTest.phpt` a `tests/Utils/CharsetConverterTest.phpt`. Chování: chyby formátování (`sprintf`, nepodporované parametry) se logují a vrátí se klíč; `Html`/`HtmlStringable` zprávy se nepřekládají, vrací se beze změny; fallback stejný jako primární jazyk se ignoruje; `CharsetConverter` ověřuje kódování přes iconv.
- 2026-12-13: `flexsyscz/file-system` zvýšeno na `^2.2` (opravuje deprecation na PHP 8.4).

## Plán pro 3.0 (mění API)

- Pořadí parametrů `TranslatedComponent::translate(string, bool, ...)`.
- Zvážit: CLDR plurály, pojmenované parametry, DI extension, PSR-4 autoload, rekurzivní importy, cache načtených slovníků.
