# Launchpad Rosetta for Python

This package exposes the Launchpad Rosetta native library through a small Pythonic wrapper.

The binding looks for the native `lp_i18n` shared library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

From the repository root you can run:

```bash
cargo build
python3 -m unittest discover -s bindings/python/tests
```
