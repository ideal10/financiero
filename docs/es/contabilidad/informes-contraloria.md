# Informes Contraloría Departamental

Menú de informes para la Contraloría
(`informes/contabilidad/informes-contraloria`). Reemplaza
`cont-contraloriadpto.php`. Todas las pantallas usan los permisos de esa opción
(con respaldo en la ruta anterior, `cont-contraloriadpto`): leer para generar y
exportar; escribir para clasificar cuentas.

| Pantalla | Ruta bajo el índice | Antes |
|---|---|---|
| F01 AGR, administración central y regalías | `f01-agr` | `cont-formatof01-agr-reg.php` |
| Anexo 6, balance de prueba | `anexo-6` | `cont-formatof01_balanceprueba.php` |
| F03 AGR, cuentas bancarias | `f03-cuentas-bancarias` | `ccp-f03cuentasbancarias.php` |

## Los dos balances

F01 y Anexo 6 se calculan con `Modules\Contabilidad\Contraloria\BalanceContraloria`
y sus `ReglasBalance`. No son el Balance de prueba NICSP: usan otro catálogo
(`cuentas`), otros tipos de comprobante y no filtran centros de costo del
periodo ni reversiones.

| Regla | F01 | Anexo 6 |
|---|---|---|
| Bases de datos | miembros de la red llamados Administración central o Regalías, sumados | la de la entidad |
| Nivel | 4 (6 dígitos) | 5 (9 dígitos) |
| Saldo anterior | comprobantes 102 (de cualquier fecha) más movimientos desde 2018-01-01 hasta el día anterior | igual |
| Comprobantes de cierre (13) | cuentan en el periodo | no cuentan en el periodo; sí en el saldo anterior |
| Tipo 19 | no cuenta | cuenta |
| Tipo 104 | no cuenta | cuenta en el periodo, no en el saldo anterior |
| Centros de costo de otra entidad | fuera del saldo anterior, no del periodo | no se filtran |
| Último día | la fecha elegida | siempre 31 ("31/06") |
| Nombres | sin comas, hasta 100 caracteres | hasta 100 caracteres |

Otras rarezas que se conservan:

- El rango de cuentas se compara como texto con la cuenta recortada al nivel:
  de "1" a "2" deja por fuera todas las del grupo 2 (solo entra la "2").
- Un movimiento registrado en una cuenta más corta que el nivel se suma sobre sí
  mismo y cuenta dos veces.
- Un número de comprobante con dos encabezados activos duplica sus líneas.
- Los totales suman solo las cuentas del nivel del informe.

### Corrección: el Anexo 6 sumaba dos veces lo anterior al periodo

`cont-formatof01_balanceprueba.php` ejecutaba otra vez su última consulta y sumaba
de nuevo el resultado, así que los movimientos desde 2018 hasta el día anterior
entraban dos veces en el saldo anterior y en el final. También listaba, con
saldos que no existen, cuentas que ya estaban en cero. Cuenta 1 en Santa Rosalía:

| Periodo | Saldo anterior antes | Saldo anterior ahora | Saldo final ahora |
|---|---|---|---|
| Ene-Jun 2025 | 41.521.786.021,76 | 40.827.918.457,61 | 49.832.895.249,83 |
| Jul-Dic 2025 | 59.531.739.606,20 | 49.832.895.249,83 | 47.108.386.269,18 |
| Ene-Jun 2026 | 54.082.721.644,91 | 47.108.386.269,18 | 55.164.069.271,85 |

Ahora el saldo final de un semestre es el anterior del siguiente, y coincide con
la suma directa de los comprobantes y con el F01. Los débitos y créditos del
periodo no cambian. No cambia ningún dato guardado: está en el commit
`fix(contraloria): correct the Anexo 6 balances and the F01 file`,
junto con el arreglo del TXT del F01.

Cada regla tiene su prueba en `tests/Unit/Modules/Contabilidad/Contraloria/`.

## F01 AGR

1. **Generar**: balance entre las dos fechas. Muestra Nit, entidad y código.
2. **Clasificar cuentas** (con confirmación y auditoría): guarda el balance en
   `chipcarga_cab` / `chipcarga_det` como carga de la vigencia y periodo, y
   muestra las cuentas como Corriente o No corriente.
3. **Exportar TXT**: sale del balance de las fechas en pantalla; no hace falta
   clasificar antes ni guarda nada. **Exportar PDF**: el mismo PDF del
   balance de prueba.

Para tener en cuenta:

- El periodo se forma con el mes de la fecha inicial repetido (enero a junio es
  `10101`), sin mirar la fecha final. Los trimestres del CHIP usan otros códigos
  (`10103`, `10406`, `10709`, `11012`).
- Clasificar **reemplaza** lo guardado de esa vigencia y periodo. Por eso enero a
  marzo, enero a junio y enero a diciembre se pisan entre sí.
- No corriente: clases 3 a 9 y grupos 16, 17, 18 y 27. Las casillas CTE/NOCTE de
  la pantalla anterior no cambiaban el archivo; ahora es una columna de lectura.

TXT (`FORMATO_<año>_F01_AGR.csv`): solo cuentas de 6 dígitos, separadas por `;`,
fin de línea CR LF, sin encabezado, en pesos enteros y con el nombre completo:

    corriente:    codigo;nombre;saldo anterior;debitos;creditos;saldo final;0
    no corriente: codigo;nombre;saldo anterior;debitos;creditos;0;saldo final;

Con **Signos CHIP**, cambian de signo el saldo anterior y el final de las clases
2, 3 y 4.

## Anexo 6

Vigencia (la del usuario y las dos anteriores), periodo semestral
(`chip_periodos` en estado `A`; sin ellos no se puede generar) y rango de
cuentas, con ventana de búsqueda. Doble clic o Enter en una fila abre el auxiliar
de la cuenta. El PDF es el del balance de prueba.

El Excel es el mismo archivo de antes, byte por byte:
`formato_202006_f01_agr_balancedeprueba.xls` (el nombre dice siempre 202006), una
tabla HTML sin cerrar.

## F03 cuentas bancarias

Una fila por cuenta activa de `tesobancosctas`:

- Ingresos: débitos entre las fechas, de comprobantes de tipo menor a 2000
  (incluye apertura y cierre).
- Saldo libro contabilidad (y el de Tesorería, que es el mismo): todo lo
  registrado hasta la fecha final, con los comprobantes de apertura además de los
  años que resumen.
- Saldo extracto: el de la conciliación guardada con periodo exacto del día 1 del
  mes de la fecha final hasta esa fecha.
- Destinación: nombre de la cuenta, sin comas ni puntos y coma.

TXT (`formato_<AAAAMM>_f03_agr.csv`): ocho columnas separadas por `,`, sin
comillas ni encabezado, LF entre filas y sin fin de línea final, UTF-8. Un nombre
de banco con coma corre las columnas, como antes.

El Excel es ahora el listado común del sistema (`.xlsx`, con las cuentas como
texto).

## Dónde está el código

- Dominio: `modules/Contabilidad/Contraloria/`.
- Controladores: `app/Http/Controllers/Informes/Contabilidad/*Contraloria*.php`.
- Pantallas: `assets/js/Informes/Contabilidad/Contraloria/`, sobre el stylebook y
  sin vistas propias. La tabla, los filtros y las exportaciones son de
  `assets/js/Informes/Contabilidad/comun/informe.js`, el mismo de los informes CHIP.
- Rutas: `routes/informes.php`.

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| POST | `f01-agr/getReporte` | `fecha`, `fecha2` | balance |
| POST | `f01-agr/clasificar` | `fecha`, `fecha2` | cuentas clasificadas (guarda) |
| POST | `f01-agr/txt` | `fecha`, `fecha2`, `reglas` | TXT |
| POST | `f01-agr/pdf` | `fecha`, `fecha2` | PDF |
| POST | `anexo-6/getReporte`, `excel`, `pdf` | `vigencia`, `periodo`, `cuenta1`, `cuenta2` | balance o archivo |
| POST | `anexo-6/getCuentas` | `buscar` | cuentas |
| POST | `f03-cuentas-bancarias/getReporte`, `txt`, `excel` | `fecha`, `fecha2` | filas o archivo |

## Cambios al pasar al stylebook (2026-12-31)

El cálculo, los permisos, lo que se guarda y los archivos no cambiaron. En las
pantallas:

- El menú muestra el nombre de cada informe en vez del nombre de su archivo
  (`FORMATO_ANIO_MES_F01_AGR`…).
- La dirección guarda los filtros del informe, así que se puede volver a abrir
  con ellos.
- Las exportaciones van en un solo menú, aparecen cuando hay informe y salen con
  los filtros de lo que está en la tabla. El TXT del F01 aparece si hay cuentas.
- Los valores se escriben con los separadores que escoge el usuario.
- La vigencia y los periodos del Anexo 6 llegan con la página.

## Diferencias con las pantallas anteriores

- Clasificar pide confirmación, va en una sola transacción, queda auditado y con
  un balance vacío no borra nada.
- El TXT del F01 sale con las fechas en pantalla. Antes salía de lo último que se
  clasificó, que podía ser de otra fecha final, sin avisar.
- El TXT del F01 lleva el año en el nombre; antes salía `FORMATO__F01_AGR.csv`.
- El TXT del F03 ya no se corta en el primer `#`.
- El PDF del Anexo 6 muestra las fechas del periodo (antes salían en blanco).
- En el Excel del Anexo 6 solo se escapa `<` en los textos.
- El nombre del banco del F03 sale de la regla común de terceros.
- Una cuenta con apóstrofo en el nombre ya no desaparece del balance.

No se migraron `cont-formatof01-agr.php` ni `cont-formatof01-agr-acumulado.php`:
su enlace en el menú estaba comentado.

## Cómo se verificó

Comparando la página anterior y la nueva sobre copias de las bases:

- F01: 23 combinaciones de base y fechas, 5.585 filas y sus totales, sin
  diferencias.
- Anexo 6: 24 combinaciones, 12.319 filas, totales y los 24 archivos de Excel,
  sin diferencias antes de la corrección del saldo anterior.
- F03: 24 combinaciones, 1.184 filas y sus archivos TXT, sin diferencias.
- Clasificar y TXT del F01: 8 combinaciones en dos bases. Lo guardado en
  `chipcarga_cab` y `chipcarga_det` y el archivo son iguales, y solo cambia la
  vigencia y el periodo escogidos.
- Las pantallas del stylebook se montaron fuera del navegador con los datos de
  `san_juan_alcal`, con la respuesta de Clasificar simulada. Falta revisarlas en
  el navegador.
