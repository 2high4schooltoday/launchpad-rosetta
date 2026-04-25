package rosetta

import "testing"

const sample = `--- launchpad-rosetta 1
locale: en
plural-rule: one other

hello = Hello, {name}!

invite
  {host, count: cardinal, role: select}
  | one + admin = {host} invited one admin
  | one + * = {host} invited one person
  | other + admin = {host} invited {count} admins
  | other + * = {host} invited {count} people
  | * + * = {host} invited {count} people
`

func TestBindings(t *testing.T) {
	builder, err := NewCatalogBuilder()
	if err != nil {
		t.Fatal(err)
	}
	if err := builder.AddRosettaString("project", "sample.lpr", sample); err != nil {
		t.Fatal(err)
	}
	catalog, err := builder.Build()
	if err != nil {
		t.Fatal(err)
	}
	defer func() { _ = catalog.Close() }()

	translator := catalog.Translator("en-US")
	got, err := translator.Format("project", "hello", NewArgs().Text("name", "Quentin"))
	if err != nil {
		t.Fatal(err)
	}
	if got != "Hello, Quentin!" {
		t.Fatalf("unexpected greeting: %q", got)
	}

	got, err = translator.Format(
		"project",
		"invite",
		NewArgs().Text("host", "Launchpad").Cardinal("count", 5).Select("role", "admin"),
	)
	if err != nil {
		t.Fatal(err)
	}
	if got != "Launchpad invited 5 admins" {
		t.Fatalf("unexpected selector output: %q", got)
	}

	name, err := LocaleEnglishName("ru")
	if err != nil {
		t.Fatal(err)
	}
	if name != "Russian" {
		t.Fatalf("unexpected locale name: %q", name)
	}

	locale := catalog.LocaleContext("en", "project")
	if locale.Text("missing") != "missing" {
		t.Fatalf("expected locale context fallback to key")
	}
}
