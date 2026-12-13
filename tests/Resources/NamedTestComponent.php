<?php declare(strict_types=1);

namespace Tests\Resources;

use Flexsyscz\Localization\Translations\NamespaceAttribute;
use Flexsyscz\Localization\Translations\TranslatedComponent;


#[NamespaceAttribute(name: 'namedNS')]
class NamedTestComponent
{
	use TranslatedComponent;

	public function print(): string
	{
		return $this->translate('message');
	}
}
