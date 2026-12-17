# Naming and language

How we name modules, classes and concepts, and which language each thing is
written in. The Spanish version is [es/nombres-e-idioma.md](es/nombres-e-idioma.md).

The rule is **Spanish domain, English roles**: the business is spoken in
Spanish by staff, the database and the menu, so business concepts keep their
Spanish names; the technical vocabulary (PSR, Laravel, PHP) is English, so
technical roles keep theirs. This replaces the earlier rule of English
identifiers with AMS nomenclature for new code.

## What is written in which language

| Thing | Language | Example |
|---|---|---|
| Module and feature folders / namespaces | Spanish | `Modules\Tesoreria\RecaudoPorClasificar` |
| Business concepts as class, property and parameter names | Spanish | `Recaudo`, `$tercero`, `$vigencia` |
| Technical role suffixes | English | `RecaudoRepository`, `RecaudoPdf`, `ReporteFilters`, `InvalidRecaudo`, `ReporteController` |
| Verbs and generic words (methods, helpers) | English | `rows()`, `total()`, `record()`, `fromInput()`, `fromRow()` |
| Shared kernel in `app/` | English | `App\Database`, `App\Storage\Disk` |
| UI labels, validation messages, voucher line descriptions | Spanish | `'Ya Existe un Recibo con este numero'` |
| Comments, docblocks, commit messages, `docs/*.md` | English | |
| Per-screen guides in `docs/es/` | Spanish | |
| Legacy table and column names | As they are | `tesosinidentificar`, only in SQL and in `fromRow()` |

## Rules

1. **PascalCase, no accents, no `ñ`.** `Planeacion`, `Contratacion`, `Ano`
   not `Año`; `Tesoreria`, `Conciliacion`. Spell like the menu and the legacy
   controller folders (`app/Http/Controllers/Almacen`, `app/Http/Controllers/Tesoreria`).
2. **A class is a Spanish concept plus an English role.** `Recaudo`,
   `RecaudoRepository`, `RecaudoRecorder`, `RecaudoPdf`, `RecaudoSpreadsheet`,
   `RecaudoSearch`, `ReporteFilters`, `InvalidRecaudo`. The role names are the
   ones in the [new-code guide](new-code-guide.md#layout) and Laravel's
   (`Controller`, later `Request`, `Middleware`).
3. **No Spanish-English mixes inside one word.** `RecaudoRepository`, not
   `RecaudoRepositorio`; `fromRow`, not `desdeFila`.
4. **Domain nouns Spanish, everything else English.** A method is
   `identify(Recaudo $recaudo)` or `rows(ReporteFilters $filters)`: the verb and
   the generic type are English, the business noun is Spanish. Do not translate a
   business term to look English (`Recaudo` is not `Collection`, `Tercero` is not
   `ThirdParty`, `Vigencia` is not `FiscalYear`).
5. **The legacy columns stay at the boundary.** Table and column names appear
   only in SQL and in the one `fromRow()` that reads them; the value object has
   clean Spanish business names (`$numero`, `$concepto`, `$valor`), not column
   names (`$ncuentaban`, `$valortotal`).
6. **One name per concept**, taken from the glossary below. If the glossary has
   no entry, add one in the same pull request, using the term accounting staff
   use, not a literal translation of the legacy column.
7. **Technical code in `app/` is English** and has no business vocabulary. If it
   needs a business word, it belongs in `modules/`.

## Module glossary

The business domains, and the English `App\<Modulo>` folders they moved from in
December 2026 (see
[Former `App\<Modulo>` code](architecture.md#former-appmodulo-code)).
`app/Console/Rename/Glossary.php` maps every class.

| Former `App\` folder | `Modules\` name | Notes |
|---|---|---|
| `Accounting` | `Contabilidad` | |
| `Treasury` | `Tesoreria` | |
| `Treasury\PropertyTax` | `Tesoreria\ImpuestoPredial` | Property tax; AMS owns the tax, financiero the accounting (see [property-tax.md](property-tax.md)) |
| `Treasury\UnclassifiedCollection` | `Tesoreria\RecaudoPorClasificar` | |
| `Budget` | `Presupuesto` | |
| `Planning\Agenda` | `Mipg\Agenda` | The agenda, the only code `Planning` had; it was in `Planeacion` until 2026-12-22. `Planeacion` stays the name for the planning screens still to migrate |
| `Contracting` | `Contratacion` | |
| `Inventory` | `Almacen` | The legacy menu and `app/Http/Controllers/Almacen` say *Almacén*; the stock and purchasing flows live there. `Inventario` is not used. |
| `Inventory\Procurement` | `Almacen\Adquisiciones` | Purchase plan and its certificates |
| — | `Mipg` | New in December 2026: citizen service (`Mipg\AtencionCiudadano`) and its settings (`Mipg\ArchivoAnexo`, `Mipg\Areas`, `Mipg\Dependencias`, `Mipg\Entidad`, `Mipg\CargosAdministrativos`, `Mipg\AsignacionCargos`) |
| — | `Planeacion` | Reopened in December 2026 with its settings: `Planeacion\PeriodosGobierno`, `Planeacion\PlanDesarrollo` and `Planeacion\LineasEstrategicas` |
| `Home` | stays `App\Home` | Kernel, English: home page and publications |
| `Users` | `App\Identity` | Kernel, English: staff users, read through `Identity::users()` |
| `Help` | stays `App\Help` | Kernel, English: reads Ayuda from ideal-10.com |
| `Audit` | stays `App\Audit` | Kernel, English |
| `Navigation` | stays `App\Navigation` | Kernel, English: menu and permissions |

Shared kernel names that stay English in `app/`: `Database`, `Query`,
`Request`, `Storage`, `Pdf`, `Spreadsheet`, `Http`, `Logging`, `Tenancy`,
`Pagination`, `Html`, `Chart`.

### Concept glossary (start)

Add entries as modules move; keep the table sorted.

| Spanish (use in code) | Legacy / old English name | Notes |
|---|---|---|
| `Comprobante` | voucher | `VoucherStore` became `ComprobanteStore`, `ClosedPeriod` `PeriodoCerrado`; `WriteGuard` keeps its name |
| `Contabilizacion` | posting, booking | `PropertyTaxPosting` became `ContabilizacionPredial`; the registry of the electronic payments booked for AMS is `ContabilizacionRegistry` |
| `Recaudo` | collection | A cash receipt of money received |
| `Recaudo por clasificar` | unclassified collection | Money received whose concept is not yet known |
| `Recibo de caja` | cash receipt | |
| `Tercero` | third party | |
| `Vigencia` | fiscal year | The budget/accounting year |
| `Cuenta` | account | Chart-of-accounts entry |
| `Centro de costo` | cost center | |
| `Pago electronico` | electronic payment | An eCollect/Wompi payment AMS books in financiero (`Tesoreria\PagoElectronico`) |
| `Predial` | property tax | `ImpuestoPredial` for the module |

## Open items

- Whether properties of value objects serialized to JSON for Vue (`toArray()`)
  keep the current English keys (`number`, `value`) or become Spanish. Vue files
  and tests read them today; changing them is a contract change, so decide
  per screen when it moves.
