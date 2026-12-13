<?php declare(strict_types=1);

namespace Tests\Resources;

use Flexsyscz\Localization\Translations\NamespaceAttribute;
use Flexsyscz\Localization\Translations\SkipInvalidNamespaceAttribute;
use Flexsyscz\Localization\Translations\TranslatedComponent;


#[NamespaceAttribute('strictNS')]
#[SkipInvalidNamespaceAttribute(false)]
class StrictTestComponent
{
	use TranslatedComponent;
}
