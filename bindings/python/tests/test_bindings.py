import unittest

from launchpad_rosetta import Args, CatalogBuilder, Gender, locale_english_name


SAMPLE = """--- launchpad-rosetta 1
locale: en
plural-rule: one other

hello = Hello, {name}!
plain = Welcome

invite
  {host, count: cardinal, role: select}
  | one + admin = {host} invited one admin
  | one + * = {host} invited one person
  | other + admin = {host} invited {count} admins
  | other + * = {host} invited {count} people
  | * + * = {host} invited {count} people
"""


class BindingTests(unittest.TestCase):
    def test_formats_text_and_selectors(self) -> None:
        catalog = (
            CatalogBuilder()
            .add_rosetta_string("project", "sample.lpr", SAMPLE)
            .build()
        )
        translator = catalog.translator("en-US")

        self.assertEqual(
            translator.format("project", "hello", Args().text("name", "Quentin")),
            "Hello, Quentin!",
        )
        self.assertEqual(
            translator.format(
                "project",
                "invite",
                Args()
                .text("host", "Launchpad")
                .cardinal("count", 3)
                .select("role", "admin"),
            ),
            "Launchpad invited 3 admins",
        )

    def test_locale_context_and_helpers(self) -> None:
        catalog = (
            CatalogBuilder()
            .add_rosetta_string("project", "sample.lpr", SAMPLE)
            .build()
        )
        locale = catalog.locale_context("en", "project")

        self.assertEqual(locale.text("plain"), "Welcome")
        self.assertEqual(locale.text("missing"), "missing")
        self.assertEqual(
            locale.format("hello", Args().text("name", "World")),
            "Hello, World!",
        )
        self.assertTrue(catalog.has("en", "project", "invite"))
        self.assertEqual(locale_english_name("ru"), "Russian")
        self.assertEqual(Gender.MASCULINE.value, "masculine")


if __name__ == "__main__":
    unittest.main()
