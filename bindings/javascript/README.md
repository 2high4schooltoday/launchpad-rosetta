# Launchpad Rosetta for JavaScript

This package exposes the Launchpad Rosetta native library to Node.js.

The binding looks for the native `lp_i18n` shared library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

From the repository root you can run:

```bash
cd bindings/javascript
npm install
npm test
```
