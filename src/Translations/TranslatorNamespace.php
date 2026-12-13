<?php declare(strict_types=1);

namespace Flexsyscz\Localization\Translations;

use Flexsyscz\Localization\Exceptions\InvalidStateException;
use Nette\Localization;


final class TranslatorNamespace implements Localization\Translator
{
	public function __construct(
		public readonly string $namespace,
		public readonly Configurator $configurator,
		public readonly Translator $translator,
		public readonly Repository $repository,
	) {
	}


	/**
	 * @param string|\Stringable $message
	 * @param mixed ...$parameters
	 */
	public function translate($message, ...$parameters): string
	{
		if (!$this->repository->getBy($this->namespace, $this->translator->getCurrentLanguage())) {
			throw new InvalidStateException(sprintf(
				"Dictionary with language '%s' in namespace '%s' not found.",
				$this->translator->getLanguage(),
				$this->namespace,
			));
		}

		return $this->translator->translateIn($this->namespace, $message, ...$parameters);
	}
}
