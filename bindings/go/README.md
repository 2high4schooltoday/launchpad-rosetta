# Launchpad Rosetta for Go

This package exposes the Launchpad Rosetta native library through a Go wrapper backed by `purego`.

The binding looks for the native library in:

1. `LP_I18N_LIBRARY_PATH`
2. `target/release`
3. `target/debug`

From the repository root you can run:

```bash
cargo build
cd bindings/go
go test ./...
```
