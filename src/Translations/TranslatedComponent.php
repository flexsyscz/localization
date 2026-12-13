<?php declare(strict_types=1);

namespace Flexsyscz\Localization\Translations;

use Flexsyscz\Localization\Exceptions\InvalidNamespaceException;
use Flexsyscz\Localization\Exceptions\InvalidStateException;
use ReflectionClass;


trait TranslatedComponent
{
	protected TranslatorNamespace $translatorNamespace;
	private ReflectionClass $reflection;


	public function injectTranslator(TranslatorNamespaceFactory $factory): void
	{
		$this->reflection ??= new ReflectionClass($this);
		$dir = dirname((string) ($this->reflection->getFileName())) . DIRECTORY_SEPARATOR . $factory->getTranslationsDirName();
		if (!is_dir($dir)) {
			throw new InvalidStateException(sprintf("Directory '%s' not found in '%s'.", $factory->getTranslationsDirName(), $dir));
		}

		$namespace = $this->ns();
		$translatorNamespace = $factory->create($namespace);

		try {
			$translatorNamespace->repository->add($dir, $namespace);
		} catch (InvalidNamespaceException $e) {
			$skip = $this->reflection->getAttributes(SkipInvalidNamespaceAttribute::class)[0] ?? null;
			if (!$skip || !$skip->newInstance()->enabled) {
				throw $e;
			}
		}

		$this->translatorNamespace = $translatorNamespace;
	}


	public function ns(?string $name = null): string
	{
		$this->reflection ??= new ReflectionClass($this);
		$attribute = $this->reflection->getAttributes(NamespaceAttribute::class)[0] ?? null;
		$ns = $attribute ? $attribute->newInstance()->name : $this->reflection->getName();

		return $name !== null && $name !== ''
			? sprintf('!%s%s%s', $ns, $this->translatorNamespace->configurator->delimiter, $name)
			: $ns;
	}


	public function translate(string $message, bool $fullyQualifiedNamespace = false, ...$parameters): string
	{
		if ($fullyQualifiedNamespace) {
			$message = $this->ns($message);
		}

		return $this->translatorNamespace->translate($message, ...$parameters);
	}
}
