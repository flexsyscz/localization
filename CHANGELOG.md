Changelog
=========

Unreleased
----------

**Upgrade notes**

- PHP is limited to 8.1 - 8.4 in `composer.json`, as the tests and CI already were.

**Added**

- License file.


2.1 (2026-12-13)
----------------

**Upgrade notes**

- Requires `flexsyscz/file-system` 2.2, so PHP is limited to 8.1 - 8.4.
- A forced namespace `!namespace.key` and translations of components using `TranslatedComponent` do not switch the namespace of the shared `Translator` any more. Previously the next translation without a namespace was looked up in the last used one. Use `translateIn()` or a forced namespace to translate in another namespace.
- A missing forced namespace returns the key. Previously the rest of the key was looked up in the current dictionary.
- Formatting errors, e.g. too few parameters or an array as a parameter, are logged and the key is returned instead of throwing an error.
- `#[SkipInvalidNamespaceAttribute(false)]` is respected, a repeated injection of such a component throws `InvalidNamespaceException`.

**Added**

- `Translator::translateIn()` translates a message in the given namespace.
- `Translator::getCurrentLanguage()` and `getFallbackLanguage()` return the languages as enums, `Configurator::getLanguage()` converts a value to the enum.
- `translate()` works before `setLanguage()` is called, the default namespace and language are used.
- `Stringable` messages are translated, `Nette\HtmlStringable` ones are returned unchanged.
- Added documentation and continuous integration.

**Fixed**

- `Translator::getDelimiter()` and the `delimiter` property threw an error, so `TranslatedComponent::ns()` with a name and `translate($message, true)` did not work.
- Translations `"0"` and `""` were treated as missing.
- Numeric keys, e.g. `list.0`, were not found.
- An empty subtree restarted the lookup from the root of the dictionary.
- Follow symbol `$` did not work.
- `Repository::findAll()` threw an error before the first `add()`, so did the Tracy panel.
- `Repository::add()` left a half-registered namespace after an error and tried to read directories named as a language.
- `setLanguage()` changed the language even if the dictionary was not found, and a fallback same as the language caused a second lookup.
- `NamespaceAttribute` with a named argument `name:` was ignored.
- `CharsetConverter::convert()` always threw `InvalidCharsetException` with the default charsets.
- `Logger::log()` accepts any `Throwable`.


Older versions
--------------

See [commits](https://github.com/flexsyscz/localization/commits/v2.0.7).
