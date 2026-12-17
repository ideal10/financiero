# Nombres e idioma

Cómo se nombran los módulos, las clases y los conceptos, y en qué idioma se escribe
cada cosa. La versión en inglés es [../naming-and-language.md](../naming-and-language.md).

La regla es **dominio en español, roles en inglés**: el negocio lo hablan en español
el personal, la base de datos y el menú, así que los conceptos de negocio conservan
su nombre en español; el vocabulario técnico (PSR, Laravel, PHP) es inglés, así que
los roles técnicos conservan el suyo. Esto reemplaza la regla anterior de
identificadores en inglés con la nomenclatura de AMS para el código nuevo.

## Qué se escribe en qué idioma

| Cosa | Idioma | Ejemplo |
|---|---|---|
| Carpetas y namespaces de módulo y funcionalidad | Español | `Modules\Tesoreria\RecaudoPorClasificar` |
| Conceptos de negocio como nombres de clase, propiedad y parámetro | Español | `Recaudo`, `$tercero`, `$vigencia` |
| Sufijos de rol técnico | Inglés | `RecaudoRepository`, `RecaudoPdf`, `ReporteFilters`, `InvalidRecaudo`, `ReporteController` |
| Verbos y palabras genéricas (métodos, ayudas) | Inglés | `rows()`, `total()`, `record()`, `fromInput()`, `fromRow()` |
| Núcleo compartido en `app/` | Inglés | `App\Database`, `App\Storage\Disk` |
| Rótulos de la interfaz, mensajes de validación, descripciones de líneas de comprobante | Español | `'Ya Existe un Recibo con este numero'` |
| Comentarios, docblocks, mensajes de commit, `docs/*.md` | Inglés | |
| Guías por pantalla en `docs/es/` | Español | |
| Nombres de tablas y columnas legacy | Tal cual | `tesosinidentificar`, solo en el SQL y en `fromRow()` |

## Reglas

1. **PascalCase, sin tildes, sin `ñ`.** `Planeacion`, `Contratacion`, `Ano`, no
   `Año`; `Tesoreria`, `Conciliacion`. Escriba como el menú y las carpetas legacy de
   controladores (`app/Http/Controllers/Almacen`, `app/Http/Controllers/Tesoreria`).
2. **Una clase es un concepto en español más un rol en inglés.** `Recaudo`,
   `RecaudoRepository`, `RecaudoRecorder`, `RecaudoPdf`, `RecaudoSpreadsheet`,
   `RecaudoSearch`, `ReporteFilters`, `InvalidRecaudo`. Los nombres de rol son los de
   la [guía de código nuevo](guia-codigo-nuevo.md#organización) y los de Laravel
   (`Controller`, más adelante `Request`, `Middleware`).
3. **Sin mezclar español e inglés dentro de una palabra.** `RecaudoRepository`, no
   `RecaudoRepositorio`; `fromRow`, no `desdeFila`.
4. **Sustantivos de dominio en español, todo lo demás en inglés.** Un método es
   `identify(Recaudo $recaudo)` o `rows(ReporteFilters $filters)`: el verbo y el tipo
   genérico en inglés, el sustantivo de negocio en español. No traduzca un término de
   negocio para que parezca inglés (`Recaudo` no es `Collection`, `Tercero` no es
   `ThirdParty`, `Vigencia` no es `FiscalYear`).
5. **Las columnas legacy se quedan en la frontera.** Los nombres de tablas y columnas
   aparecen solo en el SQL y en el único `fromRow()` que los lee; el objeto de valor
   tiene nombres de negocio limpios (`$numero`, `$concepto`, `$valor`), no nombres de
   columna (`$ncuentaban`, `$valortotal`).
6. **Un nombre por concepto**, tomado del glosario de abajo. Si el glosario no tiene
   la entrada, agréguela en el mismo pull request, con el término que usa contabilidad,
   no con una traducción literal de la columna legacy.
7. **El código técnico de `app/` es en inglés** y no tiene vocabulario de negocio. Si
   necesita una palabra de negocio, pertenece a `modules/`.

## Glosario de módulos

Los dominios de negocio, y las carpetas `App\<Modulo>` en inglés de las que
salieron en diciembre de 2026 (vea
[Antiguo código `App\<Modulo>`](arquitectura.md#antiguo-código-appmodulo)).
`app/Console/Rename/Glossary.php` relaciona cada clase.

| Antigua carpeta `App\` | Nombre en `Modules\` | Notas |
|---|---|---|
| `Accounting` | `Contabilidad` | |
| `Treasury` | `Tesoreria` | |
| `Treasury\PropertyTax` | `Tesoreria\ImpuestoPredial` | AMS es dueño del impuesto, financiero de la contabilidad (ver [impuesto-predial.md](impuesto-predial.md)) |
| `Treasury\UnclassifiedCollection` | `Tesoreria\RecaudoPorClasificar` | |
| `Budget` | `Presupuesto` | |
| `Planning\Agenda` | `Mipg\Agenda` | La agenda, lo único que tenía `Planning`; estuvo en `Planeacion` hasta el 2026-12-22. `Planeacion` sigue siendo el nombre para las pantallas de planeación por migrar |
| `Contracting` | `Contratacion` | |
| `Inventory` | `Almacen` | El menú legacy y `app/Http/Controllers/Almacen` dicen *Almacén*; allí viven los flujos de existencias y compras. `Inventario` no se usa. |
| `Inventory\Procurement` | `Almacen\Adquisiciones` | Plan de compras y sus certificados |
| — | `Mipg` | Nuevo en diciembre de 2026: atención al ciudadano (`Mipg\AtencionCiudadano`) y sus parámetros (`Mipg\ArchivoAnexo`, `Mipg\Areas`, `Mipg\Dependencias`, `Mipg\Entidad`, `Mipg\CargosAdministrativos`, `Mipg\AsignacionCargos`) |
| — | `Planeacion` | Reabierto en diciembre de 2026 con los parámetros: `Planeacion\PeriodosGobierno`, `Planeacion\PlanDesarrollo` y `Planeacion\LineasEstrategicas` |
| `Home` | sigue en `App\Home` | Núcleo, en inglés: página de inicio y publicaciones |
| `Users` | `App\Identity` | Núcleo, en inglés: usuarios del personal, leídos con `Identity::users()` |
| `Help` | sigue en `App\Help` | Núcleo, en inglés: lee Ayuda de ideal-10.com |
| `Audit` | sigue en `App\Audit` | Núcleo, en inglés |
| `Navigation` | sigue en `App\Navigation` | Núcleo, en inglés: menú y permisos |

Nombres del núcleo compartido que siguen en inglés en `app/`: `Database`, `Query`,
`Request`, `Storage`, `Pdf`, `Spreadsheet`, `Http`, `Logging`, `Tenancy`,
`Pagination`, `Html`, `Chart`.

### Glosario de conceptos (inicio)

Agregue entradas a medida que se muevan los módulos; mantenga la tabla ordenada.

| Español (úselo en el código) | Nombre legacy / inglés anterior | Notas |
|---|---|---|
| `Centro de costo` | cost center | |
| `Comprobante` | voucher | `VoucherStore` pasó a `ComprobanteStore` y `ClosedPeriod` a `PeriodoCerrado`; `WriteGuard` conserva su nombre |
| `Contabilizacion` | posting, booking | `PropertyTaxPosting` pasó a `ContabilizacionPredial`; el registro de los pagos electrónicos que AMS contabiliza es `ContabilizacionRegistry` |
| `Cuenta` | account | Entrada del catálogo de cuentas |
| `Pago electronico` | electronic payment | Un pago eCollect/Wompi que AMS contabiliza en financiero (`Tesoreria\PagoElectronico`) |
| `Predial` | property tax | `ImpuestoPredial` para el módulo |
| `Recaudo` | collection | Recibo de dinero recibido |
| `Recaudo por clasificar` | unclassified collection | Dinero recibido cuyo concepto aún no se conoce |
| `Recibo de caja` | cash receipt | |
| `Tercero` | third party | |
| `Vigencia` | fiscal year | El año presupuestal/contable |

## Pendientes

- Si las propiedades de los objetos de valor serializadas a JSON para Vue
  (`toArray()`) conservan las claves actuales en inglés (`number`, `value`) o pasan a
  español. Los archivos Vue y las pruebas las leen hoy; cambiarlas es cambiar un
  contrato, así que se decide por pantalla cuando se mueva.
