Flexsys Localization
====================

[![Tests](https://github.com/flexsyscz/localization/actions/workflows/tests.yml/badge.svg)](https://github.com/flexsyscz/localization/actions/workflows/tests.yml)

Translations for [Nette](https://nette.org) applications stored in [NEON](https://ne-on.org) files:

- nested keys, references between keys and imports of other files
- parameters and simple plural forms
- namespaces, e.g. separate translations for each component
- fallback language
- [Tracy](https://tracy.nette.org) panel listing loaded dictionaries and translated messages

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Dictionaries](#dictionaries)
- [Translating](#translating)
- [Components](#components)
- [Tracy panel and logging](#tracy-panel-and-logging)
- [Charset converter](#charset-converter)
- [Development](#development)

See [CHANGELOG](CHANGELOG.md) for the list of changes.


Requirements
------------

- PHP 8.1 – 8.4
- extension `iconv`
- [flexsyscz/file-system](https://github.com/flexsyscz/file-system), Latte 3, Tracy, `nette/neon` and `nette/utils`


Installation
------------

```shell
composer require flexsyscz/localization
```


Configuration
-------------

Supported languages are a backed enum implementing `SupportedLanguages`. Its values are the names of dictionary files.

```php
namespace App\Model;

use Flexsyscz\Localization\Translations\SupportedLanguages;


enum Language: string implements SupportedLanguages
{
	case Czech = 'cs_CZ';
	case English = 'en_US';


	public function getShortCode(): string
	{
		return match ($this) {
			self::Czech => 'cs',
			self::English => 'en',
		};
	}


	public function getDescription(): string
	{
		return match ($this) {
			self::Czech => 'Čeština',
			self::English => 'English',
		};
	}
}
```

Register the services:

```neon
services:
	- Flexsyscz\FileSystem\Directories\DocumentRoot(%wwwDir%)
	- Flexsyscz\FileSystem\Directories\AppDirectory(%appDir%)

	- Flexsyscz\Localization\Translations\Configurator(
		defaultLanguage: App\Model\Language::Czech
		debugMode: %debugMode%
		logging: %debugMode%
	)
	- Flexsyscz\Localization\Translations\Logger
	-
		create: Flexsyscz\Localization\Translations\Repository
		setup:
			- add(%appDir%/translations)
	- Flexsyscz\Localization\Translations\Translator
	- Flexsyscz\Localization\Translations\TranslatorNamespaceFactory
```

`Repository::add($path, $namespace = 'default')` loads all dictionaries from the directory, one file per language.
Each namespace can be added only once, otherwise `InvalidNamespaceException` is thrown.

Options of `Configurator`:

| Option                | Default          | Description                                                             |
|-----------------------|------------------|-------------------------------------------------------------------------|
| `defaultLanguage`     |                  | language used until `setLanguage()` is called                           |
| `debugMode`           | `false`          | collects translated messages for the Tracy panel                        |
| `logging`             | `false`          | logs loaded dictionaries and missing translations                      |
| `translationsDirName` | `'translations'` | name of the directory with translations of components                   |
| `defaultNamespace`    | `'default'`      | namespace of the translator and of `Repository::add()` without a name   |
| `maxFollowings`       | `5`              | maximum number of consecutive references between keys                   |
| `delimiter`           | `'.'`            | separator of key nodes: `.`, `:`, `_`, `->`, `/` or `-`                 |
| `placeholder`         | `'?'`            | key of the general plural form: `?`, `*` or `%`                         |
| `followSymbol`        | `'@'`            | prefix of a reference to another key: `@`, `$` or `~`                   |


Dictionaries
------------

A dictionary is a NEON file named after the language, e.g. `translations/cs_CZ.neon`:

```neon
+layout: layout/*                  # import of another file
+common: %appDir%/shared/common.neon

messages:
	error:
		userNotFound: Uživatel nenalezen.

content:
	title: Dnes je %s
	homepage:
		header: Dobrý den!
		subtitle: @content.homepage.header   # reference to another key

time:
	ago:
		second:
			1: před chvílí
			2: před chvílí
			?: před %s sek.

placeholder:
	userLogged:
		?: Uživatel %s [ID: %d] se přihlásil v %s.
```

- **Nested keys** are joined by the delimiter: `messages.error.userNotFound`.
- **References**: a value starting with `@` is replaced by the translation of the referenced key from the root of the same
  dictionary. A reference may point to a subtree, the rest of the key is then looked up in it.
- **Imports**: a top-level key starting with `+` loads another NEON file into the key without `+`. The path is relative to the
  dictionary, `%appDir%` is replaced by the application directory and `*` by the name of the current file (`cs_CZ.neon`).
  Imports are not processed recursively.
- **Parameters** are formatted by `sprintf()`. Without parameters the text is returned as it is, so `%%` is not converted to `%`.
- **Plural forms**: when the key ends at a subtree, the first parameter selects the item. An exact match (`1`, `2`) is formatted
  with the remaining parameters, otherwise the `?` item is formatted with all parameters.


Translating
-----------

```php
$translator->setLanguage(Language::English, fallback: Language::Czech);

$translator->translate('messages.error.userNotFound'); // 'User not found.'
$translator->translate('content.title', 'friday');      // 'Today is friday'
$translator->translate('time.ago.second', 1);           // 'few moments ago'
$translator->translate('time.ago.second', 5);           // '5 secs. ago'
$translator->translate('placeholder.userLogged', 'John Doe', 12345, '08:12');
```

- A missing translation returns the key itself and is logged.
- With a **fallback language**, a translation missing in the current language is looked up in the fallback one.
- A **forced namespace** `!namespace.key` translates the key in another namespace: `$translator->translate('!admin.menu.users')`.
  The same does `$translator->translateIn('admin', 'menu.users')`. Neither changes the namespace of the translator.
- `Nette\HtmlStringable` messages, e.g. `Html` objects, are returned unchanged.
- Formatting errors, e.g. too few parameters, are logged and the key is returned.

`Translator` implements `Nette\Localization\Translator`, so it can be used in Latte and forms:

```php
protected function beforeRender(): void
{
	$this->template->setTranslator($this->translator);
}
```

```latte
<h1>{_'content.homepage.header'}</h1>
<p>{_'time.ago.second', $seconds}</p>
```


Components
----------

A component using the `TranslatedComponent` trait has its own namespace with translations in the `translations` directory
next to its class file:

```
app/Components/UserList/
├── UserList.php
└── translations/
    ├── cs_CZ.neon
    └── en_US.neon
```

```php
use Flexsyscz\Localization\Translations\NamespaceAttribute;
use Flexsyscz\Localization\Translations\SkipInvalidNamespaceAttribute;
use Flexsyscz\Localization\Translations\TranslatedComponent;


#[NamespaceAttribute('userList')]
#[SkipInvalidNamespaceAttribute]
final class UserList extends Nette\Application\UI\Control
{
	use TranslatedComponent;

	public function render(): void
	{
		$this->template->setTranslator($this->translatorNamespace);
		$this->template->title = $this->translate('title');
		$this->template->render(__DIR__ . '/UserList.latte');
	}
}
```

- `injectTranslator(TranslatorNamespaceFactory $factory)` loads the translations. Nette calls `inject*()` methods for presenters
  automatically; for other services enable `inject: true` or call it yourself.
- The namespace is the name from `NamespaceAttribute`, or the fully qualified class name.
- Without `SkipInvalidNamespaceAttribute`, a second instance of the component throws `InvalidNamespaceException`, because its
  namespace is already loaded. Add the attribute to components created more than once.
- The component uses the current language of the shared translator and does not change its namespace.
- `$this->ns('title')` returns the forced key `!userList.title`, usable with the global translator.
- `$this->translate($message, $fullyQualifiedNamespace = false, ...$parameters)`: parameters follow the boolean flag, e.g.
  `$this->translate('items', false, $count)`.


Tracy panel and logging
-----------------------

```neon
tracy:
	bar:
		- Flexsyscz\Localization\Bridges\LocalizationTracy\TranslationPanel
```

The panel lists loaded dictionaries and, with `debugMode`, all translated messages with their dictionary and call stack.

With `logging` enabled, loaded dictionaries, missing translations and errors are logged by the Tracy logger to `translations.log`.


Charset converter
-----------------

```php
use Flexsyscz\Localization\CharsetConverter;

CharsetConverter::convert('žluťoučký');                        // utf-8 -> windows-1250 with transliteration
CharsetConverter::convert($lines, 'windows-1250', 'utf-8');     // arrays are converted item by item
```

Unknown charsets throw `InvalidCharsetException`.


Development
-----------

```shell
composer tester     # tests
composer phpstan    # static analysis, level 9
```

Tests run on PHP 8.1 – 8.4 in [GitHub Actions](.github/workflows/tests.yml), including the lowest versions of dependencies.
The coding standard is checked by [DressCode](https://dresscode.run) with the configuration in `dresscode.neon`.
