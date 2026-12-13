<?php

declare(strict_types=1);

namespace Flexsyscz\Localization;

use Flexsyscz\Localization\Exceptions\InvalidCharsetException;


class CharsetConverter
{
	/**
	 * @param string|array<string> $input
	 * @param string $charsetFrom
	 * @param string $charsetTo
	 * @param bool $transliteration
	 * @return false|string|array<false|string>
	 */
	public static function convert(
		string|array $input,
		string $charsetFrom = 'utf-8',
		string $charsetTo = 'windows-1250',
		bool $transliteration = true,
	): string|array|false {
		self::validateCharset($charsetFrom);
		self::validateCharset($charsetTo);

		if ($transliteration) {
			$charsetTo = "{$charsetTo}//TRANSLIT";
		}

		if (is_array($input)) {
			return array_map(fn($value) => iconv($charsetFrom, $charsetTo, (string) $value) ?: $value, $input);
		}

		return iconv($charsetFrom, $charsetTo, $input);
	}


	private static function validateCharset(string $charset): void
	{
		// validated by iconv itself, which performs the conversion (mbstring does not know e.g. windows-1250)
		if ($charset === '' || @iconv($charset, $charset, '') === false) {
			throw new InvalidCharsetException("Invalid charset: $charset");
		}
	}
}
