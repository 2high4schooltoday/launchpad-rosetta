# Launchpad Rosetta

`lp_i18n` is the Rosetta localization engine extracted from the Launchpad workspace so it can be reused across Rust and other native language bindings.

## What This Repository Contains

- the core Rust crate in [`src/lib.rs`](src/lib.rs)
- a native C ABI in [`src/ffi.rs`](src/ffi.rs)
- a public C header in [`include/lp_i18n.h`](include/lp_i18n.h)
- language bindings in:
  - [`bindings/javascript`](bindings/javascript)
  - [`bindings/python`](bindings/python)
  - [`bindings/php`](bindings/php)
  - [`bindings/go`](bindings/go)
- extra documentation in:
  - [`docs/quickstart.md`](docs/quickstart.md)
  - [`docs/implementation.md`](docs/implementation.md)

## Core Features

- Rosetta document parsing for `.lpr` locale files
- bundle and locale catalogs
- selector-based formatting for cardinal, ordinal, gender, and custom select values
- locale fallback resolution
- a small runtime formatting API for translating keys with arguments
- flat JSON compatibility catalogs

## Quickstart

Build the native library first:

```bash
cargo build
```

This produces:

- `target/debug/liblp_i18n.dylib` on macOS
- `target/debug/liblp_i18n.so` on Linux
- `target/debug/lp_i18n.dll` on Windows

All non-Rust bindings look for the shared library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

If your project stores the compiled library somewhere else, point the bindings at it explicitly:

```bash
export LP_I18N_LIBRARY_PATH=/absolute/path/to/compiled/library/or/folder
```

## Rosetta Example

Rosetta locale files use a small text format:

```lpr
--- launchpad-rosetta 1
locale: en
plural-rule: one other

hello = Hello, {name}!

invite
  {host, count: cardinal, role: select}
  | one + admin = {host} invited one admin
  | one + * = {host} invited one person
  | other + admin = {host} invited {count} admins
  | other + * = {host} invited {count} people
  | * + * = {host} invited {count} people
```

You load one or more documents into a bundle, then translate by `bundle + key + locale`.

## Using It From Rust

```toml
[dependencies]
lp_i18n = { path = "/path/to/launchpad-rosetta" }
```

```rust
use lp_i18n::{Args, Catalog, LocaleContext};

let catalog = Catalog::builder()
    .add_rosetta_str(
        "project",
        "en.lpr",
        "--- launchpad-rosetta 1\nlocale: en\nplural-rule: one other\n\nhello = Hello, {name}!\n",
    )?
    .build()?;

let locale = LocaleContext::new("en", catalog, "project");
assert_eq!(
    locale.format("hello", Args::new().text("name", "world")),
    "Hello, world!"
);
# Ok::<(), anyhow::Error>(())
```

## Native ABI

The Rust crate also builds:

- `cdylib` for runtime-loaded bindings
- `staticlib` for native embedding

The native ABI exposes:

- catalog builder creation and destruction
- adding Rosetta documents from strings
- adding JSON compatibility documents from strings
- building a catalog
- text lookup and formatted lookup
- bundle locale listing
- locale helper functions
- last-error retrieval and string cleanup helpers

See [`include/lp_i18n.h`](include/lp_i18n.h) for the ABI surface and [`docs/quickstart.md`](docs/quickstart.md) for usage patterns.

## Binding Model

Each binding mirrors the same high-level model:

- `CatalogBuilder`: collects Rosetta or JSON-compat documents
- `Catalog`: immutable catalog used for translation
- `Translator`: locale-specific translator that returns errors on missing keys
- `LocaleContext`: convenience wrapper with a default bundle and key fallback behavior
- `Args`: typed formatting arguments

The common pattern is:

1. create a `CatalogBuilder`
2. add one or more locale documents
3. `build()` the catalog
4. create a `Translator` or `LocaleContext`
5. call `text(...)` or `format(...)`

## Binding-Specific Docs

- [`bindings/javascript/README.md`](bindings/javascript/README.md)
- [`bindings/python/README.md`](bindings/python/README.md)
- [`bindings/php/README.md`](bindings/php/README.md)
- [`bindings/go/README.md`](bindings/go/README.md)

## Testing

Repository-level verification commands:

```bash
cargo test
PYTHONPATH=bindings/python python3 -m unittest discover -s bindings/python/tests
cd bindings/go && go test ./...
cd bindings/javascript && npm install && npm test
php -d ffi.enable=1 bindings/php/tests/basic.php
```

## Relationship To Launchpad

Launchpad consumes this crate from a sibling checkout, but Launchpad-specific locale files and bundle helpers live in the Launchpad repository, not in this crate. This repository contains only the reusable Rosetta engine and its native bindings.
