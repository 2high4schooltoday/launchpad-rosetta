# Launchpad Rosetta for PHP

This package exposes the Launchpad Rosetta native library through PHP FFI.

For the Rosetta file format itself, see [`../../docs/grammar.md`](../../docs/grammar.md).

Requirements:

- PHP 8.1+
- `ffi.enable=1`
- a built `lp_i18n` shared library

## Setup

From the repository root:

```bash
cargo build
```

The binding looks for the native library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

## Example

```php
<?php

require 'bindings/php/src/LaunchpadRosetta.php';

use Launchpad\Rosetta\Args;
use Launchpad\Rosetta\CatalogBuilder;

$source = <<<'LPR'
--- launchpad-rosetta 1
locale: en
plural-rule: one other

hello = Hello, {name}!
LPR;

$catalog = (new CatalogBuilder())
    ->addRosettaString('project', 'en.lpr', $source)
    ->build();

$translator = $catalog->translator('en');
echo $translator->format('project', 'hello', (new Args())->text('name', 'World'));
```

Run PHP examples and tests with:

```bash
php -d ffi.enable=1 your-script.php
```

## Notes

- `Translator` is strict and raises `RosettaError` on missing keys
- `LocaleContext` is the convenience wrapper and falls back to the key
- `Args` preserves explicit types such as cardinal, ordinal, gender, select, and list
- use `Args.select(...)` for named selector sets such as pronouns, titles, and agreement classes declared with `select(name)` in Rosetta source
- gender arguments use the Rosetta labels `masculine`, `feminine`, and `non-binary`

## Testing

From the repository root:

```bash
php -l bindings/php/src/LaunchpadRosetta.php
php -l bindings/php/tests/basic.php
php -d ffi.enable=1 bindings/php/tests/basic.php
```
