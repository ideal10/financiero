# Programación contable (Parametrización)

Parametrización > Contabilidad > Programación contable: qué cuentas mueve cada concepto que
los demás módulos escogen al contabilizar. El menú (`…/programacion-contable/menu`) reúne
todas las opciones, agrupadas por módulo.

| Pantalla | Ruta (`/parametrizacion/contabilidad/programacion-contable/…`) | Tablas |
|---|---|---|
| Conceptos contables, 45 tipos | `conceptos/{tipo}/{buscar,crear,ver/{codigo}}` | `conceptoscontables`, `conceptoscontables_det` |
| Activos: creación, depreciación y deterioro | `activos/{tipo}/{buscar,crear,ver/{id}}` | `acti_*_cab`, `acti_*_det` |
| Conceptos de cada cuenta CCPET | `ccpet` | `ccpetcuentas_concepto_contable` |
| Cuentas de los sectores | `sectores` | `ccpet_cuentasectores` |

Los tipos de concepto, con su módulo, su letra y lo que lleva cada uno, están en
`Modules\Contabilidad\ProgramacionContable\TipoConcepto`: es la única lista. Todos usan la
misma pantalla.

Permisos, los de `…/programacion-contable/menu`, uno solo para todas: `r` ver, `w` crear,
`u` guardar cambios y `d` inactivar (solo activos).

Dos opciones llevan a otra pantalla: "Variables de descuentos"
([Gestión Humana](../gestion-humana/variables-descuentos.md)), que sale si se tiene su permiso,
y Servicios públicos (`serv-concecontables.php`, sin migrar), si la entidad la tiene en el menú.

## Reglas

- El código se asigna al guardar: el mayor número más uno, con dos cifras. El nombre no se
  repite dentro del tipo.
- Rigen las cuentas de la última fecha que no pase de la del documento. Para cambiarlas desde
  un día se agregan filas con esa fecha; lo ya contabilizado no cambia.
- La misma cuenta puede repetirse con otra fecha o al otro lado. No se admiten dos filas iguales.
- Al editar solo se revisa y se escribe lo que cambió. Las filas viejas con datos incompletos
  se conservan. Las que no tienen cuenta no se muestran ni se borran.
- En presupuesto y gastos de personal, cada débito dice su destino de compra y la cuenta
  crédito asociada: en presupuesto siempre; en personal, los dos o ninguno. No se puede quitar
  un crédito que tenga débitos asociados.
- En presupuesto se ofrecen, al crédito, las cuentas de naturaleza crédito y, al débito, las
  de los rangos del destino escogido.
- IVA descontable y generado: llevan porcentaje obligatorio, entero de 0 a 100.
- Activos: un solo registro por tipo de activo, con las cuentas de todos sus centros de costo.
- CCPET: solo se escogen conceptos en las cuentas de detalle de la última versión.
- Sectores: cada uno puede llevar varias cuentas de gasto. Se ofrecen las de cuatro cifras del
  grupo 55 y las que ya use algún sector (como la 5423 de Educación). Los gastos de inversión
  aceptan todas; **la nómina solo usa la primera**, la que se escogió antes.
- Todo queda en Auditoría con lo que cambió.

## Diferencias con las pantallas anteriores

- Eran unas 180 páginas (`cont-programacion*`, `cont-crea*`, `cont-busca*`, `cont-edita*`,
  `cont-inversion-*`…) con sus archivos de `vue/` y `contabilidad_vue/parametros_contables/`.
  Se eliminaron.
- Editar borraba y volvía a crear todas las filas. Ahora solo se escriben las que cambian.
- Antes no se podía repetir una cuenta con otra fecha.
- Activos mostraba una sola fila y perdía las demás al guardar. Ahora las muestra todas.
- CCPET buscaba el concepto por parecido (`LIKE`) y podía traer el de otra cuenta. Ahora es
  exacto.
- CCPET guarda un solo tipo para los dos conceptos de una cuenta: si hay de nómina, el suyo
  (antes, el último escogido). La pantalla avisa cuando son distintos.

## Qué no se cambió

- Las cuentas CCPET de versiones anteriores conservan su concepto en la tabla, pero no se
  muestran.
- Las páginas viejas que ya no abría ningún menú (`teso-buscaconce*`, `hum-busca*`,
  `inve-buscar-*`, `acti-busca*`, `cont-gastos*`…) siguen existiendo; su botón Atrás lleva
  al menú nuevo.
- Hay conceptos de módulos y tipos que ninguna pantalla de aquí abre (por ejemplo módulo 3,
  tipos C, I y P); siguen en la tabla.

## Cómo se verificó

- Con pruebas (`tests/Unit/Modules/Contabilidad/ProgramacionContable/`).
- Con los datos de una entidad, dentro de una transacción que se deshizo: se abrieron y
  guardaron sin cambios sus 569 conceptos (2.502 filas) y 34 registros de activos, y ninguno
  quedó distinto.
- En el navegador, con esos datos y sin sesión ni permisos reales, se abrieron las pantallas y
  se revisaron los avisos de campos obligatorios. **Guardar desde el navegador no se ha probado.**

## Dónde vive el código

- `modules/Contabilidad/ProgramacionContable/`.
- Controladores: `app/Http/Controllers/Parametrizacion/Contabilidad/`
  (`ProgramacionContable`, `ConceptosContables`, `ActivosContables`, `ConceptosCcpet` y
  `CuentasSector`).
- Pantallas: `assets/js/Parametrizacion/Contabilidad/`, con el [stylebook](../stylebook.md).
- `Database/Migraciones/2026_12_31_000183_retire_programacion_contable_menu.php` oculta las
  opciones de menú que abrían las páginas borradas. Los permisos de las que abrían una sola
  parte **no** pasan al menú nuevo: se dan en Roles.
