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

## Core Features

- Rosetta document parsing for `.lpr` locale files
- bundle and locale catalogs
- selector-based formatting for cardinal, ordinal, gender, and custom select values
- locale fallback resolution
- a small runtime formatting API for translating keys with arguments
- flat JSON compatibility catalogs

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
    locale.bundle_format("project", "hello", Args::new().text("name", "world")),
    "Hello, world!"
);
# Ok::<(), anyhow::Error>(())
```

## Native ABI

The Rust crate now also builds:

- `cdylib` for runtime-loaded bindings
- `staticlib` for native embedding

Build the native library with:

```bash
cargo build
```

The generated artifacts land in `target/debug` or `target/release`, and the bindings search those directories by default. You can override the lookup with `LP_I18N_LIBRARY_PATH`.

## Bindings

Each binding mirrors the same high-level model:

- `CatalogBuilder`
- `Catalog`
- `Translator`
- `LocaleContext`
- `Args`

See the binding-specific READMEs for usage and test commands:

- [`bindings/javascript/README.md`](bindings/javascript/README.md)
- [`bindings/python/README.md`](bindings/python/README.md)
- [`bindings/php/README.md`](bindings/php/README.md)
- [`bindings/go/README.md`](bindings/go/README.md)

## Relationship To Launchpad

Launchpad consumes this crate from a sibling checkout, but Launchpad-specific locale files and bundle helpers live in the Launchpad repository, not in this crate. This repository contains only the reusable Rosetta engine and its native bindings.
