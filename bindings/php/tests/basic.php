<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/LaunchpadRosetta.php';

use Launchpad\Rosetta\Args;
use Launchpad\Rosetta\CatalogBuilder;
use Launchpad\Rosetta\Gender;
use Launchpad\Rosetta\Rosetta;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$sample = <<<'LPR'
--- launchpad-rosetta 1
locale: en
plural-rule: one other
selector-set: pronouns = he-him, she-her, they-them, ze-zir, xe-xem

hello = Hello, {name}!
plain = Welcome

invite
  {host, count: cardinal, role: select}
  | one + admin = {host} invited one admin
  | one + * = {host} invited one person
  | other + admin = {host} invited {count} admins
  | other + * = {host} invited {count} people
  | * + * = {host} invited {count} people

reply
  {pronouns: select(pronouns)}
  | he-him = He replied
  | she-her = She replied
  | they-them = They replied
  | ze-zir = Ze replied
  | xe-xem = Xe replied
  | * = They replied
LPR;

$catalog = (new CatalogBuilder())
    ->addRosettaString('project', 'sample.lpr', $sample)
    ->addJsonCompatString('legacy', 'en', 'legacy.json', '{"farewell":"Bye"}')
    ->build();

$translator = $catalog->translator('en-US');
expect(
    $translator->format('project', 'hello', (new Args())->text('name', 'World')) === 'Hello, World!',
    'translator text formatting failed'
);
expect(
    $translator->format(
        'project',
        'invite',
        (new Args())
            ->text('host', 'Launchpad')
            ->cardinal('count', 4)
            ->select('role', 'admin')
    ) === 'Launchpad invited 4 admins',
    'selector formatting failed'
);
expect(
    $translator->format(
        'project',
        'reply',
        (new Args())->select('pronouns', 'xe-xem')
    ) === 'Xe replied',
    'pronoun selector formatting failed'
);
expect($translator->text('legacy', 'farewell') === 'Bye', 'json compat loading failed');

$locale = $catalog->localeContext('en', 'project');
expect($locale->text('plain') === 'Welcome', 'locale context text failed');
expect($locale->text('missing') === 'missing', 'locale context key fallback failed');
expect(
    $locale->format('hello', (new Args())->text('name', 'Quentin')) === 'Hello, Quentin!',
    'locale context format failed'
);

$locales = $catalog->bundleLocales('project');
sort($locales);
expect($locales === ['en'], 'bundle locales list failed');

expect(Rosetta::localeEnglishName('ru') === 'Russian', 'english locale helper failed');
expect(Rosetta::localeEndonym('de') === 'Deutsch', 'endonym helper failed');
expect(Gender::NON_BINARY === 'non-binary', 'gender constants changed');

fwrite(STDOUT, "php binding tests passed\n");
