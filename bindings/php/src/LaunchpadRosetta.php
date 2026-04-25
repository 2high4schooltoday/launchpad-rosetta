<?php

declare(strict_types=1);

namespace Launchpad\Rosetta;

use FFI;
use FFI\CData;
use RuntimeException;

final class RosettaError extends RuntimeException
{
}

final class Gender
{
    public const MASCULINE = 'masculine';
    public const FEMININE = 'feminine';
    public const NON_BINARY = 'non-binary';
}

final class Native
{
    private const HEADER = <<<'CDEF'
typedef _Bool bool;
typedef struct lp_i18n_catalog_builder lp_i18n_catalog_builder;
typedef struct lp_i18n_catalog lp_i18n_catalog;

lp_i18n_catalog_builder *lp_i18n_catalog_builder_new(void);
void lp_i18n_catalog_builder_free(lp_i18n_catalog_builder *builder);
bool lp_i18n_catalog_builder_add_rosetta_str(lp_i18n_catalog_builder *builder, const char *bundle, const char *source_name, const char *text);
bool lp_i18n_catalog_builder_add_json_compat_str(lp_i18n_catalog_builder *builder, const char *bundle, const char *locale, const char *source_name, const char *text);
lp_i18n_catalog *lp_i18n_catalog_builder_build(lp_i18n_catalog_builder *builder);

void lp_i18n_catalog_free(lp_i18n_catalog *catalog);
bool lp_i18n_catalog_has(const lp_i18n_catalog *catalog, const char *locale, const char *bundle, const char *key);
char *lp_i18n_catalog_text(const lp_i18n_catalog *catalog, const char *locale, const char *bundle, const char *key);
char *lp_i18n_catalog_format(const lp_i18n_catalog *catalog, const char *locale, const char *bundle, const char *key, const char *args_json);
char *lp_i18n_catalog_bundle_locales_json(const lp_i18n_catalog *catalog, const char *bundle);
char *lp_i18n_locale_endonym(const char *locale);
char *lp_i18n_locale_english_name(const char *locale);
char *lp_i18n_last_error_message(void);
void lp_i18n_string_free(char *value);
CDEF;

    private static ?FFI $ffi = null;

    public static function ffi(): FFI
    {
        if (self::$ffi instanceof FFI) {
            return self::$ffi;
        }
        if (!extension_loaded('FFI')) {
            throw new RosettaError('the PHP FFI extension is required');
        }
        self::$ffi = FFI::cdef(self::HEADER, self::libraryPath());
        return self::$ffi;
    }

    public static function libraryPath(): string
    {
        $explicit = getenv('LP_I18N_LIBRARY_PATH');
        $names = match (PHP_OS_FAMILY) {
            'Darwin' => ['liblp_i18n.dylib'],
            'Linux' => ['liblp_i18n.so'],
            'Windows' => ['lp_i18n.dll', 'liblp_i18n.dll'],
            default => throw new RosettaError('unsupported platform: ' . PHP_OS_FAMILY),
        };
        $candidates = [];
        if ($explicit !== false && $explicit !== '') {
            if (is_dir($explicit)) {
                foreach ($names as $name) {
                    $candidates[] = rtrim($explicit, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
                }
            } else {
                $candidates[] = $explicit;
            }
        }
        $root = dirname(__DIR__, 3);
        foreach (['release', 'debug'] as $directory) {
            foreach ($names as $name) {
                $candidates[] = $root . DIRECTORY_SEPARATOR . 'target' . DIRECTORY_SEPARATOR . $directory . DIRECTORY_SEPARATOR . $name;
            }
        }
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        throw new RosettaError(
            "unable to locate the Launchpad Rosetta native library. Build it with `cargo build` or set LP_I18N_LIBRARY_PATH.\n" .
            implode("\n", $candidates)
        );
    }

    public static function lastErrorMessage(): string
    {
        $pointer = self::ffi()->lp_i18n_last_error_message();
        if ($pointer === null || FFI::isNull($pointer)) {
            return 'native lp_i18n call failed';
        }
        try {
            return FFI::string($pointer);
        } finally {
            self::ffi()->lp_i18n_string_free($pointer);
        }
    }

    public static function expect(bool $ok): void
    {
        if (!$ok) {
            throw new RosettaError(self::lastErrorMessage());
        }
    }

    public static function string(?CData $pointer): string
    {
        if ($pointer === null || FFI::isNull($pointer)) {
            throw new RosettaError(self::lastErrorMessage());
        }
        try {
            return FFI::string($pointer);
        } finally {
            self::ffi()->lp_i18n_string_free($pointer);
        }
    }
}

final class Args
{
    /** @var array<string, array{type: string, value: mixed}> */
    private array $values = [];

    public function text(string $name, string $value): self
    {
        $this->values[$name] = ['type' => 'text', 'value' => $value];
        return $this;
    }

    public function cardinal(string $name, int $value): self
    {
        $this->values[$name] = ['type' => 'cardinal', 'value' => $value];
        return $this;
    }

    public function ordinal(string $name, int $value): self
    {
        $this->values[$name] = ['type' => 'ordinal', 'value' => $value];
        return $this;
    }

    public function gender(string $name, string $value): self
    {
        $this->values[$name] = ['type' => 'gender', 'value' => $value];
        return $this;
    }

    public function select(string $name, string $value): self
    {
        $this->values[$name] = ['type' => 'select', 'value' => $value];
        return $this;
    }

    /** @param list<string> $value */
    public function list(string $name, array $value): self
    {
        $this->values[$name] = ['type' => 'list', 'value' => array_values($value)];
        return $this;
    }

    public function toJson(): string
    {
        $json = json_encode($this->values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return $json;
    }
}

final class CatalogBuilder
{
    private ?CData $handle;

    public function __construct()
    {
        $this->handle = Native::ffi()->lp_i18n_catalog_builder_new();
        if ($this->handle === null || FFI::isNull($this->handle)) {
            throw new RosettaError(Native::lastErrorMessage());
        }
    }

    public function addRosettaString(string $bundle, string $sourceName, string $text): self
    {
        Native::expect((bool) Native::ffi()->lp_i18n_catalog_builder_add_rosetta_str(
            $this->requireHandle(),
            $bundle,
            $sourceName,
            $text
        ));
        return $this;
    }

    public function addJsonCompatString(string $bundle, string $locale, string $sourceName, string $text): self
    {
        Native::expect((bool) Native::ffi()->lp_i18n_catalog_builder_add_json_compat_str(
            $this->requireHandle(),
            $bundle,
            $locale,
            $sourceName,
            $text
        ));
        return $this;
    }

    public function build(): Catalog
    {
        $handle = Native::ffi()->lp_i18n_catalog_builder_build($this->requireHandle());
        $this->handle = null;
        if ($handle === null || FFI::isNull($handle)) {
            throw new RosettaError(Native::lastErrorMessage());
        }
        return new Catalog($handle);
    }

    public function __destruct()
    {
        if ($this->handle !== null && !FFI::isNull($this->handle)) {
            Native::ffi()->lp_i18n_catalog_builder_free($this->handle);
            $this->handle = null;
        }
    }

    private function requireHandle(): CData
    {
        if ($this->handle === null || FFI::isNull($this->handle)) {
            throw new RosettaError('catalog builder is closed');
        }
        return $this->handle;
    }
}

final class Catalog
{
    public function __construct(private ?CData $handle)
    {
    }

    public function translator(string $locale): Translator
    {
        return new Translator($this, $locale);
    }

    public function localeContext(string $locale, string $defaultBundle): LocaleContext
    {
        return new LocaleContext($locale, $this, $defaultBundle);
    }

    public function has(string $locale, string $bundle, string $key): bool
    {
        return (bool) Native::ffi()->lp_i18n_catalog_has($this->requireHandle(), $locale, $bundle, $key);
    }

    public function text(string $locale, string $bundle, string $key): string
    {
        return Native::string(Native::ffi()->lp_i18n_catalog_text($this->requireHandle(), $locale, $bundle, $key));
    }

    public function format(string $locale, string $bundle, string $key, ?Args $args = null): string
    {
        $payload = $args?->toJson() ?? '';
        return Native::string(Native::ffi()->lp_i18n_catalog_format($this->requireHandle(), $locale, $bundle, $key, $payload));
    }

    /** @return list<string> */
    public function bundleLocales(string $bundle): array
    {
        $raw = Native::string(Native::ffi()->lp_i18n_catalog_bundle_locales_json($this->requireHandle(), $bundle));
        /** @var list<string> $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        return $decoded;
    }

    public function __destruct()
    {
        if ($this->handle !== null && !FFI::isNull($this->handle)) {
            Native::ffi()->lp_i18n_catalog_free($this->handle);
            $this->handle = null;
        }
    }

    private function requireHandle(): CData
    {
        if ($this->handle === null || FFI::isNull($this->handle)) {
            throw new RosettaError('catalog is closed');
        }
        return $this->handle;
    }
}

final class Translator
{
    public function __construct(private Catalog $catalog, private string $locale)
    {
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function has(string $bundle, string $key): bool
    {
        return $this->catalog->has($this->locale, $bundle, $key);
    }

    public function text(string $bundle, string $key): string
    {
        return $this->catalog->text($this->locale, $bundle, $key);
    }

    public function format(string $bundle, string $key, ?Args $args = null): string
    {
        return $this->catalog->format($this->locale, $bundle, $key, $args);
    }
}

final class LocaleContext
{
    public function __construct(
        private string $locale,
        private Catalog $catalog,
        private string $defaultBundle
    ) {
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function defaultBundle(): string
    {
        return $this->defaultBundle;
    }

    public function withLocale(string $locale): self
    {
        return new self($locale, $this->catalog, $this->defaultBundle);
    }

    public function text(string $key): string
    {
        try {
            return $this->catalog->text($this->locale, $this->defaultBundle, $key);
        } catch (RosettaError) {
            return $key;
        }
    }

    public function format(string $key, ?Args $args = null): string
    {
        try {
            return $this->catalog->format($this->locale, $this->defaultBundle, $key, $args);
        } catch (RosettaError) {
            return $key;
        }
    }

    public function bundleText(string $bundle, string $key): string
    {
        try {
            return $this->catalog->text($this->locale, $bundle, $key);
        } catch (RosettaError) {
            return $key;
        }
    }

    public function bundleFormat(string $bundle, string $key, ?Args $args = null): string
    {
        try {
            return $this->catalog->format($this->locale, $bundle, $key, $args);
        } catch (RosettaError) {
            return $key;
        }
    }

    /** @return list<string> */
    public function bundleLocales(string $bundle): array
    {
        return $this->catalog->bundleLocales($bundle);
    }
}

final class Rosetta
{
    public static function localeEndonym(string $locale): string
    {
        return Native::string(Native::ffi()->lp_i18n_locale_endonym($locale));
    }

    public static function localeEnglishName(string $locale): string
    {
        return Native::string(Native::ffi()->lp_i18n_locale_english_name($locale));
    }
}
