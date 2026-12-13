<?php declare(strict_types=1);

namespace Flexsyscz\Localization\Translations;

use Flexsyscz\Localization\Exceptions\InvalidArgumentException;
use Flexsyscz\Localization\Exceptions\InvalidDictionaryException;
use Nette\HtmlStringable;
use Nette\Localization;
use Nette\SmartObject;


/**
 * Translates messages in its namespace and language. A forced namespace (`!namespace.key`) and
 * TranslatorNamespace::translate() affect only the single translation, never the state of the translator.
 *
 * @property-read string $namespace
 * @property-read string $language
 * @property-read string $delimiter
 * @property-read array<string|mixed> $debugger
 */
class Translator implements Localization\Translator
{
	use SmartObject;

	private const ForcedNamespaceSymbol = '!';

	private string $namespace;
	private SupportedLanguages $currentLanguage;
	private ?SupportedLanguages $fallback = null;

	/** dictionary given by setDictionary(), it takes precedence over the repository for its namespace and language */
	private ?Dictionary $dictionary = null;

	/** @var array<string|mixed> */
	private array $debugger = [];


	public function __construct(
		private readonly Configurator $configurator,
		private readonly Repository $repository,
		private readonly Logger $logger,
	) {
		$this->namespace = $this->configurator->defaultNamespace;
		$this->currentLanguage = $this->configurator->defaultLanguage;
	}


	public function setLanguage(SupportedLanguages $language, ?SupportedLanguages $fallback = null): self
	{
		$dictionary = $this->repository->getBy($this->namespace, $language);
		if (!$dictionary) {
			throw new InvalidDictionaryException(sprintf(
				"Dictionary with language '%s' in namespace '%s' not found.",
				$language->value,
				$this->namespace,
			));
		}

		$this->fallback = $fallback && $fallback !== $language ? $fallback : null;
		$this->setDictionary($dictionary);

		return $this;
	}


	public function setDictionary(Dictionary $dictionary): self
	{
		$language = $this->configurator->getLanguage($dictionary->language);
		if (!$language) {
			throw new InvalidDictionaryException(sprintf(
				"Language '%s' of dictionary '%s' is not supported.",
				$dictionary->language,
				$dictionary->filePath,
			));
		}

		$this->dictionary = $dictionary;
		$this->namespace = $dictionary->namespace;
		$this->currentLanguage = $language;

		return $this;
	}


	/**
	 * @param string|\Stringable $message
	 * @param mixed ...$parameters
	 */
	public function translate($message, ...$parameters): string
	{
		return $this->translateIn($this->namespace, $message, ...$parameters);
	}


	/**
	 * Translates the message in the given namespace without changing the namespace of the translator.
	 */
	public function translateIn(string $namespace, string|\Stringable $message, mixed ...$parameters): string
	{
		if ($message instanceof HtmlStringable) {
			return (string) $message;
		}

		$dictionary = $this->getDictionary($namespace);
		if (!$dictionary) {
			throw new InvalidDictionaryException(sprintf(
				"Dictionary with language '%s' in namespace '%s' not found.",
				$this->currentLanguage->value,
				$namespace,
			));
		}

		$message = (string) $message;
		$translation = null;
		if ($message !== '') {
			try {
				$nodes = explode($this->configurator->delimiter, $message);
				if (str_starts_with($nodes[0], self::ForcedNamespaceSymbol)) {
					$forcedNamespace = substr((string) array_shift($nodes), strlen(self::ForcedNamespaceSymbol));
					$forcedDictionary = $this->getDictionary($forcedNamespace);
					if ($forcedDictionary) {
						$dictionary = $forcedDictionary;
					} else {
						$this->logger->log(sprintf(
							"Dictionary with language '%s' in namespace '%s' not found.",
							$this->currentLanguage->value,
							$forcedNamespace,
						));
						$nodes = null;
					}
				}

				$translation = $nodes !== null ? $this->lookup($dictionary, $nodes, $parameters) : null;
				if ($translation === null) {
					$this->logger->log(sprintf("Translation '%s' not found in dictionary '%s'", $message, $dictionary->filePath));
				}

			} catch (InvalidArgumentException $e) {
				$this->logger->log($e->getMessage());
			}
		}

		if ($this->configurator->debugMode) {
			$this->debug($message, $translation, $dictionary);
		}

		return $translation ?? $message;
	}


	public function getNamespace(): string
	{
		return $this->namespace;
	}


	public function getLanguage(): string
	{
		return (string) $this->currentLanguage->value;
	}


	public function getCurrentLanguage(): SupportedLanguages
	{
		return $this->currentLanguage;
	}


	public function getFallbackLanguage(): ?SupportedLanguages
	{
		return $this->fallback;
	}


	public function getDelimiter(): string
	{
		return $this->configurator->delimiter;
	}


	/**
	 * @return array<string|mixed>
	 */
	public function getDebugger(): array
	{
		return $this->debugger;
	}


	private function getDictionary(string $namespace): ?Dictionary
	{
		if (
			$this->dictionary
			&& $this->dictionary->namespace === $namespace
			&& $this->dictionary->language === (string) $this->currentLanguage->value
		) {
			return $this->dictionary;
		}

		return $this->repository->getBy($namespace, $this->currentLanguage);
	}


	/**
	 * @param array<string> $nodes
	 * @param array<mixed> $parameters
	 */
	private function lookup(Dictionary $dictionary, array $nodes, array $parameters): ?string
	{
		$translation = $dictionary->getByNodes($nodes, $parameters);
		if ($translation !== null || !$this->fallback) {
			return $translation;
		}

		$fallbackDictionary = $this->repository->getBy($dictionary->namespace, $this->fallback);
		$translation = $fallbackDictionary?->getByNodes($nodes, $parameters);
		if ($fallbackDictionary && $translation !== null) {
			$this->logger->log(sprintf(
				"Translation '%s' not found in primary dictionary '%s' but found in fallback dictionary '%s'",
				implode($this->configurator->delimiter, $nodes),
				$dictionary->filePath,
				$fallbackDictionary->filePath,
			));
		}

		return $translation;
	}


	private function debug(string $message, ?string $translation, Dictionary $dictionary): void
	{
		$backtrace = [];
		foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5) as $level) {
			if (isset($level['file'])) {
				$backtrace[] = $this->repository->normalizePath($level['file']);
			}
		}

		$this->debugger[] = [
			'message' => $message,
			'translation' => $translation,
			'backtrace' => array_reverse($backtrace),
			'dictionary' => [
				'namespace' => $dictionary->namespace,
				'language' => $dictionary->language,
				'filePath' => $dictionary->filePath,
			],
		];
	}
}
