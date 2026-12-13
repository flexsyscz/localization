<?php

declare(strict_types=1);

namespace Tests\Utils;

use Flexsyscz\Localization\CharsetConverter;
use Flexsyscz\Localization\Exceptions\InvalidCharsetException;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


// default charsets (utf-8 -> windows-1250)
Assert::same("\x9Elu\x9Dou\xE8k\xFD", CharsetConverter::convert('žluťoučký', transliteration: false));
Assert::same("\x9Elu\x9Dou\xE8k\xFD", CharsetConverter::convert('žluťoučký'));

// charset names are case-insensitive
Assert::same("\x9E", CharsetConverter::convert('ž', 'UTF-8', 'Windows-1250'));

// arrays
Assert::same(["\x9E", 'a'], CharsetConverter::convert(['ž', 'a']));

// round trip
Assert::same('žluťoučký', CharsetConverter::convert("\x9Elu\x9Dou\xE8k\xFD", 'windows-1250', 'utf-8'));

Assert::exception(
	fn() => CharsetConverter::convert('a', 'bogus'),
	InvalidCharsetException::class,
	'Invalid charset: bogus',
);

Assert::exception(
	fn() => CharsetConverter::convert('a', 'utf-8', ''),
	InvalidCharsetException::class,
);
