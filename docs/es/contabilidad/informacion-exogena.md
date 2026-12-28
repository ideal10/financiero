# Información exógena

Informes › Contabilidad › **Información Exógena**
(`/informes/contabilidad/informacion-exogena`). Es el índice de siete pantallas:
las que arman los formatos de la DIAN y la que genera el informe. Reemplaza a
`cont-parametrosexogena.php` y a todas las que abría (ver
[Enlaces anteriores](#enlaces-anteriores)).

## Qué hace cada pantalla

El orden del índice es el orden en que se configura:

| Pantalla | Dirección | Para qué |
|---|---|---|
| Carga de información base | `…/carga` | Sube de una vez formatos, conceptos y columnas desde un Excel |
| Crear formatos | `…/formatos/buscar` | El código y el nombre de cada formato |
| Crear conceptos | `…/conceptos/buscar` | Los conceptos de cada formato |
| Crear columnas calculadas | `…/columnas/buscar` | Las columnas que suman cuentas |
| Configurar conceptos creados | `…/configurar-conceptos/buscar` | Las cuentas de cada concepto y qué toma cada una |
| Configurar formatos creados | `…/configurar-formatos/buscar` | Las columnas visibles, su valor límite y la columna de cada cuenta |
| Generar exógena | `…/generar` | El informe de un formato en un año, y su Excel |

Las cinco del medio tienen Buscar, Crear y Ver. En **Ver** se consulta y, quien
puede actualizar, edita ahí mismo: ya no hay una página Editar aparte.

**Permisos** (los de la opción del menú): ver y generar, lectura; crear y
cargar, escritura; editar, activar y desactivar, actualización.

## Reglas

### Catálogos

- No se repite un formato, un concepto dentro del mismo formato ni el nombre de
  una columna, aunque el que ya existe esté inactivo.
- A un formato o concepto **en uso** en la configuración solo se le cambia el
  nombre: la configuración lo guarda por su código.
- Uno inactivo no se ofrece en configuraciones nuevas; las guardadas no cambian.
- Las **13 columnas fijas** (los datos del tercero) solo se renombran con la
  carga: el informe las llena por su posición.

### Configurar conceptos

Cada cuenta toma uno de cinco valores: débito, crédito, débito − crédito, saldo
(lo del año más lo anterior) o crédito − débito. Se ofrecen las cuentas Mayor
activas de hasta 8 dígitos; una guardada que ya no cumple se conserva.

El informe **no lee las cuentas de aquí**, sino las que se copiaron al guardar
el formato. Por eso, después de cambiar un concepto hay que abrir y guardar
también el formato. El Buscar de formatos lo avisa («Cuentas cambiadas»).

### Configurar formatos

- Una columna calculada con valor límite mayor que cero es **principal**: crea
  las filas del informe. Las demás solo suman en los comprobantes donde se
  movió una principal.
- Debe haber al menos una columna calculada con una cuenta. Al ocultar una
  columna, sus cuentas quedan sin columna.
- El Buscar señala: *Sin formato*, *Columnas fijas*, *Sin columna principal*,
  *Cuentas sin columna* y *Cuentas cambiadas*.

### Carga de información base

- La plantilla sale con lo que hay. Al subirla, los catálogos quedan **como el
  archivo**: se agrega lo nuevo, se renombra lo que cambió y se elimina lo que
  no está.
- Primero se valida todo el archivo y se dice la hoja y la fila de cada error;
  si hay alguno, no se guarda nada.
- No deja quitar lo que ya está configurado, y las columnas fijas deben ser 13.
- Lo que sigue conserva su id y su estado.

### Generar

Una fila por tercero y concepto, ordenadas por documento. Quedan por fuera los
comprobantes tipo 7, 19 y 100 a 104 y los anulados. El saldo anterior suma
desde el 1 de enero de 2018 y el comprobante de saldos iniciales (tipo 102), sin
los centros de costo de otras entidades.

## Rarezas que se conservaron

El cálculo reproduce el de la página legacy para no cambiar los números. Cada
rareza tiene su prueba, así que corregir una es una decisión aparte, que se
debe tomar con contabilidad:

1. **Un formato toma cuentas de otros.** Las cuentas se buscan por columna, sin
   mirar el formato: si dos formatos usan la misma columna, cada uno suma
   también las cuentas del otro. Es la que más pesa: en la base de prueba el
   formato 1007 de 2024 da 450.752.509 en vez de 360.510.912.
2. Los comprobantes se reconocen **por su número, sin el tipo**.
3. El primer movimiento de una fila no se recuerda: el mismo comprobante puede
   volver a sumar, y las columnas que no son principales no suman lo de ese
   comprobante.
4. Después de eso, un comprobante suma una vez por tercero y columna, aunque
   esté en otro concepto.
5. En las columnas que no son principales solo cuenta el primer movimiento de
   cada comprobante, sea del tercero que sea; si ese tercero no tiene fila, se
   pierde.
6. En *Saldo*, con varias cuentas solo cuenta el saldo anterior de la última, y
   un tercero con saldo pero sin movimientos en el año no sale.
7. El valor límite no se compara con el valor: solo importa que sea mayor que
   cero.
8. Si las columnas principales de un tercero suman cero, se borran los valores
   del año de todas las columnas y solo queda el saldo anterior; sin él, la fila
   no sale. Las columnas ocultas también cuentan para que una fila salga.
9. Los códigos de concepto se comparan como números: `01` y `1` son el mismo.

## Diferencias con las páginas anteriores

- **El informe vuelve a funcionar.** En PHP 8.5 la página anterior fallaba en
  casi todos los formatos y años.
- El país es 169 (Colombia) en la pantalla y en el Excel; la pantalla mostraba
  167.
- Guardar exige el permiso, se hace en una transacción y deja auditoría con el
  detalle de lo que cambió.
- Al editar un formato, cada cuenta conserva su columna por concepto y cuenta;
  antes se asignaba por posición y se corría si el concepto había cambiado.
- Dos formatos con el mismo código de concepto ya no mezclan sus cuentas al
  configurarlos.
- La carga ya no borra y vuelve a crear los catálogos: antes cambiaba los ids de
  las columnas y reactivaba lo inactivo.
- El Buscar muestra las configuraciones cuyo concepto ya no está en el catálogo;
  antes no aparecían.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Informe | `modules/Contabilidad/Exogena/Reporte/` (`ExogenaCalculator`, `ExogenaReader`, `ExogenaSpreadsheet`) |
| Catálogos | `modules/Contabilidad/Exogena/Catalogo/` |
| Cuentas de los conceptos | `modules/Contabilidad/Exogena/Concepto/` |
| Columnas de los formatos | `modules/Contabilidad/Exogena/Formato/` |
| Carga | `modules/Contabilidad/Exogena/Carga/` |
| Controladores | `app/Http/Controllers/Informes/Contabilidad/` |
| Vistas y Vue | `Vistas/Informes/Contabilidad/Exogena/`, `assets/js/Informes/Contabilidad/` |
| Pruebas | `tests/Unit/Modules/Contabilidad/Exogena/` |

Tablas: `contexogenaformatos`, `contexogenaconceptos`, `contexogenacolumnas`
(catálogos), `contexogenaconce_cab` y `_det` (cuentas de los conceptos),
`contexogenaparametros_cab` y `_det` (columnas de los formatos).

## Rutas

Todas bajo `/informes/contabilidad/informacion-exogena`, en
`routes/informes.php`:

- `GET /`, `GET /carga`, `GET /carga/plantilla`, `POST /carga/cargar`;
- `GET /generar`, `POST /generar/{formatos,datos,excel}`;
- `/{formatos|conceptos|columnas}`, `/configurar-conceptos` y
  `/configurar-formatos`, cada una con `GET buscar`, `GET crear`, `GET ver/{id}`
  y `POST busqueda`, `datos`, `guardar`, `actualizar`. Todas menos
  `configurar-formatos` tienen `POST estado`; esa tiene `POST cuentas`.

## Cómo se verificó

- **El informe**: se generaron con el cálculo anterior (corregido solo para que
  corriera en PHP 8.5) los 139 informes posibles de tres bases, por formato y
  año, y se compararon con el nuevo: columnas, filas, orden y valores iguales, y
  también las celdas del Excel.
- **Lo que se guarda**: con pruebas sobre una base temporal.
- **Las pantallas**: cada una respondió por sus rutas con datos reales y su
  plantilla se montó con su componente de Vue fuera del navegador. Falta
  revisarlas en el navegador.

## Enlaces anteriores

Se eliminaron, sin redirección: `cont-parametrosexogena.php`,
`cont-conceptosExogenaCarga*.php`, `cont-formatosExogena*.php`,
`cont-conceptosExogenaC*.php`, `cont-columnasExogena{Buscar,Crear,Editar}.php`,
`cont-conceptosExogena*.php`, `cont-parametrosExogena*.php`,
`cont-generarExogena*.php` y sus archivos en `contabilidad_vue/`.

**No hacen parte de esta migración** y siguen como estaban: las columnas del
formato 2276 (`cont-columnasExogena2276*.php`), las páginas más viejas de
formatos y conceptos (`cont-*exogena.php`, `cont-generareporte*.php`) y la
exógena de Tesorería. El certificado 220 sigue leyendo `contexogenaconceptos`.
