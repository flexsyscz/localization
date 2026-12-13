<?php declare(strict_types=1);

namespace Flexsyscz\Localization\Translations;

use Flexsyscz\Localization\Exceptions\InvalidNodeValueException;
use Flexsyscz\Localization\Exceptions\InvalidStateException;


class Dictionary
{
	private int $followings = 0;

	/** @var array<mixed> */
	private array $data = [];


	public function __construct(
		private readonly Configurator $configurator,
		public readonly string $namespace,
		public readonly string $language,
		public readonly string $filePath,
	) {
	}


	/**
	 * @param array<mixed> $data
	 * @return $this
	 */
	public function setData(array $data): self
	{
		$this->data = $data;

		return $this;
	}


	/**
	 * @param array<string> $nodes
	 * @param array<string|int|mixed> $parameters
	 * @param array<mixed>|null $entryPoint
	 */
	public function getByNodes(array $nodes, array $parameters, ?array $entryPoint = null): ?string
	{
		if ($this->followings > $this->configurator->maxFollowings) {
			throw new InvalidStateException(sprintf('Max. followings limit exceeded: %s', var_export($nodes, true)));
		}

		if ($entryPoint === null) {
			$this->followings = 0;
			$entryPoint = $this->data;
		}

		$node = array_shift($nodes);
		if ($node !== null) {
			if (isset($entryPoint[$node])) {
				$value = $entryPoint[$node];
				if (is_array($value)) {
					return $this->getByNodes($nodes, $parameters, $value);

				} elseif (is_string($value)) {
					if (str_starts_with($value, $this->configurator->followSymbol)) {
						$this->followings++;
						$followNodes = explode($this->configurator->delimiter, substr($value, strlen($this->configurator->followSymbol)));
						return $this->getByNodes($nodes ? array_merge($followNodes, $nodes) : $followNodes, $parameters, $this->data);
					}

					return $parameters
						? $this->format($value, $parameters)
						: $value;

				} elseif (is_int($value) || is_float($value)) {
					return $parameters
						? $this->format($value, $parameters)
						: (string) $value;

				} else {
					throw new InvalidNodeValueException(sprintf("Node value '%s' is not supported.", var_export($value, true)));
				}
			}
		} elseif ($parameters) {
			$key = $parameters[0];
			if ((is_int($key) || is_string($key)) && isset($entryPoint[$key])) {
				$parameters[0] = $entryPoint[$key];
				return $this->format(array_shift($parameters), $parameters);

			} elseif (isset($entryPoint[$this->configurator->placeholder])) {
				return $this->format($entryPoint[$this->configurator->placeholder], $parameters);
			}
		}

		$this->followings = 0;
		return null;
	}


	/**
	 * @param array<mixed> $parameters
	 */
	private function format(mixed $template, array $parameters): string
	{
		if (!is_string($template) && !is_int($template) && !is_float($template)) {
			throw new InvalidNodeValueException(sprintf("Node value '%s' cannot be used as a format.", var_export($template, true)));
		}

		$values = [];
		foreach ($parameters as $parameter) {
			if ($parameter instanceof \Stringable) {
				$values[] = (string) $parameter;
			} elseif ($parameter === null || is_scalar($parameter)) {
				$values[] = $parameter;
			} else {
				throw new InvalidNodeValueException(sprintf(
					"Unable to format '%s': parameter of type %s is not supported.",
					$template,
					get_debug_type($parameter),
				));
			}
		}

		try {
			return sprintf((string) $template, ...$values);
		} catch (\ValueError|\ArgumentCountError $e) {
			throw new InvalidNodeValueException(sprintf("Unable to format '%s': %s", $template, $e->getMessage()), previous: $e);
		}
	}
}
