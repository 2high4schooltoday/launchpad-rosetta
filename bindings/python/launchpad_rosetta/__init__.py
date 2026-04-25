from __future__ import annotations

import ctypes
import json
import os
import sys
from enum import Enum
from pathlib import Path
from typing import Any


class RosettaError(RuntimeError):
    pass


class Gender(str, Enum):
    MASCULINE = "masculine"
    FEMININE = "feminine"
    NON_BINARY = "non-binary"


def _repo_root() -> Path:
    return Path(__file__).resolve().parents[3]


def _library_file_names() -> list[str]:
    if sys.platform == "darwin":
        return ["liblp_i18n.dylib"]
    if sys.platform.startswith("linux"):
        return ["liblp_i18n.so"]
    if os.name == "nt":
        return ["lp_i18n.dll", "liblp_i18n.dll"]
    raise RosettaError(f"unsupported platform: {sys.platform}")


def _candidate_library_paths() -> list[Path]:
    explicit = os.environ.get("LP_I18N_LIBRARY_PATH")
    candidates: list[Path] = []
    names = _library_file_names()
    if explicit:
        explicit_path = Path(explicit).expanduser()
        if explicit_path.is_dir():
            candidates.extend(explicit_path / name for name in names)
        else:
            candidates.append(explicit_path)
    root = _repo_root()
    for directory in (root / "target" / "release", root / "target" / "debug"):
        candidates.extend(directory / name for name in names)
    return candidates


def _load_library() -> ctypes.CDLL:
    for candidate in _candidate_library_paths():
        if candidate.exists():
            return ctypes.CDLL(str(candidate))
    searched = "\n".join(str(path) for path in _candidate_library_paths())
    raise RosettaError(
        "unable to locate the Launchpad Rosetta native library. Build it with `cargo build` "
        "or set LP_I18N_LIBRARY_PATH.\n"
        f"Searched:\n{searched}"
    )


_LIB = _load_library()

_LIB.lp_i18n_catalog_builder_new.restype = ctypes.c_void_p
_LIB.lp_i18n_catalog_builder_free.argtypes = [ctypes.c_void_p]
_LIB.lp_i18n_catalog_builder_add_rosetta_str.argtypes = [
    ctypes.c_void_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
]
_LIB.lp_i18n_catalog_builder_add_rosetta_str.restype = ctypes.c_bool
_LIB.lp_i18n_catalog_builder_add_json_compat_str.argtypes = [
    ctypes.c_void_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
]
_LIB.lp_i18n_catalog_builder_add_json_compat_str.restype = ctypes.c_bool
_LIB.lp_i18n_catalog_builder_build.argtypes = [ctypes.c_void_p]
_LIB.lp_i18n_catalog_builder_build.restype = ctypes.c_void_p
_LIB.lp_i18n_catalog_free.argtypes = [ctypes.c_void_p]
_LIB.lp_i18n_catalog_has.argtypes = [
    ctypes.c_void_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
]
_LIB.lp_i18n_catalog_has.restype = ctypes.c_bool
_LIB.lp_i18n_catalog_text.argtypes = [
    ctypes.c_void_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
]
_LIB.lp_i18n_catalog_text.restype = ctypes.c_void_p
_LIB.lp_i18n_catalog_format.argtypes = [
    ctypes.c_void_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
    ctypes.c_char_p,
]
_LIB.lp_i18n_catalog_format.restype = ctypes.c_void_p
_LIB.lp_i18n_catalog_bundle_locales_json.argtypes = [ctypes.c_void_p, ctypes.c_char_p]
_LIB.lp_i18n_catalog_bundle_locales_json.restype = ctypes.c_void_p
_LIB.lp_i18n_locale_endonym.argtypes = [ctypes.c_char_p]
_LIB.lp_i18n_locale_endonym.restype = ctypes.c_void_p
_LIB.lp_i18n_locale_english_name.argtypes = [ctypes.c_char_p]
_LIB.lp_i18n_locale_english_name.restype = ctypes.c_void_p
_LIB.lp_i18n_last_error_message.restype = ctypes.c_void_p
_LIB.lp_i18n_string_free.argtypes = [ctypes.c_void_p]


def _encode(value: str) -> bytes:
    return value.encode("utf-8")


def _native_string(pointer: int | None) -> str:
    if not pointer:
        raise RosettaError(_last_error_message())
    try:
        return ctypes.string_at(pointer).decode("utf-8")
    finally:
        _LIB.lp_i18n_string_free(pointer)


def _last_error_message() -> str:
    pointer = _LIB.lp_i18n_last_error_message()
    if not pointer:
        return "native lp_i18n call failed"
    try:
        return ctypes.string_at(pointer).decode("utf-8")
    finally:
        _LIB.lp_i18n_string_free(pointer)


def _expect_success(ok: bool) -> None:
    if not ok:
        raise RosettaError(_last_error_message())


class Args:
    def __init__(self) -> None:
        self._values: dict[str, dict[str, Any]] = {}

    def text(self, name: str, value: str) -> "Args":
        self._values[name] = {"type": "text", "value": value}
        return self

    def cardinal(self, name: str, value: int) -> "Args":
        self._values[name] = {"type": "cardinal", "value": int(value)}
        return self

    def ordinal(self, name: str, value: int) -> "Args":
        self._values[name] = {"type": "ordinal", "value": int(value)}
        return self

    def gender(self, name: str, value: Gender | str) -> "Args":
        actual = value.value if isinstance(value, Gender) else str(value)
        self._values[name] = {"type": "gender", "value": actual}
        return self

    def select(self, name: str, value: str) -> "Args":
        self._values[name] = {"type": "select", "value": value}
        return self

    def list(self, name: str, value: list[str]) -> "Args":
        self._values[name] = {"type": "list", "value": list(value)}
        return self

    def to_json(self) -> str:
        return json.dumps(self._values, ensure_ascii=False)


class CatalogBuilder:
    def __init__(self) -> None:
        self._handle = _LIB.lp_i18n_catalog_builder_new()
        if not self._handle:
            raise RosettaError(_last_error_message())

    def add_rosetta_string(self, bundle: str, source_name: str, text: str) -> "CatalogBuilder":
        _expect_success(
            _LIB.lp_i18n_catalog_builder_add_rosetta_str(
                self._handle, _encode(bundle), _encode(source_name), _encode(text)
            )
        )
        return self

    def add_json_compat_string(
        self, bundle: str, locale: str, source_name: str, text: str
    ) -> "CatalogBuilder":
        _expect_success(
            _LIB.lp_i18n_catalog_builder_add_json_compat_str(
                self._handle,
                _encode(bundle),
                _encode(locale),
                _encode(source_name),
                _encode(text),
            )
        )
        return self

    def build(self) -> "Catalog":
        handle = _LIB.lp_i18n_catalog_builder_build(self._handle)
        self._handle = None
        if not handle:
            raise RosettaError(_last_error_message())
        return Catalog._from_handle(handle)

    def __del__(self) -> None:
        if getattr(self, "_handle", None):
            _LIB.lp_i18n_catalog_builder_free(self._handle)
            self._handle = None


class Catalog:
    def __init__(self) -> None:
        raise TypeError("use CatalogBuilder.build()")

    @classmethod
    def _from_handle(cls, handle: int) -> "Catalog":
        self = cls.__new__(cls)
        self._handle = handle
        return self

    def translator(self, locale: str) -> "Translator":
        return Translator(self, locale)

    def locale_context(self, locale: str, default_bundle: str) -> "LocaleContext":
        return LocaleContext(locale, self, default_bundle)

    def has(self, locale: str, bundle: str, key: str) -> bool:
        return bool(
            _LIB.lp_i18n_catalog_has(
                self._handle, _encode(locale), _encode(bundle), _encode(key)
            )
        )

    def text(self, locale: str, bundle: str, key: str) -> str:
        pointer = _LIB.lp_i18n_catalog_text(
            self._handle, _encode(locale), _encode(bundle), _encode(key)
        )
        return _native_string(pointer)

    def format(
        self, locale: str, bundle: str, key: str, args: Args | None = None
    ) -> str:
        args_json = args.to_json() if args is not None else ""
        pointer = _LIB.lp_i18n_catalog_format(
            self._handle,
            _encode(locale),
            _encode(bundle),
            _encode(key),
            _encode(args_json),
        )
        return _native_string(pointer)

    def bundle_locales(self, bundle: str) -> list[str]:
        raw = _native_string(
            _LIB.lp_i18n_catalog_bundle_locales_json(self._handle, _encode(bundle))
        )
        return list(json.loads(raw))

    def __del__(self) -> None:
        if getattr(self, "_handle", None):
            _LIB.lp_i18n_catalog_free(self._handle)
            self._handle = None


class Translator:
    def __init__(self, catalog: Catalog, locale: str) -> None:
        self._catalog = catalog
        self._locale = locale

    @property
    def locale(self) -> str:
        return self._locale

    def has(self, bundle: str, key: str) -> bool:
        return self._catalog.has(self._locale, bundle, key)

    def text(self, bundle: str, key: str) -> str:
        return self._catalog.text(self._locale, bundle, key)

    def format(self, bundle: str, key: str, args: Args | None = None) -> str:
        return self._catalog.format(self._locale, bundle, key, args)


class LocaleContext:
    def __init__(self, locale: str, catalog: Catalog, default_bundle: str) -> None:
        self._locale = locale
        self._catalog = catalog
        self._default_bundle = default_bundle

    @property
    def locale(self) -> str:
        return self._locale

    @property
    def default_bundle(self) -> str:
        return self._default_bundle

    def with_locale(self, locale: str) -> "LocaleContext":
        return LocaleContext(locale, self._catalog, self._default_bundle)

    def text(self, key: str) -> str:
        try:
            return self._catalog.text(self._locale, self._default_bundle, key)
        except RosettaError:
            return key

    def format(self, key: str, args: Args | None = None) -> str:
        try:
            return self._catalog.format(self._locale, self._default_bundle, key, args)
        except RosettaError:
            return key

    def bundle_text(self, bundle: str, key: str) -> str:
        try:
            return self._catalog.text(self._locale, bundle, key)
        except RosettaError:
            return key

    def bundle_format(self, bundle: str, key: str, args: Args | None = None) -> str:
        try:
            return self._catalog.format(self._locale, bundle, key, args)
        except RosettaError:
            return key

    def bundle_locales(self, bundle: str) -> list[str]:
        return self._catalog.bundle_locales(bundle)


def locale_endonym(locale: str) -> str:
    return _native_string(_LIB.lp_i18n_locale_endonym(_encode(locale)))


def locale_english_name(locale: str) -> str:
    return _native_string(_LIB.lp_i18n_locale_english_name(_encode(locale)))


__all__ = [
    "Args",
    "Catalog",
    "CatalogBuilder",
    "Gender",
    "LocaleContext",
    "RosettaError",
    "Translator",
    "locale_endonym",
    "locale_english_name",
]
