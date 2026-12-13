<?php declare(strict_types=1);

namespace Flexsyscz\Localization\Translations;


interface SupportedLanguages extends \BackedEnum
{
	function getShortCode(): string;

	function getDescription(): string;
}
