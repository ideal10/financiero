# Guía del código nuevo

El estándar de toda clase que se agrega a `modules/`, `app/`, `api/` y `ams/`. La
versión en inglés es [../new-code-guide.md](../new-code-guide.md). Las capas están en
[arquitectura.md](arquitectura.md) y los nombres en
[nombres-e-idioma.md](nombres-e-idioma.md); esta guía trata de cómo es una buena clase.

> **Estado.** `modules/` y los controladores con namespace son la meta y todavía no
> están conectados ([Estado de adopción](arquitectura.md#estado-de-adopción)). La
> implementación de referencia de la *forma* es `Modules\Tesoreria\RecaudoPorClasificar\`
> y sus pruebas; pasará a `Modules\Tesoreria\RecaudoPorClasificar\`. Los ejemplos de
> código de abajo son ilustrativos: esas clases `Modules\` aún no existen.

## Organización

`modules/<Modulo>/<Funcionalidad>/`: un módulo de negocio en español y luego una
carpeta por familia de pantallas, ambos en PascalCase sin tildes:
`modules/Tesoreria/RecaudoPorClasificar/`, `modules/Contabilidad/BalanceDePrueba/`.
Las piezas técnicas compartidas (`App\Database`, `App\Query`, `App\Pdf\*`,
`App\Spreadsheet\ListingSpreadsheet`, `App\Storage\*`) quedan en `app/`; revíselas
antes de escribir una nueva. Una carpeta de funcionalidad solo tiene lo que necesita,
de este conjunto:

| Rol | Patrón de nombre | Qué es |
|---|---|---|
| Entrada / filtros | `RecaudoSearch`, `ReporteFilters` | Un objeto de valor `final readonly` con un constructor nombrado `fromInput(array $input)` que recorta, tipa y descarta valores inválidos (una fecha mala queda vacía). Es el único lugar que conoce los nombres de los campos del formulario. |
| Entidad / valor | `Recaudo`, `RecaudoLine`, `ReporteRow` | `final readonly`, propiedades de negocio en español, `toArray()` para el JSON. Se construye desde una fila con un constructor nombrado `fromRow()`, la única frontera que ve los nombres de columnas legacy. |
| Lector | `…Repository`, `…Detail`, `…Catalog` | Consultas de solo lectura, acotadas por argumentos. Un catálogo guarda búsquedas auxiliares (cuentas, bancos, terceros). |
| Escritor | `…Recorder`, `…Annulment` | Cambios en **una transacción**; revisan el cierre de periodo y al usuario primero. Las escrituras de comprobantes pasan por `ComprobanteStore`. |
| Informe | `…Report` | Una consulta y el armado de sus filas; `static total(array $rows)` para los totales. |
| Salidas | `…Pdf`, `…Spreadsheet` | Construyen el PDF (`App\Pdf\*`) o el Excel (`ListingSpreadsheet`) con los datos que reciben; nunca consultan ni envían encabezados. El controlador los entrega. |
| Error | `InvalidRecaudo` | `final class … extends DomainException`. El mensaje es en español y se muestra al usuario tal cual. |

El controlador **no** va en esta carpeta: es
`App\Http\Controllers\<Modulo>\<Pantalla>Controller`.

No cree clases por crearlas: una pantalla pequeña puede ser solo un objeto de filtros,
un informe y su prueba.

## Reglas

1. **`declare(strict_types=1);`**, `final` (`final readonly` para las clases con solo
   dependencias `private` promovidas en el constructor), todo tipado, constantes
   tipadas (`public const string PENDIENTE = 'S';`). PSR-4: el nombre de la clase es
   el nombre del archivo y el namespace es la ruta bajo `modules/` (o `app/`).
2. **Las dependencias entran por el constructor**: una conexión, otro servicio. Nunca
   llame `Database::mysqli()`, lea `$_SESSION`/`$_POST`, use `header()`, `echo` o
   `die()` dentro de `modules/`. Eso lo hace el controlador o la página y pasa los
   valores (`$userName`, `$vigencia`, un `WriteGuard`).
3. **Dominio en español, roles en inglés** ([nombres](nombres-e-idioma.md)). Los
   nombres de tablas y columnas aparecen solo en el SQL y en `fromRow()`. El español es
   para lo que lee el personal: mensajes de error, rótulos de PDF/Excel, descripciones
   de líneas de comprobante.
4. **SQL**: sentencias preparadas siempre.
   - Hoy: `App\Query` (`select`, `execute`) sobre `App\Database::mysqli()`, o
     `prepare()` + `bind_param`.
   - Previsto para los módulos nuevos: el constructor de consultas de
     `illuminate/database` sobre PDO, construido con `App\Database::configFor()` (aún
     no instalado, vea [Componentes del framework](arquitectura.md#componentes-del-framework)).
     Mientras tanto, use `App\Query`.
   - Nunca mezcle una transacción de mysqli y una de PDO en una misma escritura.
   - Convierta las columnas numéricas en el SQL o en `fromRow()`; nunca compare con
     `==` las cadenas de mysqli. Una consulta por método, con un nombre que diga qué
     devuelve. Producción corre sin modo estricto y los datos legacy son desiguales:
     normalice en la frontera y luego trabaje con tipos limpios.
5. **Valores y fechas**: los valores como `float` redondeados como lo hacía el legacy
   (`App\LegacyRound`; `App\LegacyNumber` lee valores de formulario como PHP 7.4); las
   fechas como cadenas `Y-m-d` o `DateTimeImmutable` validadas en el objeto de filtros.
   Zona horaria `America/Bogota` para todo lo que se imprime.
6. **Errores**: lance la excepción `Invalid…` de la funcionalidad para todo lo que el
   usuario puede corregir; deje subir `RuntimeException`/errores del driver para lo
   demás. No capture `Throwable` para esconder una falla; para deshacer, relance.
7. **Escrituras**: una transacción por operación; si quien llama ya abrió una en la
   misma conexión, únase a ella. `comprobante_cab`/`comprobante_det` solo por
   `Modules\Contabilidad\Comprobante\ComprobanteStore` (ver [comprobantes.md](contabilidad/comprobantes.md)).
8. **La documentación va en el docblock de la clase**: dice qué página legacy reproduce
   y lista las rarezas legacy que conserva a propósito, cada una con su prueba. PHPDoc
   en los métodos públicos con formas de arreglo (`list<ReporteRow>`,
   `array{total: int}`); `@throws` para las excepciones de dominio.
8b. **Auditoría con detalle**: toda acción que guarda o modifica algo por el
   usuario escribe su entrada de auditoría con `auditoria.detalle` lleno mediante
   `App\Audit\AuditDetail`: al crear, lo que se guardó (campos y líneas); al
   editar, solo lo que cambió, como "antes → después", y las líneas agregadas o
   eliminadas, con `AuditDetail::changes()` sobre un `App\Audit\AuditSnapshot`
   tomado antes y otro después de escribir, en la misma transacción; al anular,
   el cambio de estado. Vea `Modules\Presupuesto\Cdp\AuditoriaCdpDetalle` para
   un registro con varios movimientos. Una prueba lee el detalle.
9. **Sin nuevos auxiliares globales**: ni funciones globales, ni estado estático, ni
   clases `Helpers/`. Lo que necesiten varias funcionalidades pasa a una clase pequeña
   en el namespace que le corresponda.
10. **Reutilice antes de escribir**: `App\Pdf\Issuer`, `ListingPdf`,
    `ListingSpreadsheet`, `App\Storage\Branding`, `Modules\Contabilidad\LegacyNames`,
    `App\Pagination`, `App\Html`, `App\Request`. Haga `ls app/` y busque primero.
    El nombre de un tercero sale siempre de `Modules\Tesoreria\Tercero\TerceroRecord`
    (`name()` en PHP, `nameSql()` en SQL); no concatene `nombre1`…`razonsocial` por su
    cuenta. La regla está en [tesoreria/terceros.md](tesoreria/terceros.md#nombre-de-un-tercero).
11. **Los usuarios del personal salen de `App\Identity\Identity::users()`**, nunca
    de una consulta a `usuarios` (la prueba de guarda falla si un archivo gana una;
    vea el [inventario](inventario-tabla-usuarios.md)). Para una línea "Hecho por"
    use `byDocument($documento)?->displayName ?? ''`; para muchas filas,
    `manyByDocuments()` una vez, no una subconsulta por fila; para dejar solo a los
    empleados con usuario activo, `App\Identity\ActiveUsers`. Lo que esto corrige a
    propósito:
    - Si varios usuarios comparten un documento, gana el activo de menor id (las
      consultas viejas tomaban la primera fila, a menudo un usuario inactivo).
    - Los documentos se comparan como texto: `052001` ya no coincide con `52001`.
    - Los nombres se muestran como están guardados, sin recortar ni reformatear; un
      documento sin usuario da `''` (o el propio documento donde una lista ya lo
      mostraba).

## Una clase de punta a punta (ilustrativa)

```php
<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Query;
use mysqli;

/**
 * The Reporte de recaudos por clasificar (teso-reporteidentificados.php):
 * newest number first, as the legacy report listed them.
 */
final readonly class ReporteRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<ReporteRow>
     */
    public function rows(ReporteFilters $filters): array
    {
        $conditions = ["tipo_mov = '201'"];
        $parameters = [];
        // …conditions built from the filters, values always bound…

        $recaudos = Query::select(
            $this->connection,
            'SELECT … FROM tesosinidentificar WHERE '.implode(' AND ', $conditions).' ORDER BY id_recaudo DESC',
            $parameters,
        );

        // The one place that sees the legacy columns: map them to the row at once.
        return array_map(ReporteRow::fromRow(...), $recaudos);
    }
}
```

El controlador (`App\Http\Controllers\Tesoreria\ReporteRecaudosPorClasificarController`)
lee `$_POST` en los filtros, llama `rows()`, convierte con `toArray()` y responde JSON.
Nada más va en el controlador.

## `api/` y `ams/`

Los scripts de `api/*.php` son delgados y siguen las mismas reglas (ver
[arquitectura.md](arquitectura.md)); la lógica va en `modules/`. `ams/` solo tiene el
cliente de AMS y el alojamiento; no ponga allí lógica de dominio.

## Antes de subir el cambio

- `./sail composer lint` (formatea solo las carpetas autocargadas) y una revisión de
  sintaxis de toda página legacy que haya tocado.
- Pruebas escritas y en verde ([pruebas.md](pruebas.md)).
- El docblock nombra la página legacy y sus rarezas conservadas.
- Nada en `modules/` lee una superglobal ni emite salida.
