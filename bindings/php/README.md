# Launchpad Rosetta for PHP

This package exposes the Launchpad Rosetta native library through PHP FFI.

Requirements:

- PHP 8.1+
- `ffi.enable=1`
- a built `lp_i18n` shared library

The binding looks for the native library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`
