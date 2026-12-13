<?php

declare(strict_types=1);

namespace Tests\Translator;

use Flexsyscz\FileSystem\Directories\AppDirectory;
use Flexsyscz\FileSystem\Directories\DocumentRoot;
use Flexsyscz\Localization;
use Flexsyscz\Localization\Translations\Configurator;
use Flexsyscz\Localization\Translations\Repository;
use Flexsyscz\Localization\Translations\Translator;
use Nette\Utils\FileSystem;
use Nette\Utils\Html;
use Tester\Assert;
use Tester\TestCase;
use Tests\Resources\SupportedLanguages;
use Tracy\Logger;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class EdgeCasesTest extends TestCase
{
	private string $logDir;


	public function setUp(): void
	{
		$this->logDir = __DIR__ . '/../log/' . getmypid();
		FileSystem::createDir($this->logDir);
	}


	public function tearDown(): void
	{
		FileSystem::delete($this->logDir);
	}


	/**
	 * @return array{Configurator, Repository, Translator}
	 */
	private function create(string $followSymbol = '@'): array
	{
		$documentRoot = new DocumentRoot(__DIR__ . '/../../');
		$appDir = new AppDirectory(__DIR__ . '/../../', $documentRoot);
		$configurator = new Configurator($appDir, SupportedLanguages::Czech, debugMode: true, logging: true, followSymbol: $followSymbol);
		$logger = new Localization\Translations\Logger($configurator, new Logger($this->logDir));
		$repository = new Repository($configurator, $logger);
		$translator = new Translator($configurator, $repository, $logger);

		return [$configurator, $repository, $translator];
	}


	private function createLoaded(string $followSymbol = '@'): Translator
	{
		[, $repository, $translator] = $this->create($followSymbol);
		$repository->add(__DIR__ . '/fixtures.edgeCases');
		$repository->add(__DIR__ . '/fixtures.edgeCasesOther', 'other');
		$translator->setLanguage(SupportedLanguages::Czech);

		return $translator;
	}


	public function testGetDelimiter(): void
	{
		$translator = $this->createLoaded();
		Assert::same('.', $translator->getDelimiter());
		Assert::same('.', $translator->delimiter);
	}


	public function testFalsyTranslations(): void
	{
		$translator = $this->createLoaded();
		Assert::same('0', $translator->translate('zero'));
		Assert::same('', $translator->translate('emptyString'));
	}


	public function testNumericNodes(): void
	{
		$translator = $this->createLoaded();
		Assert::same('první', $translator->translate('list.0'));
		Assert::same('druhý', $translator->translate('list.1'));
		Assert::same('nula', $translator->translate('numbered.0'));
		Assert::same('jedna', $translator->translate('numbered.1'));
	}


	public function testEmptySubtreeDoesNotRestartFromRoot(): void
	{
		$translator = $this->createLoaded();
		Assert::same('emptySubtree.hello', $translator->translate('emptySubtree.hello'));
	}


	public function testFollowSymbolIsEscaped(): void
	{
		$translator = $this->createLoaded('$');
		Assert::same('druhý', $translator->translate('followDollar'));
	}


	public function testFindAllWithoutDictionaries(): void
	{
		[, $repository] = $this->create();
		Assert::same([], $repository->findAll());
	}


	public function testFormattingErrorsAreHandled(): void
	{
		$translator = $this->createLoaded();
		Assert::same('Hotovo na 100 % (x)', $translator->translate('percent', 'x'));

		// too few arguments for the format
		Assert::same('two', $translator->translate('two', 'x'));
		Assert::same('x a y', $translator->translate('two', 'x', 'y'));
		Assert::same('5 položek', $translator->translate('nested.plural', 5));

		// invalid plural keys must not throw TypeError
		Assert::same('nested.plural', $translator->translate('nested.plural', [1]));
		Assert::same('1.5 položek', $translator->translate('nested.plural', 1.5));
		Assert::same('list', $translator->translate('list', null));

		// plural key pointing to a subtree
		Assert::same('nested', $translator->translate('nested', 'plural'));
	}


	public function testFallbackIsNotSetToSameLanguage(): void
	{
		$translator = $this->createLoaded();
		Assert::same('onlyEnglish', $translator->translate('onlyEnglish'));

		$translator->setLanguage(SupportedLanguages::Czech, SupportedLanguages::English);
		Assert::same('English only', $translator->translate('onlyEnglish'));

		$translator->setLanguage(SupportedLanguages::English);
		Assert::same('onlyCzech', $translator->translate('onlyCzech'));
	}


	public function testSetLanguageFailureKeepsState(): void
	{
		$translator = $this->createLoaded();
		Assert::exception(
			fn() => $translator->setLanguage(SupportedLanguages::Slovak),
			Localization\Exceptions\InvalidDictionaryException::class,
		);
		Assert::same('cs_CZ', $translator->getLanguage());
		Assert::same('Ahoj', $translator->translate('hello'));
	}


	public function testStringableMessage(): void
	{
		$translator = $this->createLoaded();
		$message = new class implements \Stringable {
			public function __toString(): string
			{
				return 'hello';
			}
		};

		Assert::same('Ahoj', $translator->translate($message));
		Assert::same('<b>hello</b>', $translator->translate(Html::el('b')->setText('hello')));
	}


	public function testForcedNamespaceDoesNotChangeState(): void
	{
		$translator = $this->createLoaded();
		Assert::same('Jiný namespace', $translator->translate('!other.other'));
		Assert::same('default', $translator->getNamespace());
		Assert::same('Ahoj', $translator->translate('hello'));
	}


	public function testMissingForcedNamespace(): void
	{
		$translator = $this->createLoaded();
		Assert::same('!missing.hello', $translator->translate('!missing.hello'));
	}


	public function testTranslateIn(): void
	{
		$translator = $this->createLoaded();
		Assert::same('Jiný namespace', $translator->translateIn('other', 'other'));
		Assert::same('default', $translator->getNamespace());

		$translator->setLanguage(SupportedLanguages::English);
		Assert::same('Other namespace', $translator->translateIn('other', 'other'));
		Assert::same(SupportedLanguages::English, $translator->getCurrentLanguage());

		Assert::exception(
			fn() => $translator->translateIn('missing', 'hello'),
			Localization\Exceptions\InvalidDictionaryException::class,
		);
	}


	public function testFallbackInForcedNamespace(): void
	{
		$translator = $this->createLoaded();
		$translator->setLanguage(SupportedLanguages::English, SupportedLanguages::Czech);
		Assert::same(SupportedLanguages::Czech, $translator->getFallbackLanguage());
		Assert::same('Jen česky', $translator->translate('onlyCzech'));
	}


	public function testDirectoryNamedAsLanguageIsSkipped(): void
	{
		[, $repository] = $this->create();
		$repository->add(__DIR__ . '/fixtures.edgeCasesOther', 'other');
		Assert::null($repository->getBy('other', SupportedLanguages::Slovak));
		Assert::notNull($repository->getBy('other', SupportedLanguages::Czech));
	}


	public function testBrokenDictionaryDoesNotRegisterNamespace(): void
	{
		[, $repository] = $this->create();
		Assert::exception(
			fn() => $repository->add(__DIR__ . '/fixtures.broken', 'broken'),
			\Nette\Neon\Exception::class,
		);
		Assert::false($repository->has('broken'));
	}
}

(new EdgeCasesTest)->run();
