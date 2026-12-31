# Pruebas

Cómo se prueba el código nuevo. La versión en inglés es [../testing.md](../testing.md).

## Qué se prueba

Todo cambio al código autocargado (`modules/`, `app/`, ayudas de `api/`, `ams/`) lleva
una prueba PHPUnit en `tests/Unit`, que replica el namespace (la raíz se vuelve carpeta
solo para `Modules`):
`App\Storage\Disk` → `tests/Unit/Storage/DiskTest.php`,
`Modules\Tesoreria\RecaudoPorClasificar\ReporteRepository` →
`tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/ReporteRepositoryTest.php`
(namespace `Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar`). Las pruebas
existentes del código `App\<Modulo>` se quedan donde están hasta que la funcionalidad
se mueva; se mueven con ella. Pendiente: si el segmento `Modules` se queda en la ruta
de las pruebas.

La suite no cubre controladores, vistas, Vue ni páginas legacy. Verifíquelos en el
navegador y diga en el pull request qué recorrió. El JavaScript que solo calcula, sin
página, se puede probar con el ejecutor propio de Node, en `tests/js/<archivo>.test.mjs`
(`fechas.test.mjs` prueba las fechas del calendario).

## Dos clases de prueba

1. **Pruebas simples, sin base de datos.** Filtros, objetos de valor, cálculos,
   diseño de Excel y PDF. La mayor parte de la suite. Mantenga la lógica de
   dominio en clases que se puedan probar así.
2. **Pruebas con base de datos.** Lectores, escritores, todo lo que tenga SQL. Use
   el trait `Tests\Unit\ThrowawayDatabase`: crea una base de datos con nombre
   único en el servidor que dan `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` y
   `_PASSWORD`, la borra tras cada prueba y **omite la prueba** si las variables no
   están definidas, de modo que la suite pasa en máquinas sin base de datos. CI
   no la tiene y las omite: ejecútelas en su máquina.

Los traits de cada funcionalidad construyen las tablas (`CollectionTables` arma
las de los recaudos por clasificar) con las **columnas de las tablas de
producción**, ponen `sql_mode=''` porque producción corre sin modo estricto, y
siembran los datos mínimos con que empieza cada prueba. Los constructores de
tablas compartidos van en `ThrowawayDatabase` o en un trait junto a las pruebas de
la funcionalidad; no copie sentencias `CREATE TABLE` entre clases de prueba.

## Convenciones

- `final class …Test extends TestCase`, `declare(strict_types=1);`, namespace
  `Tests\Unit\Modules\<Modulo>\<Funcionalidad>` (o `Tests\Unit\<Módulo>\<Funcionalidad>` para las pruebas del código `App\` existente).
- Los métodos se llaman `test_<comportamiento_en_snake_case>`, una frase que se
  lee como regla: `test_a_start_date_alone_lists_from_that_day_on`.
- Un comportamiento por prueba; compare resultados completos
  (`assertSame([...], $row->toArray())`).
- **Toda rareza legacy conservada tiene una prueba** cuyo nombre dice que es una
  rareza, y un comentario de lo que hacía la página legacy. La prueba es lo que
  hace que corregirla sea una decisión deliberada.
- Pruebe también los caminos de falla: escrituras rechazadas, periodos cerrados,
  entradas vacías, fechas inválidas, números repetidos.
- Sin red ni `.env`: `tests/bootstrap.php` marca el entorno como cargado, así que
  cada prueba define las variables que necesita.
- Las pruebas de arquitectura son bienvenidas donde una regla no debe retroceder
  (por ejemplo `ComprobanteStoreIsTheOnlyWriterTest` falla si algo distinto escribe
  `comprobante_*`).

## Casos generados

Las reglas de dinero del puente con AMS se prueban además con miles de documentos
generados (`Tests\Unit\Modules\Tesoreria\PuenteAms\GeneratesCases`). La semilla es
fija. Un fallo imprime el documento y su semilla, con la que se corre solo ese caso:

```
docker compose --profile financiero exec -e GENERATED_CASES=1 -e GENERATED_CASES_SEED=20261245 financiero vendor/bin/phpunit --filter GeneratedReceiptsTest
```

`GENERATED_CASES=50000` corre más.

## Ejecutar

```
./sail vendor/bin/phpunit tests/Unit/Modules/Tesoreria/RecaudoPorClasificar/IdentificacionReportTest.php
./sail vendor/bin/phpunit --filter test_the_status_filter
./sail composer test            # toda la suite, un proceso por núcleo (paratest)
node --test tests/js/*.test.mjs # las pruebas de JavaScript, en el host
```

En serie, toda la suite necesita más de los 128M por defecto de PHP:
`./sail php -d memory_limit=-1 vendor/bin/phpunit`. Mientras desarrolla ejecute el
archivo o el filtro de lo que cambió, y toda la suite antes de abrir el pull
request: CI solo la corre (`.github/workflows/tests.yml`) para los tags de
versión, antes de desplegar a producción.

## Estilo y sintaxis

`./sail composer lint` formatea las carpetas autocargadas (`app api ams modules tests`) con Pint (preset `psr12`);
`./sail composer lint:check` solo informa. No ejecute nunca Pint sobre todo el
repositorio: reformatearía pantallas legacy. En una página legacy que tocó, ejecute
`./sail php -l <archivo>`.
