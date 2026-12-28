# financiero documentation

Start here. The root [CLAUDE.md](../CLAUDE.md) is the short version of the rules
(it is what AI assistants read, and a good one-page summary for people too);
these guides are the long version. Branch, commit and deployment conventions are
in [CONTRIBUTING.md](../CONTRIBUTING.md).

## Developer guides (English)

Each has a Spanish twin in [es/](es/README.md).

| Guide | Read it when |
|---|---|
| [architecture.md](architecture.md) | You are new, or unsure where a file goes. Layers (`modules/`, `app/`), request flow, what is transitional or legacy, Illuminate plans, and what is wired today. |
| [naming-and-language.md](naming-and-language.md) | You name a module, class or concept. Spanish domain, English roles, and the glossary. |
| [new-code-guide.md](new-code-guide.md) | You add or change a class in `modules/`, `app/`, `api/` or `ams/`. |
| [migrating-a-screen.md](migrating-a-screen.md) | You replace a legacy screen with a new-interface one. The end-to-end recipe and checklist. |
| [stylebook.md](stylebook.md) | You write or move a screen to the Ideal 10 stylebook, the library with the style shared with AMS. |
| [testing.md](testing.md) | You write tests or the suite fails. |
| [ams-modules.md](ams-modules.md) | You host an AMS module (ICA Tax, …) inside financiero. |
| [ams-embed-inventory.md](ams-embed-inventory.md) | You need the list of AMS pages embedded today. |
| [property-tax.md](property-tax.md) | You touch property tax (predial): who owns what, retirement plan. |

## Decisions

| ADR | Decides |
|---|---|
| [adr/0001-module-structure.md](adr/0001-module-structure.md) | How `modules/` is organized (by feature), when to use Eloquent, where the HTTP shell goes, and `artisan` replacing `tools/scaffold`. |

## Per-screen guides (Spanish)

[es/](es/README.md) has one guide per migrated screen: what it does, its rules,
where its code lives, how parity with the legacy page was verified and what was
kept on purpose. Open the one for the screen before changing it.

## Writing docs

- Developer guides are in English in `docs/`; the Spanish twin goes in `docs/es/`
  with the same content. Link each from the other's first lines.
- A migrated screen gets its Spanish guide (`docs/es/<module>/<screen>.md`) in
  the same pull request as the code. `docs/es/` is organized by module
  (`contabilidad/`, `presupuesto/`, `tesoreria/`, …); only the developer guides,
  its `README.md` and `adr/` stay in the root.
- Docs say what the code *cannot*: why, what legacy behavior is kept on purpose,
  how it was verified. They do not repeat signatures; link the class instead.
- When code and docs disagree, the code wins at runtime; fix the doc in the same
  change that exposed it.
- Terms: Spanish domain, English roles ([naming-and-language.md](naming-and-language.md));
  UI text and accounting data stay Spanish, and so do the per-screen guides.
