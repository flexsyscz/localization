<?php declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Resources/SupportedLanguages.php';
require __DIR__ . '/Resources/NamedTestComponent.php';
require __DIR__ . '/Resources/SkippingTestComponent.php';
require __DIR__ . '/Resources/StrictTestComponent.php';
require __DIR__ . '/Resources/TestComponent.php';

Tester\Environment::setup();
date_default_timezone_set('Europe/Prague');
