# Saldos y movimientos CHIP: índice, cargas y catálogos

Informes > Contabilidad > Saldos y movimientos CHIP
(`informes/contabilidad/saldos-movimientos-chip`). Permiso: la opción del menú
(mientras el menú no esté sincronizado, la antigua `cont-gestioninformecgr`).
Ver exige `r`; cargar un archivo, `w`; guardar las cuentas recíprocas, `u`.

El índice enlaza once pantallas. Aquí se documentan cinco; las demás
(validar saldos, razonabilidad, saldos y movimientos, variaciones
trimestrales y operaciones recíprocas) tienen su propia guía.

## 1. Qué hace cada pantalla

| Pantalla | Ruta | Qué hace |
|---|---|---|
| Importar Cuentas CGN | `importar-cuentas` | Lista el catálogo (`chipcuentas`) y lo reemplaza con un CSV. |
| Validar Cuentas CGN | `validar-cuentas` | Balance de prueba del periodo CHIP a seis dígitos y las cuentas que no están en el catálogo. No escribe nada. |
| Importar Saldos Trimestre Anterior | `importar-saldos` | Lista y reemplaza los saldos finales de una vigencia y trimestre (`cuentasaldos`) con un Excel. |
| Código Único Entidad Recíproca | `entidades-reciprocas` | Lista las entidades (`codigoscun`) y las reemplaza con un CSV. |
| Marcar cuentas entidad recíproca | `cuentas-reciprocas` | Cuentas que son operación recíproca con una entidad, con su valor (`cuentasreciprocas`). |

## 2. Reglas

### Las tres cargas

El archivo se lee completo antes de escribir (`revisar`), se confirma cuántos
registros se eliminan y cuántos se cargan, y el reemplazo (`cargar`) es una
sola transacción con su auditoría. Una fila repetida queda fuera y se informa;
las demás se cargan, como antes. Cualquier otro error deshace todo.

| Archivo | Lectura |
|---|---|
| Cuentas CGN (CSV) | Dos campos separados por `;` (o `,` si no hay segundo), código numérico sin puntos ni comas de máximo seis dígitos. El nombre queda con la primera letra en mayúscula y el resto en minúscula (solo letras sin tilde). |
| Saldos (Excel) | La fila de títulos es la primera, desde la segunda, cuya columna A dice `CODIGO`. A: cuenta (sin puntos), B: nombre, F: saldo final (la coma se vuelve punto). Se guarda cada fila hasta la última de la hoja, también las vacías, y una vacía más. |
| Entidades (CSV con `;`) | Primer campo numérico. NIT: el segundo campo sin sus dos últimos caracteres; CV: el último. |

### Validar cuentas

Se conservan estas particularidades de la pantalla anterior, cada una con su
prueba en `ValidacionCuentasTest`:

- el periodo termina siempre el día 31 de su último mes;
- el saldo anterior es todo comprobante inicial (tipo 102, o 7 si no existe),
  de cualquier fecha, más los movimientos desde el 2018-01-01 hasta el día
  anterior al periodo;
- cuentan los comprobantes tipo 19 y los de cierre, y los centros de costo de
  otras entidades; no cuenta una línea sin centro de costo (NULL);
- una cuenta que no está activa en el plan a seis dígitos solo aparece si tiene
  saldo anterior y movimientos, aunque siempre suma en sus mayores;
- una cuenta de 1, 2 o 4 dígitos en un comprobante se suma a sí misma en su
  nivel;
- una cuenta cuyo nombre tiene apóstrofo no aparece;
- solo lee la base propia, no la red.

Solo lee: en la pantalla anterior los botones que guardaban (`chipcarga_*`) y
generaban el CSV del CHIP no existían (las funciones estaban sin botón), así que
no se migraron.

### Cuentas recíprocas

- La lista muestra primero lo último guardado y se guarda en el orden que se
  ve, por lo que cada guardado la invierte.
- Se puede repetir una cuenta y dejar la entidad vacía.
- Al escribir una cuenta o entidad se muestra el nombre de la primera cuyo
  código la contiene. En la ventana solo se eligen cuentas de seis dígitos.

## 3. Dónde está el código

- Dominio: `modules/Contabilidad/Chip/` (`ImportarCuentas`, `ImportarSaldos`,
  `EntidadesReciprocas`, `CuentasReciprocas`, `ValidarCuentas`,
  `ReemplazoChip`, `ArchivoPlano`, `ArchivoLeido`).
- Controladores: `app/Http/Controllers/Informes/Contabilidad/`
  (`ChipController`, `ImportacionesChipController`,
  `ValidarCuentasChipController`, `CuentasReciprocasController`).
- Rutas: `routes/informes.php`. Pantallas:
  `assets/js/Informes/Contabilidad/Chip/`, sobre el stylebook y sin vistas
  propias; lo común de las tres cargas está en `comun/carga.js`.
- Pruebas: `tests/Unit/Modules/Contabilidad/Chip/`.

## 4. Peticiones

Todas bajo `informes/contabilidad/saldos-movimientos-chip/`, por POST.

| Ruta | Entrada | Respuesta |
|---|---|---|
| `importar-cuentas/datos`, `entidades-reciprocas/datos` | | la lista |
| `importar-saldos/datos` | `vigencia`, `trimestre` | las filas del trimestre |
| `…/revisar` | `archivo` (y `vigencia`, `trimestre`) | registros, omitidas, actuales |
| `…/cargar` | igual | anteriores, cargados, rechazados |
| `validar-cuentas/getReporte` | `vigencia`, `periodo` | líneas, totales, faltantes |
| `cuentas-reciprocas/datos` | | líneas, cuentas, entidades |
| `cuentas-reciprocas/nombres` | `cuenta`, `entidad` | sus nombres |
| `cuentas-reciprocas/guardar` | `lineas` (JSON) | mensaje |

## 5. Enlaces anteriores

`cont-gestioninformecgr.php`, `cont-importacuentas.php`,
`cont-validarcuentaschip.php`, `cont-importarchip.php`,
`cont-codigoscun.php`, `cont-marcarcuentasreciprocas.php`,
`cuentasin-ventana2.php` y `cun-ventana01.php`.

## 6. Cómo se verificó

Sobre copias de cuatro bases, comparando fila por fila con la pantalla
anterior: las tres listas (cuentas, entidades y saldos de varios trimestres);
el balance de Validar cuentas en dos bases, dos vigencias y cuatro periodos, y
con comprobantes de prueba para cada particularidad; las tres cargas con los
datos reales (mismas filas) y con archivos con casos raros (solo cambian las
diferencias de abajo); la lista y el guardado de las cuentas recíprocas. La
interfaz no se probó en un navegador real.

## 7. Cambios al pasar al stylebook (2026-12-31)

Las reglas, los permisos y lo que se guarda no cambiaron. En las pantallas:

- El índice agrupa las once opciones en Catálogos y cargas, Validaciones y
  Formularios para la CGN. Se corrigieron dos nombres mal escritos
  («AUTOMATIVAS», «ACUMULAS»).
- El archivo se carga desde una ventana, con el botón Cargar archivo; la lista
  ocupa el resto de la pantalla. Los saldos también se pueden buscar.
- Cuentas recíprocas pregunta antes de quitar una cuenta.

Se montaron fuera del navegador con los datos de `san_juan_alcal`, con las
respuestas de guardar simuladas. Falta revisarlas en el navegador.

## 8. Diferencias con la pantalla anterior

- Antes se borraba la tabla y luego se leía el archivo: uno vacío o equivocado
  la dejaba vacía. Ahora se rechaza sin borrar nada (tampoco se aceptan
  fórmulas en el Excel de saldos).
- Los nombres con tilde del Excel de saldos se guardaban con `?`, igual que los
  de un CSV en la codificación de Windows. Ahora se guardan bien. Los que ya
  quedaron así se corrigen volviendo a cargar el archivo.
- Un nombre con apóstrofo se rechazaba; ahora se guarda.
- Cuentas recíprocas: se guarda en una transacción, y una cuenta o un valor que
  no es un número se rechaza (antes se guardaba como 0 o cortado).
- El botón "Exportar PDF" de las cargas imprimía un balance de prueba vacío y
  no se migró. El de "Exportar CSV" descargaba el protocolo: ahora es
  "Descargar protocolo".
- Toda carga y guardado quedan en la auditoría.
