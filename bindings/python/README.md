# Launchpad Rosetta for Python

This package exposes the Launchpad Rosetta native library through a small Pythonic wrapper.

For the Rosetta file format itself, see [`../../docs/grammar.md`](../../docs/grammar.md).

## Requirements

- Python 3.9+
- a built `lp_i18n` shared library

The binding looks for the native `lp_i18n` shared library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

## Setup

From the repository root:

```bash
cargo build
export PYTHONPATH=bindings/python
```

## Example

```python
from launchpad_rosetta import Args, CatalogBuilder

source = """--- launchpad-rosetta 1
locale: en
plural-rule: one other

hello = Hello, {name}!
"""

catalog = (
    CatalogBuilder()
    .add_rosetta_string("project", "en.lpr", source)
    .build()
)

translator = catalog.translator("en")
print(translator.format("project", "hello", Args().text("name", "World")))
```

## Notes

- `CatalogBuilder.add_rosetta_string(...)` loads Rosetta source text directly
- `CatalogBuilder.add_json_compat_string(...)` loads a flat JSON translation object
- `Catalog.text(...)` and `Catalog.format(...)` are strict
- `LocaleContext.text(...)` and `LocaleContext.format(...)` fall back to the key on failure
- use `Args.select(...)` for named selector sets such as pronouns, titles, and agreement classes declared with `select(name)` in Rosetta source
- gender arguments use the Rosetta labels `masculine`, `feminine`, and `non-binary`

## Testing

From the repository root:

```bash
cargo build
python3 -m unittest discover -s bindings/python/tests
```
