# Launchpad Rosetta

`lp_i18n` is the Rosetta localization engine extracted from the Launchpad workspace so it can be reused by other Rust projects.

## What It Provides

- Rosetta document parsing for `.lpr` locale files
- bundle and locale catalogs
- selector-based formatting for cardinal, ordinal, gender, and custom select values
- locale fallback resolution
- a small runtime formatting API for translating keys with arguments

## Using It

Add the crate as a dependency and load one or more Rosetta documents into a catalog:

```toml
[dependencies]
lp_i18n = { git = "https://github.com/2high4schooltoday/launchpad-rosetta.git" }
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

## Relationship To Launchpad

Launchpad consumes this crate as a Git dependency, but Launchpad-specific locale files and bundle helpers live in the Launchpad repository, not in this crate. This repository contains only the reusable Rosetta engine.
