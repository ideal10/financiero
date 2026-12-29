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
| Saldo anterior | comprobantes 102 (de cualquier fecha) más movimientos desde 2018-01-01 hasta el día anterior | igual, pero **los movimientos anteriores se suman dos veces** (si no hay periodo anterior, se duplica el 102) |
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

Cada regla tiene su prueba en `tests/Unit/Modules/Contabilidad/Contraloria/`.

## F01 AGR

1. **Generar**: balance entre las dos fechas. Muestra Nit, entidad y código.
2. **Clasificar cuentas** (con confirmación y auditoría): guarda el balance en
   `chipcarga_cab` / `chipcarga_det` como carga de la vigencia y periodo, y
   muestra las cuentas como Corriente o No corriente.
3. **Exportar TXT**: sale de lo guardado. **Exportar PDF**: el mismo PDF del
   balance de prueba.

Para tener en cuenta:

- El periodo se forma con el mes de la fecha inicial repetido (enero a junio es
  `10101`), sin mirar la fecha final.
- Clasificar **reemplaza** toda la carga de esa vigencia y periodo, incluida una
  del CHIP con el mismo código.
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
- Vistas: `Vistas/Informes/Contabilidad/Contraloria/`.
- Vue: `assets/js/Informes/Contabilidad/contraloria_*.js`.
- Rutas: `routes/informes.php`.

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| POST | `f01-agr/datos` | `fecha`, `fecha2` | balance |
| POST | `f01-agr/clasificar` | `fecha`, `fecha2` | cuentas clasificadas (guarda) |
| POST | `f01-agr/txt` | `fecha`, `fecha2`, `reglas` | TXT |
| POST | `f01-agr/pdf` | `fecha`, `fecha2` | PDF |
| POST | `anexo-6/opciones` | | vigencias y periodos |
| POST | `anexo-6/datos`, `excel`, `pdf` | `vigencia`, `periodo`, `cuenta1`, `cuenta2` | balance o archivo |
| POST | `anexo-6/cuentas` | `buscar` | cuentas |
| POST | `f03-cuentas-bancarias/datos`, `txt`, `excel` | `fecha`, `fecha2` | filas o archivo |

## Diferencias con las pantallas anteriores

- Clasificar pide confirmación, va en una sola transacción, queda auditado y con
  un balance vacío no borra nada.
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
  sin diferencias.
- F03: 24 combinaciones, 1.184 filas y sus archivos TXT, sin diferencias.
- El TXT del F01 **no** se comparó sobre datos reales: se probó contra una muestra
  de dos líneas del archivo anterior. Clasificar se probó solo con las pruebas
  automáticas. Las pantallas no se probaron en el navegador.
