# Relación fuente - banco

Esta guía describe la pantalla **Tesorería › Herramientas › Relación Fuente - Banco**
(`teso_banco_fuente`): qué hace, dónde vive su código, qué se conserva de la anterior y qué
cambió. Reemplaza a `teso-relacionCuentasBancariosFuentesCCPET.php` y a la carpeta
`tesoreria/relacionCuentaBancariaFuenteCCPET/`, eliminadas el 2026-12-27.

## Qué hace

Dice desde qué cuentas bancarias se gira cada fuente de financiación. La lee el
[egreso](egresos.md) (`EgresoCatalog::bankAccounts()`): en un pago por **transferencia**, si
alguna fuente de la obligación tiene cuentas aquí, solo se puede escoger una de ellas. Si
ninguna tiene, se puede escoger cualquiera. El cheque no se limita.

- **Por fuente o por cuenta**: la misma relación vista desde los dos lados. Se puede editar
  desde cualquiera; por cuenta sirve al abrir una cuenta nueva.
- **Estados**: con cuentas, sin cuentas (primero las que más se han girado en el año), por
  revisar y todas.
- **Editar** (botón o doble clic): se marcan todas las que se necesiten y se guardan de una
  vez. Cada cuenta dice cuántas transferencias vigentes del año pagaron esa fuente.
- **Excel**: toda la relación, una fila por fuente y cuenta.

## Reglas

- **Solo se agregan** fuentes del catálogo vigente (la última versión de
  `ccpet_fuentes_cuipo`) y cuentas activas con tercero y cuenta contable, las que ofrece el
  egreso. Lo que ya estaba y dejó de servir se conserva hasta que alguien lo quite, y sale en
  "Por revisar".
- **Una fuente cuyas cuentas ya no se pueden usar no se puede pagar por transferencia**: el
  egreso no le ofrece ninguna. La lista lo dice en rojo.
- **Avisa antes de guardar** si una fuente pasa de pagarse desde cualquier cuenta a pagarse solo
  desde algunas, o al revés.
- **Dos personas a la vez**: si la relación cambió desde que se abrió, no guarda y lo dice.
- **Permisos**: ver (`r`), agregar (`w`) y quitar (`d`).
- **Auditoría**: un registro por cada vez que se guarda, solo con lo agregado y lo quitado.
- **Obligación de varias fuentes**: sirve la cuenta de cualquiera de ellas. Es la regla del
  egreso y no se cambió: una cuenta de una fuente puede pagar la parte de otra.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/FuenteBanco/`: `CambioRelacion` (lo que se pide), `LadoRelacion`, `FuenteBancoRecorder` (guardar), `FuenteBancoRepository` (leer) y `FuenteBancoSpreadsheet` |
| Controlador | `app/Http/Controllers/Tesoreria/Herramientas/FuentesBancosController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/herramientas/fuentes-bancos` (GET) y `…/datos`, `…/guardar` y `…/excel` (POST) |
| Vista | `Vistas/Tesoreria/Herramientas/FuentesBancos/relacion.php` |
| Vue | `assets/js/Tesoreria/Herramientas/fuentes_bancos.js` |
| Migración | `…000134_alter_teso_banco_fuente`: quita las repetidas y las impide con `uk_fuente_banco` |
| Pruebas | `tests/Unit/Modules/Tesoreria/FuenteBanco/` |

## Qué cambió

Seguridad:

- El archivo que consultaba, guardaba y borraba no revisaba la sesión ni los permisos:
  cualquiera que conociera la dirección podía cambiar desde qué cuentas se paga.
- La búsqueda, la cuenta, la fuente y el id iban dentro del SQL: había inyección SQL, también
  en el borrado.
- No validaba que la fuente y la cuenta existieran, ni que la cuenta estuviera activa.
- No quedaba auditoría.

Uso:

- Se agregaba y se quitaba de a una, y la lista no se podía buscar.
- Guardar no confirmaba nada, y un error al borrar solo salía en la consola.
- No decía para qué sirve la relación ni el efecto de quitar la última cuenta de una fuente.
- Una cuenta borrada o una fuente fuera del catálogo salía como una fila vacía.
- El número de cada fila se calculaba leyendo el mayor: dos personas a la vez podían chocar.

Lo guardado no cambia: la relación de la base local (67 pares, 29 fuentes y 31 cuentas) sale
completa, y el egreso la lee igual que antes.
