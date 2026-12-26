# Recaudo de bienes y servicios

Tesorería › Recaudo › Bienes y servicios. Registra que entró el dinero de una
[liquidación de bienes y servicios](liquidacion-bienes-servicios.md)
(`tesobienesservicios`): guarda el recaudo (`teso_ingreso_bienes_servicios`,
movimiento 201), sus ingresos, IVA y retenciones
(`teso_ingreso_bienes_servicios_det`) y el comprobante contable tipo **42** con el
número del recaudo.

Reemplaza `teso-ingresoBienesServicios.php`, `teso-buscarIngresosBienesServicios.php`,
`teso-visualizarIngresosBienesServicios.php` y `teso-pdfIngresoBienesServicios.php`,
que se eliminaron (quedan en el historial de git). El 2026-12-23 la pantalla se
rediseñó como el [recaudo de ingresos internos](recaudo-ingresos-internos.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/bienes-servicios/crear` | `w` |
| Buscar | `tesoreria/recaudos/bienes-servicios/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/bienes-servicios/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |

Los permisos son los de la opción `tesoreria/recaudos/bienes-servicios/crear`. Ver sin
`{id}` abre el último recaudo.

- **Crear**, en dos pasos: qué liquidación se recauda (la ventana solo trae las
  pendientes) y dónde, cuándo y por qué entró el dinero. "Caja" solo se ofrece si los
  parámetros de tesorería tienen su cuenta. El concepto empieza con el de la
  liquidación y, si se cambia, queda solo en el recaudo. Se pueden agregar
  retenciones a las que ya trae la liquidación.
- **El resumen** muestra el valor sin IVA, el IVA, las retenciones, el neto (también en
  letras), lo que falta para guardar y los avisos. Abajo se ven los ingresos, su rubro
  presupuestal y el comprobante que quedaría, calculados en el servidor con las mismas
  clases con que se guarda.
- **Buscar**: el número exacto trae solo ese recaudo; el texto (contribuyente o
  concepto) y el número de la liquidación buscan en todas las fechas; el valor (sin
  IVA) o el neto exactos, la cuenta, el estado y las fechas se combinan. El Excel
  lleva todas las páginas de la última búsqueda.
- **La fecha** tiene **Ayer** y **Hoy** a un clic y la fecha en palabras, desde cuándo se admite
  (la de la liquidación) y, con la liquidación elegida, si el periodo está abierto.
- **Ver**: si está activo, tiene liquidación y su fecha está en un periodo abierto para
  el usuario, se pueden cambiar la fecha, la cuenta y el concepto; si no, es una ficha
  de solo consulta. Las retenciones y la liquidación no se cambian: para eso se anula y
  se crea otro.
- **Anular** anula el recaudo y su comprobante, y la liquidación vuelve a quedar
  pendiente.

### Se ve en la ejecución de ingresos

Al guardar o editar, `AfectacionIngreso` escribe en `pptobienesyservicios` una fila por
ingreso, con `idrecibo` = el número del recaudo:

- **Valor**: el de la línea **sin IVA** y sin descontar retenciones. Si el ingreso tiene
  varias cuentas, se reparte por sus porcentajes.
- **Cuenta y CPC**: los de la última vigencia del ingreso. La fuente es la de la línea.
- **Sección**: la del centro de costo. Si tiene varias, la que tenga presupuestado ese
  rubro en el año (inicial o adiciones) y, si ninguna lo tiene, la primera, como el
  recibo de caja.
- **Lo demás**: medio de pago CSF, vigencia del gasto 1 y el año de la fecha del recaudo.

Un ingreso sin cuenta presupuestal se recauda, pero no suma en la ejecución; la pantalla
lo avisa. Anular no borra las filas: la ejecución no cuenta los recaudos anulados.

La ejecución de ingresos, su auxiliar, `vw_ejecucion_ingresos` (migración `000111`) y el
reporte CUIPO de 2022 unían la tabla con la **liquidación**. Ahora la unen con el recaudo,
que da la fecha y el estado.

Los recaudos guardados antes de este cambio no tienen filas: Ver lo dice, y al guardar un
cambio quedan en la ejecución.

## Reglas

| Regla | Dónde |
|---|---|
| Fecha, liquidación, cuenta (salvo en caja) y concepto (máximo 300 caracteres) son obligatorios | `NuevoIngreso` |
| La liquidación debe estar activa, tener ingresos y no tener un recaudo activo; se bloquea mientras se guarda | `IngresoRecorder::pending`, `create` |
| La fecha no puede ser anterior a la de la liquidación; el mismo día sí. Al editar solo se revisa si se cambia | `IngresoRecorder` |
| Con `configbasica.restriccion_fechas` en 'S', la fecha no puede ser anterior a la del último recaudo vigente del mismo año. Al editar, si se cambia, debe quedar entre la del anterior y la del siguiente | `OrdenCronologico::ingresosBienesServicios` |
| La fecha no puede estar en un periodo cerrado; al editar se revisan la que tenía y la nueva | `WriteGuard`, `PeriodoCerrado` |
| La cuenta bancaria debe estar activa | `IngresoCatalog::activeBankAccount` |
| Una retención agregada debe existir y estar activa, no repetirse y tener valor; las retenciones no pueden sumar más que el valor sin IVA | `IngresoCatalog::addedWithholdings`, `IngresoRecorder::receipt` |
| Los valores, el IVA, el contribuyente y las retenciones de la liquidación se leen de ella, no de lo que envíe el navegador | `IngresoCatalog::settlement` |
| Editar y anular: solo si está activo | `IngresoRecorder::update`, `annul` |

    retenciones = las de la liquidación + las agregadas
    IVA         = suma del IVA de las líneas cuyo ingreso tiene concepto de IVA
    neto        = valor sin IVA − retenciones + IVA

### El comprobante

1. Por cada ingreso, la **causación**: débito a la caja o el banco y crédito a la cuenta
   débito del concepto contable del ingreso, por su valor menos la parte que le toca de
   las retenciones que no son de IVA.
2. Por cada fila de IVA, débito a la caja o el banco y crédito a la cuenta de causación,
   por el IVA menos la parte que le toca del ReteIVA.
3. Por cada retención agregada, crédito a la cuenta de causación y débito a la del
   concepto `RI` de la retención (ver [retenciones pagos](retenciones-pago.md)).

### Auditoría

Crear, editar y anular quedan con la función "Ingreso bienes y servicios". El detalle
dice qué se guardó al crear, qué cambió al editar (con las cuentas y los rubros agregados y quitados)
y, al anular, el cambio de estado del recaudo, la liquidación y el comprobante.

### Particularidades que se mantienen

Cada una tiene su prueba:

- El encabezado del comprobante queda con totales en 0.
- La cuenta de causación es la de la parametrización **más antigua** del concepto, no la
  vigente.
- El IVA se acredita a la cuenta de causación de la última línea, no a una de IVA.
- Las filas de IVA se emparejan **por posición** con las líneas: si una línea sin IVA va
  primero, se guarda el IVA y el nombre de otra. El comprobante queda cuadrado, pero por
  menos que el neto; la pantalla lo avisa.
- El total de IVA deja fuera las líneas cuyo ingreso ya no tiene concepto de IVA. La
  pantalla lo avisa.
- Las retenciones de la liquidación se guardan en el recaudo, pero no llevan línea propia
  en el comprobante: solo bajan la causación.
- El estado de la liquidación no cambia: está recaudada si tiene un recaudo activo.
- `teso_ingreso_bienes_servicios_det.codigo` guarda dos caracteres: el código de un
  ingreso más largo queda cortado.

## Diferencias con la pantalla vieja

- El recaudo suma en la ejecución de ingresos; antes no escribía en el presupuesto.
- Se puede editar y anular; antes no.
- Una liquidación cuyo recaudo se anuló vuelve a quedar pendiente; antes no reaparecía.
- Editar vuelve a escribir el comprobante con la parametrización actual de los ingresos.
- La fecha sigue el orden de los recaudos y no puede ser anterior a la de la liquidación.
- No se guarda sin liquidación, con una cuenta inactiva, ni con un ingreso sin cuenta
  débito en su concepto contable.
- La cuenta se guarda por su cuenta contable; antes se buscaba por el número escrito.
- El concepto se puede cambiar sin tocar el de la liquidación.
- Los filtros se combinan, el estado reversado se muestra y salen también los recaudos
  sin líneas.
- El Excel trae además la cuenta, las retenciones, el IVA y el neto.
- Periodo cerrado, transacción, reparto de las retenciones y del ReteIVA entre las
  líneas, y el código de la retención: corregidos desde la primera migración.

Un recaudo viejo guardado sin liquidación se puede ver y anular, no editar.

El **PDF** usa el diseño común (`App\Pdf\DocumentPdf`) y lleva los firmantes de
"Firmas pdf" (Administración > Recursos), documento "Ingreso de bienes y servicios"; si no hay,
la firma en blanco. Conserva los rótulos viejos:
"Cuenta" es la cuenta contable y "Banco", el número de cuenta.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/IngresoBienesServiciosController.php` |
| Lógica | `modules/Tesoreria/BienesServicios/`: `NuevoIngreso` (lo que se envía), `LiquidacionPorRecaudar`, `Ingreso`, `IngresoRecorder`, `IngresoCatalog`, `IngresoAudit`, `IngresoRepository`, `IngresoSearch`, `IngresoDetail`, `IngresoPdf`, `IngresoSpreadsheet` |
| Presupuesto | `AfectacionIngreso` (lo que se escribe) y `RubrosIngreso` (cómo se muestra), sobre `Modules\Tesoreria\IngresosInternos\RubroLiquidacion` |
| Vistas | `Vistas/Tesoreria/Recaudos/IngresoBienesServicios/` y las comunes de `Vistas/Tesoreria/_documento/` |
| Vue | `assets/js/Tesoreria/Recaudos/ingreso_bienes_servicios.js` y `assets/js/Tesoreria/documento_comun.js` |
| Rutas | `routes/tesoreria.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/BienesServicios/` |

## Endpoints

Bajo `tesoreria/recaudos/bienes-servicios/`:

| Ruta | Método | Salida |
|---|---|---|
| `crear`, `buscar`, `ver/{id?}` | GET | la pantalla |
| `pdf/{id?}` | GET | el PDF |
| `excel` | POST (los filtros) | el Excel |
| `busqueda` | POST `numero`, `liquidacion`, `texto`, `valor`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | JSON |
| `datos-iniciales` | POST | JSON: cuentas bancarias, caja y retenciones |
| `liquidaciones` | POST `texto`, `pagina` | JSON: las pendientes |
| `datos`, `anular` | POST `recaudo` | JSON |
| `previsualizar` | POST lo mismo que `guardar` (y `recaudo` al editar) | JSON: lo que quedaría, avisos y errores; no guarda |
| `guardar`, `actualizar` | POST `fecha`, `liquidacion`, `forma`, `cuenta`, `concepto`, `retenciones` (y `recaudo`) | JSON |

Los métodos de las URL automáticas `Tesoreria/Recaudos/IngresoBienesServicios/…` que usaba
el JavaScript viejo cambiaron de nombre.

## Cómo se verificó

- La primera migración comparó en copias de dos bases los recaudos guardados por la
  pantalla vieja: 14 de 14 idénticos en una y 74 de 101 en la otra, con diferencias por
  parametrización que cambió después.
- El rediseño se probó con pruebas automáticas sobre bases temporales; las tablas de la
  base de desarrollo están vacías. **Falta la revisión en navegador.**

## Enlaces viejos

- El auxiliar de ingresos de presupuesto enlaza a Ver, pero con el número de la
  liquidación en vez del número del recaudo.
- `teso-IngresosBienesServiciosreflejar.php` (Contabilidad › Reflejar documentos) **no** se
  migró. Su botón PDF abre Ver del recaudo.
