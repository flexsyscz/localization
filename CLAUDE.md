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
- Coding standard (DressCode, preset nette): `./check-cs.sh` (kontrola) a `./fix-cs.sh` (oprava). Další argumenty jdou do DressCode (cesta, `--diff`, `--fix-risky=…`).

### DressCode

- [DressCode](https://dresscode.run) (`dresscode/dresscode ^1.4`) nahradil opuštěný `nette/coding-standard`. Není závislostí projektu. Konfigurace je v `dresscode.neon` (v gitu): preset `nette`, cesty `src` a `tests`.
- Běží jen na PHP 8.4+, proto má vlastní prostředí v `temp/dresscode` (`/temp` je v `.gitignore`). Skripty ho při prvním spuštění založí přes `composer create-project` pod brew `php@8.4`. Aktualizace: smazat `temp/dresscode`.
- Cílovou verzi kódu čte z `require.php` v `composer.json` (PHP 8.1).
- `check-cs.sh` a `fix-cs.sh` jsou převzaté z `flexsyscz/file-system`. Jsou to lokální POSIX sh skripty, ignorované globálním `~/.gitignore`.
- Exit kód: 0 čisto, 1 nálezy, 2 chyba souboru, 3 chyba konfigurace nebo příkazu. Riskantní opravy se nedělají automaticky (`--fix-risky=<rozhodnutí>` po posouzení). `dresscode explain <klíč>` vysvětlí pravidlo.
- Composer spouštět přes PHP 8.1 (nejnižší podporovaná verze), aby se nenainstalovaly závislosti vyžadující vyšší PHP: `/opt/homebrew/opt/php@8.1/bin/php $(which composer) …`

## CI

- GitHub Actions `.github/workflows/tests.yml` (převzato z `flexsyscz/file-system`), remote `github-localization` (repozitář `flexsyscz/localization`):
  - testy na PHP 8.1–8.4 s nejnovějšími závislostmi a navíc PHP 8.1 s `--prefer-lowest`;
  - PHPStan na 8.1;
  - coding standard: DressCode na PHP 8.4, instalovaný přes `create-project` do `temp/dresscode`.
- Rozšíření v CI: `gd` a `fileinfo` (vyžaduje je `flexsyscz/file-system`) a `iconv`.
- Testy se v CI spouští s `-C` (systémový php.ini, kvůli rozšířením). Lokálně to funguje stejně.
- Lock se necommituje a CI vždy řeší závislosti znovu. Nové API závislostí proto používej jen se zvýšením spodní hranice v `composer.json`. Ověření: `composer update --prefer-lowest` v kopii projektu pod PHP 8.1, pak testy a PHPStan.
- `.gitattributes` vyřazuje z dist balíčku testy, CI, skripty, `phpstan.neon`, `dresscode.neon` a `CLAUDE.md`. Nový vývojový soubor do něj přidej.
- Remote `gitlab-docker` je lokální GitLab bez CI.
- `branch-alias`: `dev-main: 2.1-dev`.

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

Autoload je `classmap` (po přidání třídy spustit `composer dump-autoload`).

## Konvence

- Nette coding standard: taby, `declare(strict_types=1)`, dva prázdné řádky mezi metodami, PascalCase konstanty
- Kód a komentáře anglicky, komunikace s uživatelem česky
- Commit/push jen na výslovný pokyn

## Známé problémy prostředí


## Rozhodnutí a stav práce

<!-- Sem zapisovat dohodnutá rozhodnutí, plány a postup. Nejnovější nahoře, s datem. -->

- 2026-12-13: Vydána **v2.1** (lightweight tag na `478cc53`, pushnuto na `github-localization` i `gitlab-docker`). Tagy jsou lightweight ve tvaru `vX.Y` nebo `vX.Y.Z`, GitHub Releases se nepoužívají. Před vydáním doplnit `CHANGELOG.md` (formát jako `flexsyscz/datagrids`: Upgrade notes, Added, Changed, Fixed, Deprecated). `branch-alias` zůstává `dev-main: 2.1-dev`, zvednout ho až s dalšími změnami.
- 2026-12-13: Převzato CI a `.gitattributes` z `file-system`, `branch-alias` `dev-main: 2.1-dev`. Kvůli PHPStanu 2.0 (prefer-lowest) přejmenována privátní `Translator::$language` na `$currentLanguage` (kolidovala s magickou `@property-read string $language`).
- 2026-12-13: Krok 3 hotov bez změny veřejného API (zůstává 2.x): `Translator` už nemění stav při `!ns.` ani při překladu přes `TranslatorNamespace` (nová `translateIn()`), jazyk se drží jako enum (`Configurator::getLanguage()`, `Translator::getCurrentLanguage()`, `getFallbackLanguage()`), chybějící vynucený namespace vrátí klíč, `Repository::add()` registruje namespace až po načtení všech slovníků a přeskočí adresáře, `TranslatedComponent` čte atributy přes `newInstance()` a respektuje `SkipInvalidNamespaceAttribute(false)`. V `src/` není žádný `@phpstan-ignore`. DressCode čistý.
- Odloženo pro 3.0 (mění API): pořadí parametrů `TranslatedComponent::translate(string, bool, ...)`. Dále zvážit: CLDR plurály, pojmenované parametry, DI extension, PSR-4 autoload, rekurzivní importy, cache načtených slovníků.
- 2026-12-13: Krok 2 (opravy bez změny API) hotov, regresní testy v `tests/Translator/EdgeCasesTest.phpt` a `tests/Utils/CharsetConverterTest.phpt`. Chování: chyby formátování (`sprintf`, nepodporované parametry) se logují a vrátí se klíč; `Html`/`HtmlStringable` zprávy se nepřekládají, vrací se beze změny; fallback stejný jako primární jazyk se ignoruje; `CharsetConverter` ověřuje kódování přes iconv. Zbývá krok 3 (bezstavový překlad, jazyk jako enum, chyby 2, 12, 14).
- 2026-12-13: `flexsyscz/file-system` zvýšeno na `^2.2` (opravuje deprecation na PHP 8.4), `composer update` přes PHP 8.1 (mj. tester 2.7.0, phpstan 2.4.0). Testy procházejí na PHP 8.1–8.4.
- 2026-12-13: Provedena analýza kódu (chyby + návrhy vylepšení). Navržené pořadí: 1) zprovoznit testy (aktualizace dev závislostí), 2) rychlé opravy s regresními testy, 3) bezstavový překlad + jazyk jako enum (pravděpodobně major verze 3.0), 4) DI extension, CLDR plurály, pojmenované parametry. Zatím nic neimplementováno.
